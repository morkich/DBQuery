<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

interface Writable
{
    public function execute(): int;
}
