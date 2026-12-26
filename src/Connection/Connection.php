<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Connection;

interface Connection
{
    /**
     * SELECT
     *
     * @param array<int, mixed> $bindings значения для плейсхолдеров ?
     * @return array<int, array<string, mixed>> список ассоциативных массивов
     */
    public function rows(string $sql, array $bindings): array;

    /**
     * INSERT/UPDATE/DELETE
     *
     * @param array<int, mixed> $bindings значения для плейсхолдеров ?
     * @return int количество затронутых строк (affected rows)
     */
    public function statement(string $sql, array $bindings): int;

    /** Получить последний ID */
    public function lastInsertId(): string;
}
