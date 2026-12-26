<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

interface Insertable
{
    public function execute(): string;
}
