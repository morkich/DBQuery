<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'Mrkch\\DBQuery\\';
    $baseDir = __DIR__ . '/src/';

    if (!str_starts_with($class, $prefix)) return;

    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    } else {
        throw new \RuntimeException("PSR-4 violation: класс {$class}, ожидаемый в {$file}");
    }
});
