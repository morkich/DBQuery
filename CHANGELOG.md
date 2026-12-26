# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-26

### Added

- `Root` facade: `select()`, `insert()`, `update()`, `delete()`, `getColumnsData()`, `init()`, `reset()`, `isInited()`
- Dynamic fluent methods: `where_*`, `orWhere_*`, `whereInSet_*`, `col_*`, `jsonString_*`, `orderBy_*`, `set_*`, `joinLeft_*`
- `MySqlCompiler` (backticks, `IN`, `FIND_IN_SET`, `JSON_UNQUOTE`, `SHOW COLUMNS`, bulk `INSERT`, `CASE WHEN` bulk update) behind the `QueryCompiler` interface
- `Connection` interface with `PdoConnection` and `LazyConnection` implementations
- `DebugSink` interface with `NullDebugSink` and `SwitchableDebugSink`, per-query `->debug(true)` switch
- Eager loading of related rows via `SelectQuery::appendToRows()`
- `WhereClause` value objects: `eq()`, `neq()`, `in()`, `like()`, `isNull()`, `op()`, `inSet()`, `->or()`, `->withTable()`
- Raw conditions via `whereCustom()`
- Standalone PSR-4 autoloader (`autoload.php`) for usage without Composer
- Composer package (`morkich/dbquery`), PHPStan level 8, GitHub Actions CI (lint + static analysis on PHP 8.1–8.4)

### Fixed

- `PdoConnection::lastInsertId()` now throws a `RuntimeException` instead of returning `false` (violated the `string` contract of `Connection::lastInsertId()`)
- Numeric column names in `set()` no longer break multi-row `INSERT` compilation (`array_keys()` may return `int` keys)

### Notes

- Requires PHP 8.1+ and `ext-pdo`; generates MySQL dialect SQL
