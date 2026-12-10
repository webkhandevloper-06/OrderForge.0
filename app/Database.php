<?php
declare(strict_types=1);

final class Database
{
    public static function connect(): PDO
    {
        $path = getenv('ORDERFORGE_CONFIG');
        if (is_string($path) && $path !== '') {
            if (!is_file($path)) {
                throw new RuntimeException('Database configuration is missing.');
            }
            return self::fromConfig(require $path);
        }
        $local = dirname(__DIR__) . '/config/local.php';
        if (is_file($local)) {
            return self::fromConfig(require $local);
        }
        return self::fromConfig(self::envConfig());
    }

    private static function logDiagnostic(string $stage, ?PDOException $exception = null, array $secrets = [], ?string $sslCaPath = null): void
    {
        $vars = ['ORDERFORGE_DB_HOST','ORDERFORGE_DB_PORT','ORDERFORGE_DB_NAME','ORDERFORGE_DB_USER','ORDERFORGE_DB_PASSWORD','ORDERFORGE_DB_SSL_CA'];
        $presence = [];
        foreach ($vars as $var) {
            $val = getenv($var);
            $presence[] = $var . '=' . ($val !== false && $val !== '' ? 'present' : 'missing');
        }
        $sslCa = trim((string) ($sslCaPath ?? (getenv('ORDERFORGE_DB_SSL_CA') ?: '')));
        $sslStatus = $sslCa === '' ? 'unset' : (!str_contains($sslCa, "\0") && is_file($sslCa) && is_readable($sslCa) ? 'readable' : 'unreadable');
        $parts = ['OrderForge DB diagnostic', "stage=$stage", implode(' ', $presence), "ssl_ca=$sslStatus"];
        if ($exception !== null) {
            $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
            $driverCode = (string) ($exception->errorInfo[1] ?? '');
            $message = (string) preg_replace('/[\r\n\t\x00-\x1F\x7F]+/', ' ', $exception->getMessage());
            foreach ($secrets as $secret) {
                if (is_string($secret) && $secret !== '') {
                    $message = str_replace($secret, '[REDACTED]', $message);
                }
            }
            $message = (string) preg_replace("/'[^']*'@'[^']*'/", "'[USER]'@'[HOST]'", $message);
            $parts[] = 'sqlstate=' . $sqlState;
            $parts[] = 'driver_code=' . ($driverCode !== '' ? $driverCode : 'none');
            $parts[] = 'message=' . substr($message, 0, 220);
        }
        error_log(implode(' | ', $parts));
    }

    public static function envConfig(): array
    {
        $read = static fn (string $name): ?string => ($value = getenv($name)) === false ? null : $value;
        $host = trim((string) ($read('ORDERFORGE_DB_HOST') ?? ''));
        $portRaw = trim((string) ($read('ORDERFORGE_DB_PORT') ?? ''));
        $database = trim((string) ($read('ORDERFORGE_DB_NAME') ?? ''));
        $username = trim((string) ($read('ORDERFORGE_DB_USER') ?? ''));
        $password = $read('ORDERFORGE_DB_PASSWORD');
        $sslCa = trim((string) ($read('ORDERFORGE_DB_SSL_CA') ?? ''));

        if ($host === '' && $database === '' && $username === '' && ($password === null || $password === '')) {
            self::logDiagnostic('env_missing');
            throw new RuntimeException('Database configuration is missing.');
        }
        if ($host === '' || $database === '' || $username === '' || $password === null || $password === '') {
            self::logDiagnostic('env_incomplete');
            throw new RuntimeException('Database configuration is invalid.');
        }
        $port = $portRaw === '' ? 3306 : filter_var($portRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if ($port === false) {
            self::logDiagnostic('env_invalid_port');
            throw new RuntimeException('Database configuration is invalid.');
        }
        $config = [
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
        ];
        if ($sslCa !== '') {
            $config['ssl_ca'] = $sslCa;
        }
        return $config;
    }

    public static function pdoOptions(array $config): array
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $sslCa = $config['ssl_ca'] ?? null;
        if (is_string($sslCa) && $sslCa !== '') {
            if (str_contains($sslCa, "\0") || !is_file($sslCa) || !is_readable($sslCa)) {
                self::logDiagnostic('ssl_ca_invalid', null, [], $sslCa);
                throw new RuntimeException('Database configuration is invalid.');
            }
            $sslCaAttr = defined('Pdo\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
            $options[$sslCaAttr] = $sslCa;
        }
        return $options;
    }

    public static function fromConfig(array $config): PDO
    {
        $host = $config['host'] ?? null;
        $database = $config['database'] ?? null;
        $username = $config['username'] ?? null;
        $password = $config['password'] ?? null;
        $port = filter_var($config['port'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if (!is_string($host) || $host === '' || preg_match('/[\s;\0]/', $host) ||
            !is_string($database) || $database === '' || preg_match('/[;\0]/', $database) ||
            !is_string($username) || $username === '' || str_contains($username, "\0") ||
            !is_string($password) || str_contains($password, "\0") ||
            $port === false) {
            self::logDiagnostic('config_invalid');
            throw new RuntimeException('Database configuration is invalid.');
        }
        $options = self::pdoOptions($config);
        try {
            return new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
                $username,
                $password,
                $options
            );
        } catch (PDOException $exception) {
            $sslCa = is_string($config['ssl_ca'] ?? null) ? $config['ssl_ca'] : null;
            self::logDiagnostic('pdo_connect', $exception, [$password, $username, $host, $database], $sslCa);
            throw new RuntimeException('Database connection failed.');
        }
    }

    public function __construct(public readonly PDO $pdo) {}

    public function query(string $sql, array $arguments = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($arguments);
        return $statement;
    }

    public function rows(string $sql, array $arguments = []): array
    {
        return $this->query($sql, $arguments)->fetchAll();
    }

    public function one(string $sql, array $arguments = []): array
    {
        return $this->query($sql, $arguments)->fetch() ?: throw new DomainException('Record not found.');
    }

    public function id(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function transaction(callable $operation): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $operation();
        }
        $this->pdo->beginTransaction();
        try {
            $result = $operation();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function audit(int $actor, string $action, string $detail): void
    {
        $this->query('INSERT INTO audit_logs (user_id,action,detail) VALUES (?,?,?)', [$actor,$action,$detail]);
    }
}
