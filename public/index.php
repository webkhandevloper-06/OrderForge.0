<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/Catalogue.php';
require dirname(__DIR__).'/app/Reports.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Content-Security-Policy: default-src \'self\'; style-src \'self\' \'unsafe-inline\'; frame-ancestors \'none\'; base-uri \'none\'; form-action \'self\'');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$post && ($_GET['page'] ?? 'home') === 'home') {
    require dirname(__DIR__).'/app/landing.php';
    exit;
}

session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>is_https_request()]);
ini_set('session.use_strict_mode','1');
ini_set('display_errors','0');
if (!session_start()) {
    http_response_code(503);
    exit('Session storage is unavailable.');
}
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$routes = ['dashboard','products','categories','customers','inventory','orders','new-order','order','production','materials','invoice','reports','settings','audit','catalogue-xml','sales-xml','availability','login'];
$page = $_GET['page'] ?? 'dashboard';
$page = is_string($page) && in_array($page,$routes,true) ? $page : 'missing';
$user = null;
$error = null;
$section = null;

try {
    $db = new Database(Database::connect());
} catch (Throwable $exception) {
    http_response_code(503);
    $error = 'Database setup is required. Follow the installation instructions in README.md.';
    require dirname(__DIR__).'/app/layout.php';
    exit;
}

$orders = new Orders($db);
$catalogue = new Catalogue($db);
$reports = new Reports($db);
if (isset($_SESSION['user_id'])) {
    $user = $db->query('SELECT id,username,role FROM users WHERE id=?',[$_SESSION['user_id']])->fetch() ?: null;
}

$render = static function () use (&$page, &$user, &$error, &$db, &$orders, &$catalogue, &$reports, &$post): ?string {
    if ($page === 'missing') {
        return null;
    }
    if (!$user) {
        $page = 'login';
    }
    $level = ob_get_level();
    ob_start();
    try {
        require dirname(__DIR__).'/app/views.php';
        return (string) ob_get_clean();
    } catch (Throwable) {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
        return null;
    }
};

try {
    if ($post) {
        $token = $_POST['csrf'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf'],$token)) {
            http_response_code(403);
            throw new DomainException('Your form expired. Reload the page and try again.');
        }
        require dirname(__DIR__).'/app/actions.php';
    }
    if (!$user) {
        $page = 'login';
    } elseif ($page === 'login') {
        redirect('dashboard');
    }
    if ($user && in_array($page,['settings','audit'],true) && $user['role'] !== 'admin') {
        http_response_code(403);
        throw new DomainException('Administrator access is required.');
    }
    if (in_array($page,['catalogue-xml','sales-xml'],true)) {
        $reports->xml($page === 'catalogue-xml' ? 'catalogue' : 'sales');
    }
    if ($page === 'availability') {
        $columns = ($_GET['detail'] ?? '') === '1' ? ',physical,reserved' : '';
        $product = $db->one('SELECT price_cents,physical-reserved AS available'.$columns.' FROM products WHERE id=?',
            [whole($_GET['id'] ?? null)]);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array_map('intval',$product), JSON_THROW_ON_ERROR);
        exit;
    }
    if ($page === 'dashboard') {
        $db->query("INSERT INTO page_visits VALUES ('dashboard',1) ON DUPLICATE KEY UPDATE visits=visits+1");
    }
    if ($page === 'missing') {
        http_response_code(404);
        throw new DomainException('Page not found.');
    }
    ob_start();
    try {
        require dirname(__DIR__).'/app/views.php';
        $section = ob_get_clean();
    } catch (Throwable $exception) {
        ob_end_clean();
        throw $exception;
    }
} catch (DomainException $exception) {
    if (http_response_code() < 400) {
        http_response_code($post ? 422 : 404);
    }
    $error = $exception->getMessage();
    if ($post && http_response_code() === 422 && isset($render)) {
        $section = $render();
    }
} catch (PDOException $exception) {
    http_response_code(str_starts_with((string) $exception->getCode(),'23') ? 409 : 500);
    $error = http_response_code() === 409 ? 'A duplicate or linked record prevents this change.' : 'The database operation failed. Please try again.';
    if ($post && http_response_code() === 409 && isset($render)) {
        $section = $render();
    }
} catch (Throwable $exception) {
    http_response_code(500);
    $error = 'An unexpected error interrupted the request.';
}
require dirname(__DIR__).'/app/layout.php';
