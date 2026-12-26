<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Connection\Connection;
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};

trait HasReadExecution
{
    /** @var array<string, mixed> */
    private array $spec;

    private readonly QueryCompiler $compiler;
    private readonly Connection $connection;
    private readonly DebugSink $debug;

    /** @return array<int, array<string, mixed>> */
    public function getAll(): array
    {
        $compiled = $this->compiler->compile($this->spec);

        $event = str_replace(' ', '.', strtolower($this->spec['type']));

        $this->debug->log($event, [
            'sql'      => $compiled->sql,
            'bindings' => $compiled->bindings,
        ]);
        $rows = $this->connection->rows($compiled->sql, $compiled->bindings);
        $this->debug->log($event . '.result', ['count' => count($rows)]);
        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function getOne(): ?array
    {
        return $this->getAll()[0] ?? null;    // null, не false (LSP) и не reset()
    }

    /** @return array<string|int, array<string, mixed>> */
    public function getIndexedRows(string $index = 'id'): array
    {
        $rows = $this->getAll();
        $indexed = [];
        foreach ($rows as $row) {
            if (isset($row[$index])) {
                $indexed[$row[$index]] = $row;
            }
        }
        return $indexed;
    }
}
