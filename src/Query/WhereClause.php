<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

final class WhereClause
{
    private function __construct(
        public readonly string $column,
        public readonly string $op,
        public readonly mixed $value,
        public readonly string $prefix = 'AND',
        public readonly mixed $table = null,

    ) {

        Identifier::assertValid($column, 'column');
        $allowed = ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE', 'IN', 'FIND_IN_SET'];
        $normalized = strtoupper(trim($op));
        if (!in_array($normalized, $allowed, true)) {
            throw new \InvalidArgumentException("Operator not allowed: {$op}");
        }

        $ok = $value === null
            || is_scalar($value)
            || (is_array($value) && array_is_list($value) && array_reduce(
                $value,
                fn(bool $c, mixed $v): bool => $c && is_scalar($v),
                true
            ));
        if (!$ok) {
            throw new \InvalidArgumentException('WhereClause value must be scalar, null or list of scalars');
        }

        if ($normalized === 'IN' && !is_array($value)) {
            throw new \InvalidArgumentException('IN requires a list of values');
        }
    }

    public function or(): self
    {
        return new self($this->column, $this->op, $this->value, 'OR', $this->table);
    }

    public function withTable(string $table): self
    {
        Identifier::assertValid($table, 'table');
        return new self($this->column, $this->op, $this->value, $this->prefix, $table);
    }

    public static function inSet(string $column, mixed $value): self
    {
        return new self($column, 'FIND_IN_SET', $value);
    }

    public static function eq(string $column, mixed $value): self
    {
        return new self($column, '=', $value);
    }

    public static function neq(string $column, mixed $value): self
    {
        return new self($column, '!=', $value);
    }

    public static function op(string $column, string $op, mixed $value): self
    {
        return new self($column, $op, $value);
    }

    /**
     * @param array<int, mixed> $values
     */
    public static function in(string $column, array $values): self
    {
        return new self($column, 'IN', $values);
    }

    public static function like(string $column, string $pattern): self
    {
        return new self($column, 'LIKE', $pattern);
    }

    public static function isNull(string $column): self
    {
        return new self($column, '=', null);
    }
}
