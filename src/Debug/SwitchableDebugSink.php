<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Debug;

final class SwitchableDebugSink implements DebugSink
{
    private bool $enabled = false;

    public function __construct(private readonly ?DebugSink $target = null) {}

    public function enable(bool $enabled = true): void
    {
        $this->enabled = $enabled;
    }

    /** @param array<string, mixed> $context */
    public function log(string $event, array $context): void
    {
        if ($this->enabled) {
            $this->target?->log($event, $context);
        }
    }
}
