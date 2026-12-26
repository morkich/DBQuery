<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Debug;

interface DebugSink
{
    /**
     * @param array<string, mixed> $context
     */
    public function log(string $event, array $context): void;
}
