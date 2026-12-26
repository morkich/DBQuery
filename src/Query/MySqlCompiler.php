<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;


final class MySqlCompiler implements QueryCompiler
{
    /** @param array<string, mixed> $spec */
    public function compile(array $spec): CompiledQuery
    {
        $type     = strtoupper($spec['type'] ?? 'SELECT');
        $table    = '`' . ($spec['table'] ?? '') . '`';
        $bindings = [];

        $sql = match ($type) {
            'SELECT'     => $this->compileSelect($spec, $table, $bindings),
            'INSERT'     => $this->compileInsert($spec, $table, $bindings),
            'UPDATE'     => $this->compileUpdate($spec, $table, $bindings),
            'DELETE'     => $this->compileDelete($spec, $table, $bindings),
            'SHOW COLUMNS' => $this->compileDescribe($table),
            default  => throw new \InvalidArgumentException("Unsupported query type: {$type}"),
        };

        return new CompiledQuery($sql, $bindings);
    }

    /**
     * @param array<string, mixed> $spec
     * @param array<int, mixed> $bindings
     */
    private function compileSelect(array $spec, string $table, array &$bindings): string
    {
        $columns = $spec['columns'] ?? [];
        if ($columns === []) {
            $columns = ['*'];   // выборка без колонок = всё;
        }
        $colSql  = implode(', ', array_map(
            fn(string $c): string => $this->renderColumn($c),
            $columns
        ));

        $sql = "SELECT {$colSql} FROM {$table}";

        if (!empty($spec['join'])) {
            $j = $spec['join'];
            $sql .= " LEFT JOIN `{$j['table']}` ON `{$j['table']}`.`{$j['on'][1]}` = {$table}.`{$j['on'][0]}`";
        }

        $sql .= $this->compileWheres($spec['wheres'] ?? [], $table, $bindings);
        $sql = $this->appendRawWhere($sql, $spec);   // whereCustom — ДО ORDER BY/LIMIT

        if (!empty($spec['orders'])) {
            $parts = array_map(
                fn(array $o): string => (isset($o['table'])
                    ? '`' . $this->assertColumn($o['table']) . '`.'
                    : '')
                    . '`' . $this->assertColumn($o['column']) . '` '
                    . ($o['type'] ?? 'ASC'),
                $spec['orders']
            );
            $sql .= ' ORDER BY ' . implode(', ', $parts);
        }

        if (!empty($spec['limit'])) {
            $sql .= ' LIMIT ' . (int)$spec['limit'];
            if (!empty($spec['offset'])) {
                $sql .= ' OFFSET ' . (int)$spec['offset'];
            }
        }

        return $sql;
    }

    /**
     * @param array<string, mixed> $spec
     * @param array<int, mixed> $bindings
     */
    private function compileInsert(array $spec, string $table, array &$bindings): string
    {
        $columns = array_map('strval', array_keys($spec['values']));
        $names = implode(', ', array_map(fn(string $c): string => '`' . $this->assertColumn($c) . '`', $columns));
        $ignore = !empty($spec['ignore']) ? 'IGNORE ' : '';

        if (!empty($spec['rows'])) {
            $tuples = [];
            foreach ($spec['rows'] as $row) {

                if (!is_array($row)) {
                    throw new \InvalidArgumentException('setRows: each row must be an array');
                }

                $vals = [];
                foreach ($columns as $col) {

                    if (!array_key_exists($col, $row)) {
                        throw new \InvalidArgumentException("setRows: row missing column {$col}");
                    }

                    $vals[] = $row[$col];
                }
                $tuples[] = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                array_push($bindings, ...$vals);
            }
            return "INSERT {$ignore}INTO {$table} ({$names}) VALUES " . implode(', ', $tuples);
        }

        $marks   = implode(', ', array_fill(0, count($columns), '?'));
        $bindings = array_values($spec['values']);

        return "INSERT {$ignore}INTO {$table} ({$names}) VALUES ({$marks})";
    }

    /**
     * @param array<string, mixed> $spec
     * @param array<int, mixed> $bindings
     */
    private function compileUpdate(array $spec, string $table, array &$bindings): string
    {

        if (!empty($spec['rows'])) {
            $pk = $spec['colForUpdate'] ?? 'id';
            Identifier::assertValid($pk, 'column');

            $rowKeys = [];
            foreach ($spec['rows'] as $row) {
                $rowKeys = array_merge($rowKeys, array_keys($row));
            }
            $fields = array_values(array_intersect(array_keys($spec['values']), $rowKeys));
            if ($fields === []) {
                throw new \InvalidArgumentException('setRows: no fields to update (set_* ∩ rows пусто)');
            }

            $setParts = [];
            foreach ($fields as $field) {
                $cases = [];
                foreach ($spec['rows'] as $row) {
                    if (!array_key_exists($pk, $row)) {
                        throw new \InvalidArgumentException("setRows: row missing key column {$pk}");
                    }
                    if (!array_key_exists($field, $row)) {
                        throw new \InvalidArgumentException("setRows: row missing column {$field}");
                    }
                    $cases[] = "WHEN `{$pk}` = ? THEN ?";
                    array_push($bindings, $row[$pk], $row[$field]);
                }
                // ELSE сохраняет исходное значение у строк, не попавших в $rows
                $setParts[] = "`{$field}` = CASE " . implode(' ', $cases) . " ELSE `{$field}` END";
            }

            $inMarks = implode(', ', array_fill(0, count($spec['rows']), '?'));
            foreach ($spec['rows'] as $row) {
                $bindings[] = $row[$pk];
            }

            $sql = "UPDATE {$table} SET " . implode(', ', $setParts)
                . " WHERE `{$pk}` IN ({$inMarks})";

            $extra = $this->compileWhereConditions($spec['wheres'] ?? [], $table, $bindings);
            if ($extra !== '') {
                $sql .= ' AND ' . $extra;
            }
            return $this->appendRawWhere($sql, $spec);
        }

        $sets = [];
        foreach ($spec['values'] as $col => $value) {
            $sets[] = '`' . $this->assertColumn($col) . '` = ?';
            $bindings[] = $value;
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $sets)
            . $this->compileWheres($spec['wheres'] ?? [], $table, $bindings);

        return $this->appendRawWhere($sql, $spec);
    }

    /**
     * @param array<string, mixed> $spec
     * @param array<int, mixed> $bindings
     */
    private function compileDelete(array $spec, string $table, array &$bindings): string
    {
        $sql = "DELETE FROM {$table}"
            . $this->compileWheres($spec['wheres'] ?? [], $table, $bindings);

        return $this->appendRawWhere($sql, $spec);
    }

    private function compileDescribe(string $table): string
    {
        return "SHOW COLUMNS FROM {$table}";
    }

    /**
     * @param array<string, mixed> $spec
     */
    private function appendRawWhere(string $sql, array $spec): string
    {
        $raw = $spec['rawWhere'] ?? '';
        if ($raw === '') {
            return $sql;
        }

        $whereOpen = str_contains($sql, ' WHERE ');
        return $sql . ($whereOpen ? ' AND ' : ' WHERE ') . $raw;
    }

    /**
     * @param array<int, mixed> $wheres
     * @param array<int, mixed> $bindings
     */
    private function compileWheres(array $wheres, string $table, array &$bindings): string
    {
        $conditions = $this->compileWhereConditions($wheres, $table, $bindings);
        return $conditions === '' ? '' : ' WHERE ' .  $conditions;
    }

    /**
     * @param array<int, mixed> $wheres
     * @param array<int, mixed> $bindings
     */
    private function compileWhereConditions(array $wheres, string $table, array &$bindings): string
    {
        if ($wheres === []) {
            return '';
        }

        $mainTable = trim($table, '`');
        $sql = '';
        $first = true;

        foreach ($wheres as $where) {
            if (!$where instanceof WhereClause) {
                throw new \InvalidArgumentException(
                    'wheres must contain WhereClause instances, got ' . get_debug_type($where)
                );
            }

            $tableName = $where->table ?? $mainTable;
            $column = "`{$tableName}`.`{$where->column}`";

            if ($where->value === []) {
                $condition = '0';
            } elseif ($where->op === 'FIND_IN_SET') {
                $values = is_array($where->value) ? $where->value : [$where->value];
                $parts = [];
                foreach ($values as $v) {
                    $parts[] = "FIND_IN_SET(?, {$column}) > 0";
                    $bindings[] = $v;
                }
                $condition = count($parts) > 1
                    ? '(' . implode(' OR ', $parts) . ')'    // список значений → OR внутри скобок
                    : $parts[0];
            } elseif (is_array($where->value)) {
                $marks = implode(', ', array_fill(0, count($where->value), '?'));
                $condition = "{$column} IN ({$marks})";
                array_push($bindings, ...array_values($where->value));
            } elseif ($where->value === null) {
                $condition = "{$column} IS NULL";
            } else {
                $condition = "{$column} {$where->op} ?";
                $bindings[] = $where->value;
            }

            if ($first) {
                $sql .= $condition;
                $first = false;
            } else {
                $sql .= ($where->prefix === 'OR' ? ' OR ' : ' AND ') . $condition;
            }
        }

        return $sql;
    }

    private function renderColumn(string $c): string
    {
        if ($c === '*') {
            return '*';
        }

        if (stripos($c, ' AS ') !== false || str_contains($c, '(')) {
            return $c;
        }

        if (str_contains($c, '.')) {
            [$tbl, $col] = explode('.', $c, 2);
            return "`{$this->assertColumn($tbl)}`.`{$this->assertColumn($col)}`";
        }

        return '`' . $this->assertColumn($c) . '`';
    }

    private function assertColumn(string $name): string
    {
        Identifier::assertValid($name, 'column');
        return $name;
    }
}
