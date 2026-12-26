<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Connection;

final class LazyConnection implements Connection
{
    private ?Connection $inner = null;

    /** @param \Closure(): Connection $factory */
    public function __construct(private readonly \Closure $factory) {}

    private function inner(): Connection
    {
        return $this->inner ??= ($this->factory)();
    }

    /** @param array<int, mixed> $bindings @return array<int, array<string, mixed>> */
    public function rows(string $sql, array $bindings): array
    {
        return $this->inner()->rows($sql, $bindings);
    }

    /** @param array<int, mixed> $bindings */
    public function statement(string $sql, array $bindings): int
    {
        return $this->inner()->statement($sql, $bindings);
    }

    public function lastInsertId(): string
    {
        return $this->inner()->lastInsertId();
    }
}
