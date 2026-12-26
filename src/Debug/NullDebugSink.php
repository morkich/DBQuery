<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Debug;

final class NullDebugSink implements DebugSink
{
    /** @param array<string, mixed> $context */
    public function log(string $event, array $context): void {}
}
