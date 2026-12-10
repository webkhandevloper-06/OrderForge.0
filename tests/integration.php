<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/Reports.php';

function check(bool $passed, string $case): void
{
    if (!$passed) {
        throw new RuntimeException("FAIL $case");
    }
    echo "PASS $case\n";
}

check(Matrix::add([[1,2],[3,4]],[[5,6],[7,8]]) === [[6,8],[10,12]],'matrix addition');
check(Matrix::transpose([[1,2,3],[4,5,6]]) === [[1,4],[2,5],[3,6]],'matrix transpose');
check(Matrix::multiply([[70,2]],[[1250,0],[0,2000]]) === [[87500,4000]],'matrix multiplication');
check(amount('123.45') === 12345 && decimal(12345) === '123.45','exact decimal conversion');
check(Reports::scale([0,0,0,0,0,0]) === ['step'=>10000,'max'=>40000] && Reports::scale([0,12000000]) === ['step'=>3000000,'max'=>12000000],'sales chart Y-axis scale');

$envKeys = ['ORDERFORGE_DB_HOST','ORDERFORGE_DB_PORT','ORDERFORGE_DB_NAME','ORDERFORGE_DB_USER','ORDERFORGE_DB_PASSWORD','ORDERFORGE_DB_SSL_CA','ORDERFORGE_DEMO_READONLY','RENDER','ORDERFORGE_TRUST_PROXY'];
$savedEnv = [];
foreach ($envKeys as $envKey) {
    $savedEnv[$envKey] = getenv($envKey);
    putenv($envKey);
}
$savedServer = [
    'HTTPS' => $_SERVER['HTTPS'] ?? null,
    'HTTP_X_FORWARDED_PROTO' => $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null,
];
try {
    $missingThrown = false;
    try {
        Database::envConfig();
    } catch (RuntimeException $e) {
        $missingThrown = $e->getMessage() === 'Database configuration is missing.';
    }
    check($missingThrown,'missing env DB configuration fails safely');

    putenv('ORDERFORGE_DB_HOST=db.example.test');
    putenv('ORDERFORGE_DB_NAME=orderforge_demo');
    putenv('ORDERFORGE_DB_USER=demo_user');
    putenv('ORDERFORGE_DB_PASSWORD=secret-demo-password');
    $envCfg = Database::envConfig();
    check($envCfg === ['host'=>'db.example.test','port'=>3306,'database'=>'orderforge_demo','username'=>'demo_user','password'=>'secret-demo-password'],
        'env DB config loads with default port 3306');

    putenv('ORDERFORGE_DB_PORT=invalid');
    $invalidThrown = false;
    try {
        Database::envConfig();
    } catch (RuntimeException $e) {
        $invalidThrown = $e->getMessage() === 'Database configuration is invalid.' && !str_contains($e->getMessage(),'secret-demo-password');
    }
    check($invalidThrown,'invalid env DB port fails without leaking credentials');
    putenv('ORDERFORGE_DB_PORT');

    $missingCaThrown = false;
    try {
        Database::pdoOptions($envCfg + ['ssl_ca'=>__DIR__.'/nonexistent-ca.pem']);
    } catch (RuntimeException $e) {
        $missingCaThrown = $e->getMessage() === 'Database configuration is invalid.';
    }
    check($missingCaThrown,'missing SSL CA path fails safely');

    $sslCaAttr = defined('Pdo\\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
    $sslVerifyAttr = defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
        ? Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT
        : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
    $tlsOpts = Database::pdoOptions($envCfg + ['ssl_ca'=>__FILE__]);
    check(($tlsOpts[$sslCaAttr] ?? null) === __FILE__ && ($tlsOpts[$sslVerifyAttr] ?? null) === true,
        'SSL CA sets PDO TLS verification options');

    unset($_SERVER['HTTPS']);
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
    check(!is_https_request(),'untrusted forwarded proto is ignored');
    putenv('RENDER=true');
    check(is_https_request(),'trusted Render proxy HTTPS proto enables secure cookies');
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
    check(!is_https_request(),'trusted Render proxy HTTP proto keeps secure cookies off');
    $_SERVER['HTTPS'] = 'on';
    check(is_https_request(),'direct HTTPS enables secure cookies');

    check(!demo_readonly(),'read-only demo mode disabled by default');
    putenv('ORDERFORGE_DEMO_READONLY=1');
    check(demo_readonly(),'read-only demo mode enabled by env var');
} finally {
    foreach ($savedEnv as $envKey => $envVal) {
        if ($envVal === false) {
            putenv($envKey);
        } else {
            putenv("$envKey=$envVal");
        }
    }
    foreach ($savedServer as $srvKey => $srvVal) {
        if ($srvVal === null) {
            unset($_SERVER[$srvKey]);
        } else {
            $_SERVER[$srvKey] = $srvVal;
        }
    }
}

$base = $argv[1] ?? '';
if ($base === '') {
    exit(0);
}
$db = new Database(Database::connect());
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'orderforge_verify') {
    throw new RuntimeException('Integration checks require the isolated orderforge_verify database.');
}
$products = $db->rows('SELECT sku,price_cents,physical,description,stock_unit,reorder_level FROM products ORDER BY sku');
$stockFixture = [50,25,18,15,10,30,80,40,12,20,35,60,25,15,20];
$priceFixture = [1200,3500,5500,4200,8500,3800,650,1800,6500,2200,2500,950,3200,4500,5800];
check(array_column($products,'physical') === $stockFixture &&
    array_column($products,'price_cents') === array_map(fn ($price)=>$price*100,$priceFixture) &&
    array_column($products,'sku') === array_map(fn ($number)=>sprintf('NCF-%03d',$number),range(1,15)) &&
    count(array_filter($products,fn ($product)=>$product['description'] && $product['stock_unit']==='piece' && $product['reorder_level']>0)) === 15,
    'exact 15-product NovaCraft catalogue, prices, stock and metadata');
check((int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 6 &&
    (int) $db->query("SELECT COUNT(*) FROM customers WHERE email LIKE '%@example.com'")->fetchColumn() === 10 &&
    (int) $db->query('SELECT COUNT(*) FROM materials')->fetchColumn() === 9,'demo category, customer and materials counts');
check((int) $db->query('SELECT SUM(total_cents) FROM invoices')->fetchColumn() === 4910000 &&
    (int) $db->query('SELECT COUNT(DISTINCT DATE_FORMAT(issued_at,\'%Y-%m\')) FROM invoices')->fetchColumn() === 3 &&
    (int) $db->query("SELECT COUNT(*) FROM production_tasks WHERE status='in_progress' AND completed_qty=2")->fetchColumn() === 1,
    'demo sales history and partially completed cabinet task');
check(!(int) $db->query('SELECT COUNT(*) FROM products p WHERE physical<>(SELECT COALESCE(SUM(physical_delta),0) FROM stock_movements s WHERE s.product_id=p.id)
    OR reserved<>(SELECT COALESCE(SUM(reserved_delta),0) FROM stock_movements s WHERE s.product_id=p.id)
    OR reserved<>(SELECT COALESCE(SUM(i.reserved),0) FROM order_items i WHERE i.product_id=p.id)')->fetchColumn(),
    'demo stock ledger and reservations reconcile');

final class Browser
{
    private CurlHandle $curl;
    public string $body = '';
    public string $location = '';
    public string $csrf = '';

    public function __construct(private readonly string $base)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_COOKIEFILE=>'',CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_NOPROXY=>'*']);
    }

    public function request(string $page, ?array $data = null): int
    {
        $this->location = '';
        curl_setopt($this->curl,CURLOPT_URL,$this->base.'/?page='.$page);
        curl_setopt($this->curl,CURLOPT_HEADERFUNCTION,function ($curl,$line) {
            if (stripos($line,'Location:') === 0) {
                $this->location = trim(substr($line,9));
            }
            return strlen($line);
        });
        if ($data === null) {
            curl_setopt($this->curl,CURLOPT_HTTPGET,true);
        } else {
            curl_setopt($this->curl,CURLOPT_POST,true);
            curl_setopt($this->curl,CURLOPT_POSTFIELDS,http_build_query($data + ['csrf'=>$this->csrf]));
        }
        $body = curl_exec($this->curl);
        if ($body === false) {
            throw new RuntimeException(curl_error($this->curl));
        }
        $this->body = $body;
        if (preg_match('/name="csrf" value="([a-f0-9]{64})"/',$body,$match)) {
            $this->csrf = $match[1];
        }
        return (int) curl_getinfo($this->curl,CURLINFO_RESPONSE_CODE);
    }

    public function post(string $page, string $action, array $data = []): int
    {
        if ($action === 'order') {
            $data += ['request_token'=>bin2hex(random_bytes(16))];
        }
        return $this->request($page,['action'=>$action] + $data);
    }

    public function id(): int
    {
        parse_str(parse_url($this->location,PHP_URL_QUERY) ?? '',$args);
        return (int) ($args['id'] ?? 0);
    }
}

$admin = new Browser($base);
$password = getenv('ORDERFORGE_TEST_PASSWORD') ?: throw new RuntimeException('Missing test account password.');
$staff = new Browser($base);
check($admin->request('home') === 200 && str_contains($admin->body,'Explore the Workflow') &&
    str_contains($admin->body,'href="/?page=login"') && str_contains($admin->body,'#inventory'),
    'public landing and login CTA');
check($admin->request('dashboard') === 200 && str_contains($admin->body,'Sign in'),'authentication gate');
check($admin->post('login','login',['csrf'=>'invalid','username'=>'test_admin','password'=>$password]) === 403,'CSRF enforcement');
check($admin->post('login','login',['username'=>'test_admin','password'=>'wrong']) === 422,'invalid password rejected');
check($db->one("SELECT action,detail FROM audit_logs a JOIN users u ON u.id=a.user_id WHERE u.username='test_admin' ORDER BY a.id DESC LIMIT 1") ===
    ['action'=>'auth.failed','detail'=>'Failed sign-in attempt'],'failed login audited without password');
check($admin->post('login','login',['username'=>"' OR 1=1 --",'password'=>$password]) === 422,'login SQL injection rejected');
check($admin->post('login','login',['username'=>'test_admin','password'=>$password]) === 303,'admin login');
check($admin->request('dashboard') === 200 && str_contains($admin->body,'Overview visits'),'dashboard with visitor counter');
check($staff->request('login') === 200 && $staff->post('login','login',['username'=>'test_staff','password'=>$password]) === 303,'staff login');
check($staff->request('audit') === 403 && $staff->post('inventory','stock',['product'=>1,'delta'=>1]) === 403,'staff role restrictions');

foreach (['products','categories','customers','inventory','orders','new-order','production','materials','reports','settings','audit'] as $page) {
    check($admin->request($page) === 200 && !str_contains($admin->body,'Warning:'),"render $page");
}

check($admin->post('categories','save',['table'=>'categories','name'=>'<Demo>']) === 303,'category create');
$category = (int) $db->one("SELECT id FROM categories WHERE name='<Demo>'")['id'];
check($admin->request('categories') === 200 && str_contains($admin->body,'&lt;Demo&gt;'),'HTML escaping and category retrieval');
check($admin->request('categories&q=Demo') === 200 && str_contains($admin->body,'&lt;Demo&gt;') &&
    !str_contains($admin->body,'Home Furniture'),'prepared database search');
check($admin->post('categories','save',['table'=>'categories','id'=>$category,'name'=>'Demo revised']) === 303,'category update');
check($admin->post('categories','delete',['table'=>'categories','id'=>$category]) === 303 &&
    !$db->query('SELECT id FROM categories WHERE id=?',[$category])->fetch(),'category delete');
$customer = (int) $db->one('SELECT id FROM customers ORDER BY id LIMIT 1')['id'];
$product = (int) $db->one("SELECT id FROM products WHERE sku='NCF-001'")['id'];
$second = (int) $db->one("SELECT id FROM products WHERE sku='NCF-002'")['id'];
check($staff->post('customers','save',['table'=>'customers','name'=>'Test customer','email'=>'test@example.com','phone'=>'+91 123456789','address'=>'Test address']) === 303,'staff customer creation');
$testCustomer = (int) $db->one("SELECT id FROM customers WHERE email='test@example.com'")['id'];
check($staff->post('customers','save',['table'=>'customers','id'=>$testCustomer,'name'=>'Test customer revised','email'=>'test@example.com','phone'=>'+91 123456789','address'=>'Test address']) === 303 &&
    $db->one('SELECT name FROM customers WHERE id=?',[$testCustomer])['name'] === 'Test customer revised','customer update');
check($admin->post('customers','delete',['table'=>'customers','id'=>$testCustomer]) === 303,'customer deletion');
$seedCategory = (int) $db->one("SELECT id FROM categories WHERE name='Home Furniture'")['id'];
check($admin->post('products','save',['table'=>'products','category_id'=>$seedCategory,'sku'=>'TEST-1','name'=>'Wood & steel','price_cents'=>'12.34']) === 303,'product creation');
$testProduct = (int) $db->one("SELECT id FROM products WHERE sku='TEST-1'")['id'];
check($admin->post('products','save',['table'=>'products','id'=>$testProduct,'category_id'=>$seedCategory,'sku'=>'TEST-1','name'=>'Wood & steel','price_cents'=>'12.35',
    'description'=>'Test furniture','stock_unit'=>'set','reorder_level'=>8]) === 303 &&
    (int) $db->one('SELECT price_cents FROM products WHERE id=?',[$testProduct])['price_cents'] === 1235,'exact product price update');
check($admin->request('catalogue-xml') === 200 && str_contains($admin->body,'Wood &amp; steel') &&
    str_contains($admin->body,'<stock_unit>set</stock_unit>'),'XML escapes product data and exports the stock unit');
check($admin->post('products','delete',['table'=>'products','id'=>$testProduct]) === 303,'unused product deletion');
$recipeMaterial = (int) $db->one("SELECT id FROM materials WHERE name='Wood'")['id'];
$originalWood = (int) $db->one('SELECT milli_per_unit FROM product_materials WHERE product_id=? AND material_id=?',[$second,$recipeMaterial])['milli_per_unit'];
check($admin->request('materials&recipe_product='.$second.'&recipe_material='.$recipeMaterial) === 200 &&
    str_contains($admin->body,'Cancel edit') && str_contains($admin->body,'value="'.decimal($originalWood,3).'"'),
    'recipe edit pre-fills existing consumption');
check($admin->post('materials','recipe',['product'=>$second,'material'=>$recipeMaterial,'amount'=>'0']) === 303 &&
    !$db->query('SELECT milli_per_unit FROM product_materials WHERE product_id=? AND material_id=?',[$second,$recipeMaterial])->fetch(),
    'recipe remove deletes line');
check($admin->post('materials','recipe',['product'=>$second,'material'=>$recipeMaterial,'amount'=>decimal($originalWood,3)]) === 303 &&
    (int) $db->one('SELECT milli_per_unit FROM product_materials WHERE product_id=? AND material_id=?',[$second,$recipeMaterial])['milli_per_unit'] === $originalWood,
    'recipe save restores consumption');
check($admin->post('settings','settings',['business_name'=>'NovaCraft Furniture','business_address'=>'Bengaluru, Karnataka']) === 303,'business settings update');
check($staff->request('availability&id='.$product) === 200 &&
    json_decode($staff->body,true) === ['price_cents'=>120000,'available'=>30],'authenticated live stock preview');
check($admin->post('inventory','stock',['product'=>$second,'delta'=>3]) === 303,'positive stock adjustment');
$stock = static fn () => $db->one('SELECT physical,reserved FROM products WHERE id=?',[$product]);
$state = static fn (int $order) => $db->one('SELECT status FROM orders WHERE id=?',[$order])['status'];
$new = static function (Browser $browser, array $items) use ($customer): int {
    check($browser->post('new-order','order',['customer'=>$customer,'products'=>array_keys($items),'quantities'=>array_values($items)]) === 303,'create order');
    return $browser->id();
};
$prior = (int) $db->one("SELECT o.id FROM orders o JOIN order_items i ON i.order_id=o.id
    WHERE i.product_id=? AND o.status='ready' AND i.reserved=20",[$product])['id'];
$third = (int) $db->one("SELECT id FROM products WHERE sku='NCF-003'")['id'];
$replay = ['customer'=>$customer,'products'=>[$second,$third],'quantities'=>[1,2],'request_token'=>bin2hex(random_bytes(16)),'delivery_date'=>'2099-01-01'];
check($staff->post('new-order','order',$replay) === 303,'order with a delivery date');
$replayedOrder = $staff->id();
check($staff->post('new-order','order',$replay) === 303 && $staff->id() === $replayedOrder &&
    (int) $db->query('SELECT COUNT(*) FROM orders WHERE request_token=?',[$replay['request_token']])->fetchColumn() === 1 &&
    (int) $db->one('SELECT reserved FROM products WHERE id=?',[$second])['reserved'] === 1,'duplicate order confirmation is idempotent');
check($admin->request('dashboard') === 200 && str_contains($admin->body,'2099-01-01') &&
    str_contains($admin->body,'Order status distribution'),'dashboard delivery deadline and order status');
check($staff->post('order','cancel',['order'=>$replayedOrder]) === 303,'release dated test order stock');
$order = $new($staff,[$product=>100]);
check(array_values($stock()) === [50,50] && $state($prior) === 'ready' && $state($order) === 'production','50 physical / 20 previously reserved / 30 newly reserved');
$task = $db->one('SELECT t.* FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id WHERE i.order_id=?',[$order]);
check((int) $task['required_qty'] === 70,'70 unit production requirement');
check($admin->request('order&id='.$order) === 200 && str_contains($admin->body,'1.260') &&
    str_contains($admin->body,'Wood'),'material estimate from matrix multiplication');
check($admin->post('order','dispatch',['order'=>$order]) === 422 && str_contains($admin->body,'Order #'.$order) && !str_contains($admin->body,'Return to overview'),'premature dispatch blocked on order page');
check($admin->post('inventory','stock',['product'=>$product,'delta'=>-1]) === 422 && str_contains($admin->body,'Stock adjustment') && str_contains($admin->body,'value="-1"') && array_values($stock()) === [50,50],'stock below reservations blocked with preserved input');
check($admin->post('order','produce',['order'=>$order,'task'=>$task['id'],'units'=>71]) === 422 && str_contains($admin->body,'Order #'.$order) && str_contains($admin->body,'value="71"'),'overproduction blocked with preserved units');
check($staff->post('order','produce',['order'=>$order,'task'=>$task['id'],'units'=>35]) === 303 && $state($order) === 'production','partial production');
check($staff->post('order','produce',['order'=>$order,'task'=>$task['id'],'units'=>35]) === 303 && $state($order) === 'ready' &&
    array_values($stock()) === [120,120],'production completion reserves manufactured stock');
check($staff->post('order','dispatch',['order'=>$order]) === 303,'dispatch issues invoice');
$invoice = $staff->id();
check(array_values($stock()) === [20,20] && $state($order) === 'dispatched','dispatch deducts physical and reserved inventory');
check((int) $db->one('SELECT total_cents FROM invoices WHERE id=?',[$invoice])['total_cents'] === 12000000 &&
    count($db->rows('SELECT id FROM invoice_items WHERE invoice_id=?',[$invoice])) === 1,'100 Wooden Chairs invoice for INR 120000');
check($admin->request('invoice&id='.$invoice) === 200 && str_contains($admin->body,'1,20,000.00') &&
    str_contains($admin->body,'Academic demonstration') && str_contains($admin->body,'NovaCraft Furniture'),'printable invoice and business snapshot');
check($staff->post('order','dispatch',['order'=>$order]) === 422 && $staff->post('order','cancel',['order'=>$order]) === 422,'duplicate dispatch and dispatched cancellation blocked');
check($staff->post('order','cancel',['order'=>$prior]) === 303 && array_values($stock()) === [20,0],'cancellation releases reservation');
$cancel = $new($staff,[$product=>25]);
$pending = $db->one('SELECT t.id FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id WHERE i.order_id=?',[$cancel]);
check($staff->post('order','produce',['order'=>$cancel,'task'=>$pending['id'],'units'=>2]) === 303,'partial output before cancellation');
check($staff->post('order','cancel',['order'=>$cancel]) === 303 && array_values($stock()) === [22,0] &&
    $db->one('SELECT status FROM production_tasks WHERE id=?',[$pending['id']])['status'] === 'cancelled','cancellation retains produced stock and closes unfinished work');
$actor = (int) $db->one("SELECT id FROM users WHERE username='test_admin'")['id'];
$orderCount = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
try {
    (new Orders($db))->create($customer,$actor,[$product=>2,2147483647=>1]);
    throw new RuntimeException('Invalid product was accepted.');
} catch (DomainException $error) {
    check(array_values($stock()) === [22,0] && (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $orderCount,
        'order creation rolls back stock, lines and order on failure');
}

$workers = [];
$db->pdo->beginTransaction();
try {
    $db->one('SELECT id FROM products WHERE id=? FOR UPDATE',[$product]);
    for ($index = 0; $index < 2; $index++) {
        $process = proc_open([PHP_BINARY,__DIR__.'/reservation-worker.php',(string) $customer,(string) $actor,(string) $product],
            [1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start reservation test worker.');
        }
        $workers[] = [$process,$pipes];
    }
    foreach ($workers as [$process,$pipes]) {
        if (trim((string) fgets($pipes[1])) !== 'ready') {
            throw new RuntimeException('Reservation worker did not reach the lock barrier.');
        }
    }
    $db->pdo->commit();
    $competing = [];
    foreach ($workers as $index=>[$process,$pipes]) {
        $orderId = (int) trim(stream_get_contents($pipes[1]));
        $problem = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        unset($workers[$index]);
        if (proc_close($process) !== 0 || !$orderId) {
            throw new RuntimeException('Reservation worker failed: '.$problem);
        }
        $competing[] = $orderId;
    }
    $reservations = array_column($db->rows('SELECT reserved FROM order_items WHERE order_id IN (?,?) ORDER BY reserved',$competing),'reserved');
    check($reservations === [2,20] && array_values($stock()) === [22,22],'simultaneous orders do not double-allocate stock');
} finally {
    if ($db->pdo->inTransaction()) {
        $db->pdo->rollBack();
    }
    foreach ($workers as [$process,$pipes]) {
        proc_terminate($process);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
    }
}
foreach (['catalogue-xml'=>'catalogue','sales-xml'=>'sales'] as $route=>$root) {
    check($admin->request($route) === 200,"HTTP XML $root");
    $xml = simplexml_load_string($admin->body);
    check($xml !== false && $xml->getName() === $root && str_contains($admin->body,'xml-stylesheet'),"valid styled XML $root");
    if ($root === 'sales') {
        check(str_contains($admin->body,'120000.00'),'sales report includes issued invoice');
    }
}
check($admin->post('products','save',['table'=>'products','category_id'=>$seedCategory,'sku'=>'BAD-PRICE','name'=>'Draft Shelf','price_cents'=>'12.345']) === 422 &&
    str_contains($admin->body,'Enter a valid decimal amount') && str_contains($admin->body,'Add product') &&
    str_contains($admin->body,'value="BAD-PRICE"') && str_contains($admin->body,'value="12.345"') &&
    !str_contains($admin->body,'Return to overview'),
    'product validation error stays on page and preserves input');
check($admin->post('products','save',['table'=>'products','category_id'=>$seedCategory,'sku'=>'NCF-001','name'=>'Chair Copy','price_cents'=>'1500']) === 409 &&
    str_contains($admin->body,'A duplicate or linked record prevents this change.') &&
    str_contains($admin->body,'value="Chair Copy"') && !str_contains($admin->body,'Return to overview'),
    'duplicate SKU conflict preserves product form');
check($staff->post('new-order','order',['customer'=>$customer,'delivery_date'=>'2099-02-02','products'=>[$product,$product],'quantities'=>[3,4]]) === 422 &&
    str_contains($staff->body,'Choose each product only once.') && str_contains($staff->body,'Order summary') &&
    str_contains($staff->body,'value="2099-02-02"') && str_contains($staff->body,'value="4"') &&
    !str_contains($staff->body,'Return to overview'),
    'new-order validation error preserves composer lines and delivery date');
check($staff->post('order','dispatch',['order'=>999999]) === 422 && str_contains($staff->body,'Return to overview'),
    'missing order POST falls back cleanly to error panel');
check($staff->post('login','logout') === 303 && $staff->request('dashboard') === 200 && str_contains($staff->body,'Sign in'),'logout invalidates session');

$isolatedConfigPath = getenv('ORDERFORGE_CONFIG');
$isolatedCfg = require $isolatedConfigPath;
$savedVerifyEnv = [];
foreach (['ORDERFORGE_DB_HOST','ORDERFORGE_DB_PORT','ORDERFORGE_DB_NAME','ORDERFORGE_DB_USER','ORDERFORGE_DB_PASSWORD'] as $k) {
    $savedVerifyEnv[$k] = getenv($k);
}
try {
    putenv('ORDERFORGE_DB_HOST='.$isolatedCfg['host']);
    putenv('ORDERFORGE_DB_PORT='.(string) $isolatedCfg['port']);
    putenv('ORDERFORGE_DB_NAME='.$isolatedCfg['database']);
    putenv('ORDERFORGE_DB_USER='.$isolatedCfg['username']);
    putenv('ORDERFORGE_DB_PASSWORD='.$isolatedCfg['password']);
    $envDb = Database::fromConfig(Database::envConfig());
    check($envDb->query('SELECT DATABASE()')->fetchColumn() === 'orderforge_verify','env DB configuration connects to isolated database');
} finally {
    foreach ($savedVerifyEnv as $k => $v) {
        if ($v === false) {
            putenv($k);
        } else {
            putenv("$k=$v");
        }
    }
}

$roSock = stream_socket_server('tcp://127.0.0.1:0',$errno,$errstr);
if (!$roSock) {
    throw new RuntimeException('Cannot allocate loopback port for read-only test.');
}
$roAddr = stream_socket_get_name($roSock,false);
fclose($roSock);
$roPort = (int) explode(':',$roAddr)[1];
$roSessions = dirname($isolatedConfigPath).'/ro-sessions';
if (!is_dir($roSessions)) {
    mkdir($roSessions,0700,true);
}
$roProc = proc_open(
    [PHP_BINARY,'-d','session.save_path='.$roSessions,'-S',"127.0.0.1:$roPort",'-t',dirname(__DIR__).'/public'],
    [1=>['pipe','w'],2=>['pipe','w']],
    $roPipes,
    dirname(__DIR__),
    array_merge(getenv(),['ORDERFORGE_DEMO_READONLY'=>'1'])
);
if (!is_resource($roProc)) {
    throw new RuntimeException('Cannot start read-only loopback test server.');
}
try {
    $ready = false;
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $probe = @fsockopen('127.0.0.1',$roPort,$errno,$errstr,1);
        if ($probe) {
            fclose($probe);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    if (!$ready) {
        throw new RuntimeException('Read-only loopback server did not become ready.');
    }
    $ro = new Browser("http://127.0.0.1:$roPort");
    check($ro->request('home') === 200 && $ro->request('dashboard') === 200 && str_contains($ro->body,'Sign in'),
        'read-only mode permits public landing and login gate');
    check($ro->post('login','login',['username'=>'test_admin','password'=>$password]) === 303,
        'read-only mode permits admin login');
    foreach (['dashboard','products','inventory','reports','catalogue-xml'] as $roPage) {
        check($ro->request($roPage) === 200,"read-only mode permits GET $roPage");
    }
    $snapshotBefore = [
        (int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
        (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        (int) $db->query('SELECT COUNT(*) FROM invoices')->fetchColumn(),
        array_values($stock()),
    ];
    check($ro->post('categories','save',['csrf'=>'invalid','table'=>'categories','name'=>'Blocked']) === 403 &&
        str_contains($ro->body,'Your form expired.'),
        'read-only mode preserves CSRF check');
    foreach ([
        ['categories','save',['table'=>'categories','name'=>'Blocked']],
        ['products','delete',['table'=>'products','id'=>$product]],
        ['inventory','stock',['product'=>$product,'delta'=>5]],
        ['materials','recipe',['product'=>$product,'material'=>$recipeMaterial,'amount'=>'1.000']],
        ['new-order','order',['customer'=>$customer,'products'=>[$product],'quantities'=>[1]]],
        ['order','dispatch',['order'=>$order]],
        ['order','cancel',['order'=>$order]],
        ['settings','settings',['business_name'=>'Changed','business_address'=>'Changed']],
        ['dashboard','unknown',[]],
    ] as [$roPage,$roAction,$roData]) {
        check($ro->post($roPage,$roAction,$roData) === 403 &&
            str_contains($ro->body,'This public demonstration is read-only. Changes are disabled.'),
            "read-only mode blocks POST $roAction with HTTP 403");
    }
    $snapshotAfter = [
        (int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
        (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        (int) $db->query('SELECT COUNT(*) FROM invoices')->fetchColumn(),
        array_values($stock()),
    ];
    check($snapshotBefore === $snapshotAfter,'read-only mode leaves database records unchanged');
    check($ro->post('login','logout') === 303 && $ro->request('dashboard') === 200 && str_contains($ro->body,'Sign in'),
        'read-only mode permits logout');
} finally {
    foreach ($roPipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    proc_terminate($roProc);
    proc_close($roProc);
}
