<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Connection\Connection;
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};

final class DescribeQuery implements Readable
{
    use HasReadExecution;
    use HasDebugSwitch;

    public function __construct(
        private readonly QueryCompiler $compiler,
        private readonly Connection $connection,
        string $table,
        private readonly DebugSink $debug = new NullDebugSink(),
    ) {
        $this->spec = ['type' => 'SHOW COLUMNS', 'table' => $table];
    }
}
