<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

final class CompiledQuery
{
    /**
     * @param array<int, mixed> $bindings
     */
    public function __construct(
        public readonly string $sql,
        public readonly array $bindings,
    ) {}
}
