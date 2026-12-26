<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Connection\Connection;
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};

final class DeleteQuery implements Writable
{
    use HasWhereClause;
    use HasDebugSwitch;

    public function __construct(
        private readonly QueryCompiler $compiler,
        private readonly Connection $connection,
        string $table,
        private readonly DebugSink $debug = new NullDebugSink(),

    ) {
        $this->spec = ['type' => 'DELETE', 'table' => $table];
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): self
    {
        $where = $this->whereClause($name, $arguments);
        if ($where !== null) {
            return $where;
        }

        throw new \BadMethodCallException("Method {$name} does not exist on " . static::class);
    }

    public function execute(): int
    {
        $compiled = $this->compiler->compile($this->spec);
        $this->debug->log('delete', [
            'sql'      => $compiled->sql,
            'bindings' => $compiled->bindings,
        ]);
        $statements = $this->connection->statement($compiled->sql, $compiled->bindings);
        return $statements;
    }
}
