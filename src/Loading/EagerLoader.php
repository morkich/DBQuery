<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Loading;

use Mrkch\DBQuery\Query\{SelectQuery, WhereClause};

final class EagerLoader
{

    public function __construct(private readonly SelectQuery $related)
    {
        // $related — УЖЕ готовый запрос-читатель (from('categories')->columns(...)),
        // сконфигурированный снаружи. Loader не знает, откуда данные — только читает.
    }

    /**
     * @param array<int, array<string, mixed>> $rows строки-получатели (модифицируются на месте)
     * @param string $foreignKey колонка в $rows
     * @param string $localKey колонка в $related
     */
    public function load(
        array &$rows,
        string $foreignKey,      // колонка в $rows:
        string $localKey = 'id', // колонка в $related:
    ): void {
        if ($rows === []) {
            return;
        }

        $keys = [];
        foreach ($rows as $row) {
            $key = $row[$foreignKey] ?? null;
            if ($key !== null && $key !== '' && $key !== false) {
                $keys[(string)$key] = true;   // де
            }
        }
        if ($keys === []) {
            return;
        }

        $indexed = $this->related
            ->where(WhereClause::in($localKey, array_keys($keys)))
            ->getIndexedRows($localKey);

        foreach ($rows as &$row) {
            $fk = $row[$foreignKey] ?? null;
            if ($fk === null || !isset($indexed[(string)$fk])) {
                continue;
            }
            $row = [...$row, ...$indexed[(string)$fk]];
        }
        unset($row);
    }
}
