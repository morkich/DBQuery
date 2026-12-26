<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Connection\Connection;
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};

final class UpdateQuery implements Writable
{
    use HasSetClause;
    use HasWhereClause;
    use HasDebugSwitch;

    public function __construct(
        private readonly QueryCompiler $compiler,
        private readonly Connection $connection,
        string $table,
        private readonly DebugSink $debug = new NullDebugSink(),
    ) {
        $this->spec = ['type' => 'UPDATE', 'table' => $table, 'values' => []];
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): self
    {
        $set = $this->setClause($name, $arguments);
        if ($set !== null) return $set;

        $where = $this->whereClause($name, $arguments);
        if ($where !== null) return $where;

        throw new \BadMethodCallException("Method {$name} does not exist on " . static::class);
    }

    /**
     * Массовое обновление (CASE WHEN): обновляются пересечение set()-колонок и ключей строк.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function setRows(array $rows, string $colForUpdate = 'id'): self
    {
        Identifier::assertValid($colForUpdate, 'column');
        $this->spec['rows'] = $rows;
        $this->spec['colForUpdate'] = $colForUpdate;
        return $this;
    }

    public function execute(): int
    {
        $compiled = $this->compiler->compile($this->spec);
        $this->debug->log('update', [
            'sql'      => $compiled->sql,
            'bindings' => $compiled->bindings,
        ]);
        return $this->connection->statement($compiled->sql, $compiled->bindings);
    }
}
