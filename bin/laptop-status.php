<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$required = ['pdo_mysql','mbstring','xmlwriter','simplexml'];
foreach ($required as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, "Missing PHP extension: $extension\n");
        exit(1);
    }
}
if (PHP_VERSION_ID < 80100 || PHP_INT_SIZE < 8) {
    fwrite(STDERR, "OrderForge needs 64-bit PHP 8.1 or newer.\n");
    exit(1);
}
if (($argv[1] ?? '') !== 'database') {
    exit(0);
}

require dirname(__DIR__).'/app/bootstrap.php';
try {
    $db = new Database(Database::connect());
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'orderforge_db') {
        throw new RuntimeException('Unexpected database.');
    }
    $db->query('SELECT description,stock_unit,reorder_level FROM products LIMIT 0');
    $db->query('SELECT delivery_date,request_token FROM orders LIMIT 0');
    $admin = $db->query("SELECT EXISTS(SELECT 1 FROM users WHERE role='admin')")->fetchColumn();
    echo $admin ? "configured\n" : "needs-admin\n";
} catch (Throwable) {
    fwrite(STDERR, "The private configuration could not connect to the expected OrderForge schema. Existing records were not modified.\n");
    exit(1);
}
