<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/DemoFixtures.php';
require dirname(__DIR__).'/app/Installation.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}
try {
    $mode = $argv[1] ?? 'schema';
    if ($mode === 'provision') {
        $input = stream_get_contents(STDIN);
        $password = base64_decode(trim($input),true);
        if ($input === '' || $password === false) {
            throw new DomainException('Supply the administrator credential on standard input using the README procedure.');
        }
        Installation::provision($argv[2] ?? '',$password,whole($argv[3] ?? 3306,1,65535));
    } elseif (in_array($mode,['schema','demo','upgrade'],true)) {
        $pdo = Database::connect();
        Installation::schema($pdo,$mode === 'upgrade');
        if ($mode === 'demo') {
            DemoFixtures::install(new Database($pdo));
        }
    } elseif ($mode === 'user') {
        [$username,$role] = [$argv[2] ?? '',$argv[3] ?? 'admin'];
        if (!preg_match('/\A[A-Za-z0-9_.-]{3,60}\z/',$username) || !in_array($role,['admin','staff'],true)) {
            throw new DomainException('Use bin/install.php user USERNAME admin|staff.');
        }
        $password = stream_get_contents(STDIN);
        $password = rtrim($password,"\r\n");
        if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password,"\0")) {
            throw new DomainException('Supply a password of 12 to 72 bytes on standard input.');
        }
        (new Database(Database::connect()))->query('INSERT INTO users (username,password_hash,role) VALUES (?,?,?)',
            [$username,password_hash($password,PASSWORD_DEFAULT),$role]);
    } else {
        throw new DomainException('Choose provision, schema, demo, upgrade, or user.');
    }
    echo "Completed: $mode\n";
} catch (DomainException $error) {
    fwrite(STDERR,$error->getMessage()."\n");
    exit(1);
} catch (Throwable $error) {
    fwrite(STDERR,"Installation failed. Check private connection settings, privileges and whether the user or demo records already exist.\n");
    exit(1);
}
