<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

final class Identifier
{
    public const  PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';


    private function __construct() {}

    public static function assertValid(string $name, string $what): void
    {
        if (!preg_match(self::PATTERN, $name)) {
            throw new \InvalidArgumentException("Invalid {$what} name: {$name}");
        }
    }
}
