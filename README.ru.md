# DBQuery

[![CI](https://github.com/morkich/DBQuery/actions/workflows/ci.yml/badge.svg)](https://github.com/morkich/DBQuery/actions/workflows/ci.yml)
[![PHPStan level 8](https://img.shields.io/badge/PHPStan-level%208-brightgreen.svg)](phpstan.neon)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-blue.svg)](composer.json)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

**Читайте на другом языке: [English](README.md)**

Лёгкий fluent query builder для MySQL поверх PDO без рантайм-зависимостей.

```php
$user = Root::select('users')
    ->col_id()
    ->col_email()
    ->where_status('active')
    ->orderBy_createdAt('DESC')
    ->limit(1)
    ->getOne();
```

## Возможности

- **Fluent- API с магическими методами** — `where_*`, `col_*`, `set_*`, `orderBy_*`, `joinLeft_*`, `jsonString_*`, `whereInSet_*`, `orWhere_*`
- **Все значения через биндинги** — значения не попадают в текст SQL; идентификаторы проверяются по `Identifier::PATTERN`
- **Сменный компилятор** — интерфейс `QueryCompiler`, в комплекте `MySqlCompiler`
- **Сменное подключение** — интерфейс `Connection`, реализации `PdoConnection` и `LazyConnection` (подключение при первом запросе)
- **Debug-sink** — структурный лог каждого запроса через `DebugSink`, переключение на лету `->debug(true)`
- **Eager loading** — подгрузка связанных строк одним лишним запросом: `appendToRows()`
- **Массовые операции** — многострочный `INSERT`, `CASE WHEN`-обновление пачкой
- **Работает с Composer и без него** — в комплекте PSR-4 автозагрузчик

## Требования

- PHP **8.1+** (`readonly`, `array_is_list`, new в инициализаторах)
- `ext-pdo` + драйвер MySQL (`pdo_mysql`)
- MySQL 5.7+ / 8.0+ (компилятор генерирует диалект MySQL: обратные кавычки, `FIND_IN_SET`, `JSON_UNQUOTE`, `SHOW COLUMNS`)

## Установка

```bash
composer require morkich/dbquery
```

Без Composer:

```php
require '/path/to/DBQuery/autoload.php';
```

## Быстрый старт

```php
use Mrkch\DBQuery\Root;
use Mrkch\DBQuery\Connection\PdoConnection;

// Вариант 1: готовый PDO (настройки ERRMODE/FETCH_MODE — ваши)
Root::init(new PDO('mysql:host=127.0.0.1;dbname=app;charset=utf8mb4', 'user', 'pass', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]));

// Вариант 2: PdoConnection задаст разумные настройки сам
Root::init(new PdoConnection('mysql:host=127.0.0.1;dbname=app;charset=utf8mb4', 'user', 'pass'));

// Вариант 3: ленивое подключение (PDO создастся при первом запросе)
Root::init(new LazyConnection(fn() => new PdoConnection($dsn, $user, $pass)));
```

`Root::init()` принимает `PDO|Connection`, опционально — свой `QueryCompiler` и `DebugSink`.
`Root::reset()` сбрасывает состояние (удобно в тестах), `Root::isInited()` — проверка.

## SELECT

```php
$rows = Root::select('users')
    ->col_id()                        // users.id
    ->col_email()                     // users.email
    ->col_createdAt('created')        // users.createdAt AS created
    ->where_status('active')          // users.status = ?
    ->where_role('admin', '!=')       // users.role != ?
    ->orderBy_createdAt('DESC')
    ->limit(20, 40)                   // LIMIT 20 OFFSET 40
    ->getAll();                       // array<int, array<string, mixed>>

$one  = Root::select('users')->where_id(5)->getOne();          // ?array (null, если пусто)
$byId = Root::select('users')->getIndexedRows('id');           // array ключ → строка

// Или явный список колонок:
Root::select('users')->columns('id', 'email')->getAll();
Root::select('users')->colAll()->getAll();                     // SELECT *
```

### Варианты WHERE

```php
// 1. Магические методы: where_{колонка}(значение, оператор = '=')
->where_price(100, '>=')
->orWhere_status('new')               // OR-приставка
->whereInSet_tags('news')             // FIND_IN_SET(?, tags) > 0
->whereInSet_tags(['a', 'b'])         // несколько значений → OR внутри скобок

// 2. Объекты WhereClause
use Mrkch\DBQuery\Query\WhereClause;

->where(WhereClause::in('id', [1, 2, 3]))
->where(WhereClause::like('email', '%@example.com'))
->where(WhereClause::isNull('deletedAt'))
->where(WhereClause::eq('status', 'active')->or())
->where(WhereClause::eq('status', 'active')->withTable('orders'))   // `orders`.`status` = ?

// 3. Сырой SQL (проверяйте сами!)
->whereCustom('createdAt > NOW() - INTERVAL 7 DAY')
```

- Пустой массив в `IN` компилируется в условие `0` (ничего не совпадает) — защита от `IN ()`.
- Операторы: `=`, `!=`, `<>`, `<`, `>`, `<=`, `>=`, `LIKE`, `NOT LIKE`, `IN`, `FIND_IN_SET`. Иное — `InvalidArgumentException`.
- Операторы не группируются в скобки автоматически: учитывайте приоритет SQL `AND` выше `OR`.
  При смешивании оборачивайте логику через `whereCustom()` или разделяйте на несколько запросов.

## INSERT

```php
$newId = Root::insert('users')
    ->set_email('john@example.com')   // set_{колонка}(значение)
    ->set_name('John')
    ->execute();                      // string: lastInsertId

// Через массив:
Root::insert('users')->set(['email' => 'a@b.c', 'name' => 'A'])->execute();

// INSERT IGNORE:
Root::insert('users')->set([...])->flagIgnore(true)->execute();

// Массовая вставка: список колонок задаёт set(), каждая строка должна их содержать
Root::insert('logs')
    ->set(['level' => null, 'message' => null])
    ->setRows([
        ['level' => 'info',  'message' => 'ok'],
        ['level' => 'error', 'message' => 'fail'],
    ])
    ->execute();
```

## UPDATE

```php
$affected = Root::update('users')
    ->set_name('John')                // set_{колонка}(значение)
    ->set_status('blocked')
    ->where_id(5)
    ->execute();                      // int: affected rows

// Массовое обновление через CASE WHEN:
// обновляется пересечение колонок из set() и ключей строк
Root::update('products')
    ->set(['price' => null, 'sort' => null])
    ->setRows([
        ['id' => 1, 'price' => 100, 'sort' => 1],
        ['id' => 2, 'price' => 200, 'sort' => 2],
    ], 'id')                          // ключевая колонка (по умолчанию id)
    ->execute();
```

## DELETE

```php
$affected = Root::delete('sessions')
    ->where_expiresAt($ts, '<')
    ->execute();
```

> ⚠️ `DELETE`/`UPDATE` без `where*` компилируются как запросы на **всю таблицу** — фильтруйте осознанно.

## Структура таблицы

```php
$columns = Root::getColumnsData('users')->getAll();   // SHOW COLUMNS FROM `users`
```

## JOIN (LEFT)

```php
$rows = Root::select('orders')
    ->where_status('new')             // фильтр ОСНОВНОЙ таблицы — до join
    ->col_id()
    ->joinLeft_customers('customerId', 'id')   // customers.id = orders.customer_id
    ->col_name('customerName')        // контекст перешёл на customers
    ->getAll();
```

> ⚠️ Поддерживается **один** `LEFT JOIN` на запрос, и после `joinLeft_*` контекстная таблица
> меняется: следующие `col_*` / `where_*` / `orderBy_*` относятся к присоединённой таблице.
> Для фильтра основной таблицы после join используйте
> `->where(WhereClause::eq('status', 'new')->withTable('orders'))`.

## Eager loading

```php
$orders = Root::select('orders')
    ->col_id()
    ->col_customerId()
    ->getAll();

// один дополнительный запрос: SELECT * FROM customers WHERE id IN (...)
Root::select('customers')
    ->col_id()
    ->col_name()
    ->appendToRows($orders, 'id', 'customerId');
// ↑ (rows, ключевая колонка связанной таблицы, FK-колонка в rows)
// в каждый элемент $orders добавлены id и name; совпадающие ключи перезаписываются
```

## Отладка

```php
use Mrkch\DBQuery\Debug\{DebugSink, SwitchableDebugSink};

$sink = new SwitchableDebugSink(new class implements DebugSink {
    public function log(string $event, array $context): void
    {
        error_log('[DB] ' . $event . ' ' . json_encode($context, JSON_UNESCAPED_UNICODE));
    }
});

Root::init(new PDO($dsn, $user, $pass), null, $sink);

$rows = Root::select('users')->debug(true)->where_id(1)->getAll();
```

События: `select`, `select.result` (count), `insert`, `update`, `delete`.

> `->debug(true)` переключает только `SwitchableDebugSink`. С обычным `DebugSink` или
> дефолтным `NullDebugSink` вызов — no-op, цепочка не ломается.

## Свой компилятор / подключение

```php
use Mrkch\DBQuery\Query\{QueryCompiler, CompiledQuery};

final class PgCompiler implements QueryCompiler
{
    public function compile(array $spec): CompiledQuery
    {
        // ваша генерация SQL из $spec
    }
}

Root::init($pdo, new PgCompiler());
```

```php
use Mrkch\DBQuery\Connection\Connection;

final class MyConnection implements Connection
{
    public function rows(string $sql, array $bindings): array { /* ... */ }
    public function statement(string $sql, array $bindings): int { /* ... */ }
    public function lastInsertId(): string { /* ... */ }
}

Root::init(new MyConnection());
```

> Замечание: часть спецификаций (`JSON_UNQUOTE`, `SHOW COLUMNS`, `FIND_IN_SET`) — MySQL-специфика
> и формируется самими классами запросов. Свой компилятор заменяет генерацию SQL, но для
> поддержки других СУБД может потребоваться правка и классов запросов.

## Безопасность

- **Всегда биндинги** (`?`-плейсхолдеры) — значения не подставляются в текст SQL.
- **Идентификаторы проверяются**: имена таблиц и колонок должны соответствовать `/^[A-Za-z_][A-Za-z0-9_]*$/`,
  иначе бросается `InvalidArgumentException`.
- `whereCustom()` вставляет сырой SQL — ответственность на вас.

## Обзор API

| Точка входа | Методы |
|---|---|
| `Root::select($table)` | `col_*`, `jsonString_*`, `where_*`, `orWhere_*`, `whereInSet_*`, `orderBy_*`, `joinLeft_*`, `columns()`, `colAll()`, `join()`, `orderBy()`, `orderByColumn()`, `limit()`, `where()`, `whereCustom()`, `getAll()`, `getOne()`, `getIndexedRows()`, `appendToRows()`, `debug()` |
| `Root::insert($table)` | `set_*`, `set()`, `setRows()`, `flagIgnore()`, `execute(): string` |
| `Root::update($table)` | `set_*`, `set()`, `setRows()`, `where_*`, `where()`, `whereCustom()`, `execute(): int` |
| `Root::delete($table)` | `where_*`, `where()`, `whereCustom()`, `execute(): int` |
| `Root::getColumnsData($table)` | `getAll()` |

## Статический анализ

```bash
composer install
composer phpstan    # PHPStan level 8
```

## Лицензия

[MIT](LICENSE) © morkich
