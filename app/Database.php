<?php
declare(strict_types=1);

final class Database
{
    public static function connect(): PDO
    {
        $path = getenv('ORDERFORGE_CONFIG') ?: dirname(__DIR__) . '/config/local.php';
        if (!is_file($path)) {
            throw new RuntimeException('Database configuration is missing.');
        }
        return self::fromConfig(require $path);
    }

    public static function fromConfig(array $config): PDO
    {
        return new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['database']),
            $config['username'],
            $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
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
