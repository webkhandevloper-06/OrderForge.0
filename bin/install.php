<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}
try {
    $pdo = Database::connect();
    $mode = $argv[1] ?? 'schema';
    if (in_array($mode,['schema','demo','upgrade'],true)) {
        if ($mode !== 'upgrade') {
            $pdo->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
        }
        $pdo->exec(file_get_contents(dirname(__DIR__).'/database/migrations/001-order-workflow.sql'));
        if ($mode === 'demo') {
            $db = new Database($pdo);
            $db->transaction(function () use ($db) {
                if ((int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn() !== 0) {
                    throw new DomainException('Demo seed requires an empty product catalogue.');
                }
                $db->pdo->exec(file_get_contents(dirname(__DIR__).'/database/seed.sql'));
            });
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
        (new Database($pdo))->query('INSERT INTO users (username,password_hash,role) VALUES (?,?,?)',
            [$username,password_hash($password,PASSWORD_DEFAULT),$role]);
    } else {
        throw new DomainException('Choose schema, demo, upgrade, or user.');
    }
    echo "Completed: $mode\n";
} catch (DomainException $error) {
    fwrite(STDERR,$error->getMessage()."\n");
    exit(1);
} catch (Throwable $error) {
    fwrite(STDERR,"Installation failed. Check private connection settings, privileges and whether the user or demo records already exist.\n");
    exit(1);
}
