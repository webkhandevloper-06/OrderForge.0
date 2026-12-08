<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || count($argv) !== 2) {
    exit(1);
}
try {
    $port = (int) $argv[1];
    $secret = getenv('ORDERFORGE_TEST_ROOT');
    $path = getenv('ORDERFORGE_CONFIG');
    if ($port < 1024 || !$secret || !$path) {
        throw new RuntimeException('Missing isolated instance settings.');
    }
    $root = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",'root',$secret);
    $root->exec('CREATE DATABASE orderforge_verify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $password = bin2hex(random_bytes(20));
    $root->exec("CREATE USER 'verify_app'@'127.0.0.1' IDENTIFIED BY ".$root->quote($password));
    $root->exec("GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,INDEX,REFERENCES ON orderforge_verify.* TO 'verify_app'@'127.0.0.1'");
    $config = ['host'=>'127.0.0.1','port'=>$port,'database'=>'orderforge_verify','username'=>'verify_app','password'=>$password];
    if (file_put_contents($path,'<?php return '.var_export($config,true).';') === false) {
        throw new RuntimeException('Cannot write temporary test configuration.');
    }
} catch (Throwable $error) {
    fwrite(STDERR,"Isolated database provisioning failed.\n");
    exit(1);
}
