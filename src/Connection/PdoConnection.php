<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Connection;

use PDO;

final class PdoConnection implements Connection
{
    private PDO $pdo;

    public function __construct(PDO|string $dsn, string $user = '', string $password = '')
    {
        $this->pdo = $dsn instanceof PDO ? $dsn : new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public static function fromPdo(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<int, mixed> $bindings @return array<int, array<string, mixed>> */
    public function rows(string $sql, array $bindings): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<int, mixed> $bindings */
    public function statement(string $sql, array $bindings): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->rowCount();
    }

    public function lastInsertId(): string
    {
        $id = $this->pdo->lastInsertId();
        if ($id === false) {
            throw new \RuntimeException('PDO::lastInsertId() вернул false — соединение не установлено или запрос не выполнялся');
        }
        return $id;
    }
}
