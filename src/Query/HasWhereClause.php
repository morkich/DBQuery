<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

trait HasWhereClause
{
    /** @var array<string, mixed> */
    private array $spec;

    public function where(WhereClause $where): self
    {
        $this->spec['wheres'][] = $where;
        return $this;
    }

    public function whereCustom(string $whereCustom): self
    {
        if (trim($whereCustom) === '') {
            throw new \InvalidArgumentException('whereCustom must be a non-empty string');
        }

        $this->spec['rawWhere'] = $whereCustom;
        return $this;
    }

    /**
     * @param array<int, mixed> $arguments
     */
    protected function whereClause(string $name, array $arguments, ?string $table = null): ?self
    {
        if (!str_starts_with($name, 'where_')) {
            return null;
        }

        $column = substr($name, strlen('where_'));
        $op = $arguments[1] ?? '=';

        $clause = WhereClause::op($column, $op, $arguments[0] ?? null);
        if ($table !== null) {
            $clause = $clause->withTable($table);
        }

        return $this->where($clause);
    }
}
