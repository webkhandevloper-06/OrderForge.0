<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';
$db = new Database(Database::connect());
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'orderforge_db' ||
    (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn() !== 15) {
    throw new RuntimeException('Provisioned demo database check failed.');
}
try {
    $db->pdo->exec('CREATE TABLE orderforge_test_privilege_check (id INT)');
    throw new RuntimeException('Runtime account has unexpected schema privileges.');
} catch (PDOException $error) {
    if ((int) ($error->errorInfo[1] ?? 0) !== 1142) {
        throw $error;
    }
}
echo "PASS permanent provisioning procedure with DML-only application access on isolated MariaDB\n";
