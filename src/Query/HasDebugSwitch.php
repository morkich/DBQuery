<?php

declare(strict_types=1);

namespace Mrkch\DBQuery\Query;

use Mrkch\DBQuery\Debug\SwitchableDebugSink;

/**
 * переключает отладку запроса
 * ПОСРЕДСТВОМ цепочки. Метод общий для всех типов запросов (легаси был один класс).
 *
 * Библиотека не знает Helpers: метод лишь щёлкает переключателем у самого sink —
 * КУДА писать решает тот, кто этот sink создал (фасад подкладывает проектный приёмник).
 * Если sink не переключаемый (NullDebugSink в тестах) — no-op, но цепочка не ломается.
 *
 * Требует от класса: свойство $debug (промоушен конструктора или trait HasReadExecution).
 */
trait HasDebugSwitch
{
    public function debug(bool $isDebug): self
    {
        if ($this->debug instanceof SwitchableDebugSink) {
            $this->debug->enable($isDebug);
        }
        return $this;
    }
}
