<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Connection\Connection;
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};
use Mrkch\DBQuery\Loading\EagerLoader;

final class SelectQuery implements Readable
{
    use HasWhereClause;
    use HasReadExecution;
    use HasDebugSwitch;

    private string $contextTable;

    public function __construct(
        private readonly QueryCompiler $compiler,
        private readonly Connection $connection,
        string $table,
        private readonly DebugSink $debug = new NullDebugSink(),

    ) {
        $this->spec = ['type' => 'SELECT', 'table' => $table, 'columns' => []];
        $this->contextTable = $table;
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): self
    {
        $where = $this->whereClause($name, $arguments, $this->contextTable);
        if ($where !== null) {
            return $where;
        }

        if (str_starts_with($name, 'joinLeft_')) {
            $joinTable = substr($name, strlen('joinLeft_'));

            Identifier::assertValid($joinTable, 'table');
            Identifier::assertValid($arguments[0], 'column');
            Identifier::assertValid($arguments[1], 'column');

            [$mainCol, $secondCol] = array_map('strval', $arguments);

            $this->contextTable = $joinTable;

            return $this->join([
                'table' => $joinTable,
                'on'    => [$mainCol, $secondCol],
            ]);
        }

        if (str_starts_with($name, 'col_')) {
            $col = substr($name, strlen('col_'));
            Identifier::assertValid($col, 'column');

            $alias = $arguments[0] ?? '';
            if (is_string($alias) && $alias !== '') {
                Identifier::assertValid($alias, 'column');
                $this->spec['columns'][] = $this->contextTable . '.' . $col . ' AS ' . $alias;
            } else {
                $this->spec['columns'][] = $this->contextTable . '.' . $col;
            }
            return $this;
        }

        if (str_starts_with($name, 'jsonString_')) {
            $col = substr($name, strlen('jsonString_'));
            Identifier::assertValid($col, 'column');

            $alias = $arguments[0] ?? '';
            if (is_string($alias) && $alias !== '') {
                Identifier::assertValid($alias, 'column');
            } else {
                $alias = $col;   // легаси: AS {сама колонка}
            }

            $this->spec['columns'][] = 'JSON_UNQUOTE(' . $this->contextTable . '.' . $col . ') AS ' . $alias;
            return $this;
        }

        if (str_starts_with($name, 'orderBy_')) {
            $column = substr($name, strlen('orderBy_'));
            Identifier::assertValid($column, 'column');

            return $this->addOrder($column, $arguments[0] ?? 'ASC');
        }

        if (str_starts_with($name, 'orWhere_')) {
            $column = substr($name, strlen('orWhere_'));
            $op = $arguments[1] ?? '=';
            return $this->where(
                WhereClause::op($column, $op, $arguments[0] ?? null)
                    ->or()
                    ->withTable($this->contextTable)
            );
        }

        if (str_starts_with($name, 'whereInSet_')) {
            $column = substr($name, strlen('whereInSet_'));
            return $this->where(
                WhereClause::inSet($column, $arguments[0] ?? null)
                    ->withTable($this->contextTable)
            );
        }

        throw new \BadMethodCallException("Method {$name} does not exist on " . static::class);
    }

    public function columns(string ...$columns): self
    {
        $this->spec['columns'] = $columns === [] ? ['*'] : $columns;
        return $this;
    }

    public function colAll(): self
    {
        $this->spec['columns'] = ['*'];
        return $this;
    }

    /**
     * @param array{table: string, on: array{string, string}} $join
     */
    public function join(array $join): self
    {
        $this->spec['join'] = $join;
        return $this;
    }

    /**
     * @param array<int, array{column: string, type?: string, table?: string}> $orders
     */
    public function orderBy(array $orders): self
    {
        $this->spec['orders'] = $orders;
        return $this;
    }

    public function orderByColumn(string $col, string $type = 'ASC'): self
    {
        Identifier::assertValid($col, 'column');
        return $this->addOrder($col, $type);
    }

    private function addOrder(string $column, string $type): self
    {
        $normalized = strtoupper($type);
        if (!in_array($normalized, ['ASC', 'DESC'], true)) {
            throw new \InvalidArgumentException("Order type must be ASC or DESC, got: {$type}");
        }

        $this->spec['orders'][] = [
            'column' => $column,
            'type'   => $normalized,
            'table'  => $this->contextTable,
        ];
        return $this;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        $this->spec['limit'] = $limit;
        if ($offset > 0) {
            $this->spec['offset'] = $offset;
        }
        return $this;
    }

    /**
     * @param array<int, array<string, mixed>> $rows строки-получатели (модифицируются на месте)
     * @param string $indexName ключевая колонка в $related (обычно id)
     * @param string $secondIndex FK-колонка в $rows
     */
    public function appendToRows(array &$rows, string $indexName = 'id', string $secondIndex = 'id'): void
    {
        (new EagerLoader($this))->load($rows, $secondIndex, $indexName);
    }
}
