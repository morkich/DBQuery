<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Connection\Connection;
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};

final class InsertQuery implements Insertable
{
    use HasSetClause;
    use HasDebugSwitch;

    public function __construct(
        private readonly QueryCompiler $compiler,
        private readonly Connection $connection,
        string $table,
        private readonly DebugSink $debug = new NullDebugSink(),
    ) {
        $this->spec = ['type' => 'INSERT', 'table' => $table, 'values' => []];
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): self
    {
        $set = $this->setClause($name, $arguments);
        if ($set !== null) return $set;

        throw new \BadMethodCallException("Method {$name} does not exist on " . static::class);
    }

    /**
     * Массовая вставка: колонки берутся из set()/set_*, каждая строка должна их содержать.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function setRows(array $rows): self
    {
        $this->spec['rows'] = $rows;
        return $this;
    }

    public function flagIgnore(bool $isFlagIgnore): self
    {
        $this->spec['ignore'] = $isFlagIgnore;
        return $this;
    }

    public function execute(): string
    {
        $compiled = $this->compiler->compile($this->spec);
        $this->debug->log('insert', [
            'sql'      => $compiled->sql,
            'bindings' => $compiled->bindings,
        ]);
        $this->connection->statement($compiled->sql, $compiled->bindings);
        return $this->connection->lastInsertId();
    }
}
