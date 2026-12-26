<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

trait HasSetClause
{
    /** @var array<string, mixed> */
    private array $spec;

    /**
     * @param array<string, mixed> $values
     */
    public function set(array $values): self
    {
        $this->spec['values'] = array_merge($this->spec['values'] ?? [], $values);
        return $this;
    }

    /**
     * @param array<int, mixed> $arguments
     */
    protected function setClause(string $name, array $arguments): ?self
    {
        if (!str_starts_with($name, 'set_')) {
            return null;
        }
        $column = substr($name, strlen('set_'));
        Identifier::assertValid($column, 'column');
        return $this->set([$column => $arguments[0] ?? null]);
    }
}
