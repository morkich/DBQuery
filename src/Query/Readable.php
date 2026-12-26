<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

interface Readable
{
    /** @return array<int, array<string, mixed>> */
    public function getAll(): array;

    /** @return array<string, mixed>|null */
    public function getOne(): ?array;

    /** @return array<string|int, array<string, mixed>> */
    public function getIndexedRows(string $index = 'id'): array;
}
