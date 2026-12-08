<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';

if (PHP_SAPI !== 'cli' || count($argv) !== 4) {
    exit(1);
}
$db = new Database(Database::connect());
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'orderforge_verify') {
    exit(1);
}
echo "ready\n";
flush();
echo (new Orders($db))->create((int) $argv[1],(int) $argv[2],[(int) $argv[3]=>20])."\n";
