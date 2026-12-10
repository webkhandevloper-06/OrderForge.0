<?php
$action = field('action',30);
if ($action === 'login') {
    $username = field('username',60);
    $password = $_POST['password'] ?? null;
    $record = $db->query('SELECT * FROM users WHERE username=?',[$username])->fetch();
    $hash = $record['password_hash'] ?? '$2y$12$G8LE0fFtv.QTt1a0caAiUuCIP5aJm5qU8sg2KbX8kUSu6.1ir/N/q';
    if (!is_string($password) || strlen($password) > 72 || str_contains($password,"\0") || !password_verify($password,$hash) || !$record) {
        $failures = (int) ($_SESSION['login_failures'] ?? 0) + 1;
        $_SESSION['login_failures'] = $failures;
        if ($record) {
            $recent = (int) $db->query(
                "SELECT COUNT(*) FROM audit_logs WHERE user_id=? AND action='auth.failed' AND created_at>=DATE_SUB(NOW(),INTERVAL 5 MINUTE)",
                [$record['id']]
            )->fetchColumn();
            $failures = max($failures, $recent + 1);
            if ($recent < 20) {
                $db->audit((int) $record['id'],'auth.failed','Failed sign-in attempt');
            }
        }
        usleep(min(2_000_000, 250_000 * $failures));
        throw new DomainException('Invalid username or password.');
    }
    session_regenerate_id(true);
    $_SESSION = ['user_id'=>$record['id'],'csrf'=>bin2hex(random_bytes(32))];
    $db->audit((int) $record['id'],'auth.login','Signed in');
    redirect('dashboard');
}
if (!$user) {
    http_response_code(401);
    throw new DomainException('Sign in to continue.');
}
$actor = (int) $user['id'];
if ($action === 'logout') {
    $_SESSION = [];
    setcookie(session_name(),'',[
        'expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Strict',
        'secure'=>session_get_cookie_params()['secure']
    ]);
    session_destroy();
    redirect('login');
}
if (demo_readonly()) {
    http_response_code(403);
    throw new DomainException('This public demonstration is read-only. Changes are disabled.');
}
switch ($action) {
    case 'save':
    case 'delete':
        $table = field('table',30);
        if ($action === 'delete' || $table !== 'customers') {
            admin($user);
        }
        $catalogue->save($table,whole($_POST['id'] ?? 0,$action === 'delete' ? 1 : 0),$actor,$action === 'delete');
        flash($action === 'delete' ? 'Record deleted.' : 'Record saved.');
        redirect($table);
    case 'stock':
        admin($user);
        $orders->adjust(whole($_POST['product'] ?? null),$actor,whole($_POST['delta'] ?? null,-1000000,1000000));
        flash('Stock adjusted.');
        redirect('inventory');
    case 'recipe':
        admin($user);
        $catalogue->recipe($actor,whole($_POST['product'] ?? null),whole($_POST['material'] ?? null),amount(field('amount',11),3));
        flash('Material recipe updated.');
        redirect('materials');
    case 'order':
        $products = $_POST['products'] ?? null;
        $quantities = $_POST['quantities'] ?? null;
        if (!is_array($products) || !is_array($quantities) || array_keys($products) !== array_keys($quantities) || count($products) > 50) {
            throw new DomainException('Invalid order lines.');
        }
        $lines = [];
        foreach ($products as $index => $product) {
            $id = whole($product);
            if (isset($lines[$id])) {
                throw new DomainException('Choose each product only once.');
            }
            $lines[$id] = whole($quantities[$index],1,1000000);
        }
        $request = field('request_token',32);
        if (!preg_match('/\A[a-f0-9]{32}\z/',$request)) {
            throw new DomainException('Reload the order form before submitting.');
        }
        $delivery = field('delivery_date',10,true);
        if ($delivery !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d',$delivery);
            if (!$date || $date->format('Y-m-d') !== $delivery || $delivery < '1000-01-01') {
                throw new DomainException('Enter a valid delivery date.');
            }
        }
        $id = $orders->create(whole($_POST['customer'] ?? null),$actor,$lines,$delivery ?: null,$request);
        flash('Order created and stock reserved.');
        redirect('order',['id'=>$id]);
    case 'produce':
        $id = whole($_POST['order'] ?? null);
        $orders->produce($id,whole($_POST['task'] ?? null),$actor,whole($_POST['units'] ?? null,1,1000000));
        flash('Production progress recorded.');
        redirect('order',['id'=>$id]);
    case 'cancel':
    case 'dispatch':
        $id = whole($_POST['order'] ?? null);
        $invoice = $orders->finish($id,$actor,$action === 'dispatch');
        flash($invoice ? 'Order dispatched and invoice issued.' : 'Order cancelled and reservations released.');
        redirect($invoice ? 'invoice' : 'order',['id'=>$invoice ?? $id]);
    case 'settings':
        admin($user);
        $name = field('business_name');
        $address = field('business_address',255);
        $db->transaction(function () use ($db,$actor,$name,$address) {
            $db->query('UPDATE settings SET business_name=?,business_address=? WHERE id=1',[$name,$address]);
            $db->audit($actor,'settings.update','Business profile updated');
        });
        flash('Settings saved.');
        redirect('settings');
    default:
        throw new DomainException('Unknown action.');
}
