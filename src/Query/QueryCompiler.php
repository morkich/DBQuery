<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

interface QueryCompiler
{
    /**
     * @param array<string, mixed> $spec
     */
    public function compile(array $spec): CompiledQuery;
}
