<?php

declare(strict_types=1);

namespace Mrkch\DBQuery;

use PDO;
use Mrkch\DBQuery\Connection\{Connection, PdoConnection};
use Mrkch\DBQuery\Debug\{DebugSink, NullDebugSink};
use Mrkch\DBQuery\Query\{DeleteQuery, DescribeQuery, InsertQuery, MySqlCompiler, QueryCompiler, SelectQuery, UpdateQuery};

final class Root
{
    private static ?Connection $connection = null;
    private static ?QueryCompiler $compiler = null;
    private static ?DebugSink $sink = null;

    /** @param PDO|Connection $connection PDO → обернётся в PdoConnection; Connection — как есть */
    public static function init(PDO|Connection $connection, ?QueryCompiler $compiler = null, ?DebugSink $sink = null): void
    {
        self::$connection = $connection instanceof PDO ? PdoConnection::fromPdo($connection) : $connection;
        self::$compiler = $compiler;
        self::$sink = $sink;
    }

    public static function reset(): void
    {
        self::$connection = null;
        self::$compiler = null;
        self::$sink = null;
    }

    public static function isInited(): bool
    {
        return self::$connection !== null;
    }

    public static function select(string $table): SelectQuery
    {
        return new SelectQuery(self::compiler(), self::connection(), $table, self::sink());
    }

    public static function update(string $table): UpdateQuery
    {
        return new UpdateQuery(self::compiler(), self::connection(), $table, self::sink());
    }

    public static function insert(string $table): InsertQuery
    {
        return new InsertQuery(self::compiler(), self::connection(), $table, self::sink());
    }

    public static function delete(string $table): DeleteQuery
    {
        return new DeleteQuery(self::compiler(), self::connection(), $table, self::sink());
    }

    public static function getColumnsData(string $table): DescribeQuery
    {
        return new DescribeQuery(self::compiler(), self::connection(), $table, self::sink());
    }

    private static function compiler(): QueryCompiler
    {
        return self::$compiler ??= new MySqlCompiler();
    }

    private static function sink(): DebugSink
    {
        return self::$sink ??= new NullDebugSink();   // без своего логгера debug(true) — no-op
    }

    private static function connection(): Connection
    {
        return self::$connection ?? throw new \RuntimeException(
            'Mrkch\DBQuery\Root::init() не вызван — задайте подключение: '
                . 'Root::init(new PDO($dsn, $user, $pass)) либо Root::init($connection)'
        );
    }
}
