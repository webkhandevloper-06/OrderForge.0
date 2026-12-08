<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';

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

$base = $argv[1] ?? '';
if ($base === '') {
    exit(0);
}
$db = new Database(Database::connect());
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'orderforge_verify') {
    throw new RuntimeException('Integration checks require the isolated orderforge_verify database.');
}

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
    !str_contains($admin->body,'Garlands'),'prepared database search');
check($admin->post('categories','save',['table'=>'categories','id'=>$category,'name'=>'Demo revised']) === 303,'category update');
check($admin->post('categories','delete',['table'=>'categories','id'=>$category]) === 303 &&
    !$db->query('SELECT id FROM categories WHERE id=?',[$category])->fetch(),'category delete');
$customer = (int) $db->one('SELECT id FROM customers ORDER BY id LIMIT 1')['id'];
$product = (int) $db->one("SELECT id FROM products WHERE sku='GAR-001'")['id'];
$second = (int) $db->one("SELECT id FROM products WHERE sku='BUN-001'")['id'];
check($staff->post('customers','save',['table'=>'customers','name'=>'Test customer','email'=>'test@example.com','phone'=>'+91 123456789','address'=>'Test address']) === 303,'staff customer creation');
$testCustomer = (int) $db->one("SELECT id FROM customers WHERE email='test@example.com'")['id'];
check($staff->post('customers','save',['table'=>'customers','id'=>$testCustomer,'name'=>'Test customer revised','email'=>'test@example.com','phone'=>'+91 123456789','address'=>'Test address']) === 303 &&
    $db->one('SELECT name FROM customers WHERE id=?',[$testCustomer])['name'] === 'Test customer revised','customer update');
check($admin->post('customers','delete',['table'=>'customers','id'=>$testCustomer]) === 303,'customer deletion');
$seedCategory = (int) $db->one("SELECT id FROM categories WHERE name='Garlands'")['id'];
check($admin->post('products','save',['table'=>'products','category_id'=>$seedCategory,'sku'=>'TEST-1','name'=>'Foil & paper','price_cents'=>'12.34']) === 303,'product creation');
$testProduct = (int) $db->one("SELECT id FROM products WHERE sku='TEST-1'")['id'];
check($admin->post('products','save',['table'=>'products','id'=>$testProduct,'category_id'=>$seedCategory,'sku'=>'TEST-1','name'=>'Foil & paper','price_cents'=>'12.35']) === 303 &&
    (int) $db->one('SELECT price_cents FROM products WHERE id=?',[$testProduct])['price_cents'] === 1235,'exact product price update');
check($admin->request('catalogue-xml') === 200 && str_contains($admin->body,'Foil &amp; paper'),'XML escapes product data');
check($admin->post('products','delete',['table'=>'products','id'=>$testProduct]) === 303,'unused product deletion');
check($admin->post('settings','settings',['business_name'=>'Demo Forge','business_address'=>'Demo office']) === 303,'business settings update');
check($admin->post('inventory','stock',['product'=>$product,'delta'=>50]) === 303,'opening stock adjustment');
check($staff->request('availability&id='.$product) === 200 &&
    json_decode($staff->body,true) === ['price_cents'=>9500,'available'=>50],'authenticated live stock preview');
check($admin->post('inventory','stock',['product'=>$second,'delta'=>3]) === 303,'second product adjustment');
$stock = static fn () => $db->one('SELECT physical,reserved FROM products WHERE id=?',[$product]);
$state = static fn (int $order) => $db->one('SELECT status FROM orders WHERE id=?',[$order])['status'];
$new = static function (Browser $browser, array $items) use ($customer): int {
    check($browser->post('new-order','order',['customer'=>$customer,'products'=>array_keys($items),'quantities'=>array_values($items)]) === 303,'create order');
    return $browser->id();
};
$prior = $new($staff,[$product=>20]);
$replay = ['customer'=>$customer,'products'=>[$second],'quantities'=>[1],'request_token'=>bin2hex(random_bytes(16)),'delivery_date'=>'2099-01-01'];
check($staff->post('new-order','order',$replay) === 303,'order with a delivery date');
$replayedOrder = $staff->id();
check($staff->post('new-order','order',$replay) === 303 && $staff->id() === $replayedOrder &&
    (int) $db->query('SELECT COUNT(*) FROM orders WHERE request_token=?',[$replay['request_token']])->fetchColumn() === 1 &&
    (int) $db->one('SELECT reserved FROM products WHERE id=?',[$second])['reserved'] === 1,'duplicate order confirmation is idempotent');
check($admin->request('dashboard') === 200 && str_contains($admin->body,'2099-01-01') &&
    str_contains($admin->body,'Order status distribution'),'dashboard delivery deadline and order status');
check($staff->post('order','cancel',['order'=>$replayedOrder]) === 303,'release dated test order stock');
$order = $new($staff,[$product=>100,$second=>2]);
check(array_values($stock()) === [50,50] && $state($prior) === 'ready' && $state($order) === 'production','50 physical / 20 previously reserved / 30 newly reserved');
$task = $db->one('SELECT t.* FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id WHERE i.order_id=?',[$order]);
check((int) $task['required_qty'] === 70,'70 unit production requirement');
check($admin->request('order&id='.$order) === 200 && str_contains($admin->body,'87.500'),'material estimate from matrix multiplication');
check($admin->post('order','dispatch',['order'=>$order]) === 422,'premature dispatch blocked');
check($admin->post('inventory','stock',['product'=>$product,'delta'=>-1]) === 422 && array_values($stock()) === [50,50],'stock below reservations blocked');
check($admin->post('order','produce',['order'=>$order,'task'=>$task['id'],'units'=>71]) === 422,'overproduction blocked');
check($staff->post('order','produce',['order'=>$order,'task'=>$task['id'],'units'=>35]) === 303 && $state($order) === 'production','partial production');
check($staff->post('order','produce',['order'=>$order,'task'=>$task['id'],'units'=>35]) === 303 && $state($order) === 'ready' &&
    array_values($stock()) === [120,120],'production completion reserves manufactured stock');
check($staff->post('order','dispatch',['order'=>$order]) === 303,'dispatch issues invoice');
$invoice = $staff->id();
check(array_values($stock()) === [20,20] && $state($order) === 'dispatched','dispatch deducts physical and reserved inventory');
check((int) $db->one('SELECT total_cents FROM invoices WHERE id=?',[$invoice])['total_cents'] === 975000 &&
    count($db->rows('SELECT id FROM invoice_items WHERE invoice_id=?',[$invoice])) === 2,'exact multi-product invoice total and lines');
check($admin->request('invoice&id='.$invoice) === 200 && str_contains($admin->body,'9750.00') &&
    str_contains($admin->body,'Academic demonstration') && str_contains($admin->body,'Demo Forge'),'printable invoice and business snapshot');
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
        check(str_contains($admin->body,'9750.00'),'sales report includes issued invoice');
    }
}
check($staff->post('login','logout') === 303 && $staff->request('dashboard') === 200 && str_contains($staff->body,'Sign in'),'logout invalidates session');
