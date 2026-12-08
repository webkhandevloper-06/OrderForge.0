<?php
declare(strict_types=1);

final class Installation
{
    public static function schema(PDO $pdo, bool $upgrade): void
    {
        $directory = dirname(__DIR__).'/database';
        if (!$upgrade) {
            $pdo->exec(file_get_contents($directory.'/schema.sql'));
        }
        foreach (glob($directory.'/migrations/*.sql') as $file) {
            $pdo->exec(file_get_contents($file));
        }
    }

    public static function provision(string $administrator, string $password, int $port): void
    {
        $path = getenv('ORDERFORGE_CONFIG') ?: dirname(__DIR__).'/config/local.php';
        if ($administrator === '') {
            throw new DomainException('Choose the username of an existing MariaDB administrator.');
        }
        if (file_exists($path)) {
            throw new DomainException('The local configuration already exists. Use upgrade for an existing installation.');
        }

        $admin = new Database(new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",$administrator,$password,[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false,
        ]));
        if ((int) $admin->query("SELECT GET_LOCK('orderforge_db.provision',10)")->fetchColumn() !== 1) {
            throw new DomainException('Another OrderForge installation is running.');
        }
        try {
            $existing = $admin->query("SELECT EXISTS(SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='orderforge_db')
                OR EXISTS(SELECT 1 FROM mysql.user WHERE User='orderforge_app' AND Host='127.0.0.1')")->fetchColumn();
            if ($existing) {
                throw new DomainException('The OrderForge database or account already exists. Provisioning stopped without replacing it.');
            }
            // Reserve the config path before modifying database state. Never overwrite an existing file.
            $configFile = @fopen($path,'x');
            if ($configFile === false) {
                throw new DomainException('Cannot create the private local configuration file.');
            }
            $configured = false;
            try {
                $config = [
                    'host'=>'127.0.0.1','port'=>$port,'database'=>'orderforge_db',
                    'username'=>'orderforge_app','password'=>bin2hex(random_bytes(32)),
                ];
                $admin->pdo->exec('CREATE DATABASE orderforge_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $admin->pdo->exec('USE orderforge_db');
                self::schema($admin->pdo,false);
                $account = "'orderforge_app'@'127.0.0.1'";
                $verifier = '*'.strtoupper(sha1(sha1($config['password'],true)));
                $admin->pdo->exec('CREATE USER '.$account.' IDENTIFIED VIA mysql_native_password USING '.$admin->pdo->quote($verifier));
                $admin->pdo->exec('GRANT SELECT, INSERT, UPDATE, DELETE ON orderforge_db.* TO '.$account);
                DemoFixtures::install(new Database(Database::fromConfig($config)));
                $contents = '<?php return '.var_export($config,true).";\n";
                $configured = fwrite($configFile,$contents) === strlen($contents) && fflush($configFile);
                if (!$configured) {
                    throw new DomainException('Database created, but private configuration could not be written.');
                }
            } finally {
                fclose($configFile);
                if (!$configured) {
                    unlink($path);
                }
            }
        } finally {
            $admin->query("SELECT RELEASE_LOCK('orderforge_db.provision')");
        }
    }
}
