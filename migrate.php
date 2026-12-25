<?php

/*
Накатывание миграций схемы БД.

Запуск — только в консоли: php migrate.php [--status] [--baseline].
Файл лежит вне public/, адреса на сайте у него нет.

Режимы:
  (без флагов) — применить все неприменённые миграции по порядку имён;
  --status     — показать, что будет применено, ничего не выполняя;
  --baseline   — пометить все файлы применёнными, не выполняя их. Нужен один
                 раз на базе, которая уже содержит схему (см. .docs/app/deployment.md).

Файлы миграций — database/migrations/, имя вида YYYY_MM_DD_HHMMSS_описание.sql
или .php. Порядок применения — сортировка по имени, поэтому дата в начале
обязательна. Файл .php возвращает функцию: return function (PDO $pdo): void {...};

Применённые файлы записываются в таблицу schema_migrations вместе с sha256
содержимого: правка уже применённого файла подсвечивается предупреждением.

Каждая миграция выполняется в своей транзакции. Операции, которые в транзакции
не работают (PRAGMA foreign_keys, VACUUM, перестроение таблицы в SQLite),
требуют строки «-- no-transaction» в начале файла — тогда транзакция не
открывается и миграция отвечает за согласованность сама.

В отличие от public/server-check.php этот скрипт не автономен: ему нужен config/app.php
(ROOT, ADMIN_INITIAL_*), config/database.php (DB_PATH) и app/core/migrations.php
(применение файлов — общее с восстановлением из резервной копии). Если приложение не
стартует из-за конфига, схему всё равно чинить нечем — сначала конфиг.
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('MG_BUSY_TIMEOUT_MS', 10000);

require __DIR__ . '/config/app.php';

if (is_file(ROOT . 'config/local.php')) {
    require ROOT . 'config/local.php';
}

require ROOT . 'config/database.php';
require ROOT . 'app/core/migrations.php';

define('MG_LOCK_PATH', ROOT . 'storage/temp/migrate.lock');

$migrateAction = resolveMigrateAction();

$migrateLock = acquireMigrateLock();

if ($migrateLock === null) {
    failMigrate('Миграции уже выполняются другим процессом. Подождите и запустите скрипт снова.');
}

runMigrations($migrateAction);

exit(0);

// ─── Выполнение ──────────────────────────────────────────────────────────

// Режим работы из флагов: apply (по умолчанию), status, baseline.
function resolveMigrateAction(): string
{
    $argv = $_SERVER['argv'] ?? [];

    if (in_array('--status', $argv, true)) {
        return 'status';
    }

    return in_array('--baseline', $argv, true) ? 'baseline' : 'apply';
}

/*
Замок от параллельного запуска: два процесса не должны накатывать
одну и ту же миграцию одновременно. Дескриптор живёт до конца процесса.
*/
function acquireMigrateLock()
{
    $lockDir = dirname(MG_LOCK_PATH);

    if (!is_dir($lockDir) && !@mkdir($lockDir, 0775, true) && !is_dir($lockDir)) {
        failMigrate('Нет папки для файла-замка: ' . $lockDir);
    }

    $handle = @fopen(MG_LOCK_PATH, 'c');

    if ($handle === false) {
        failMigrate('Не удалось открыть файл-замок: ' . MG_LOCK_PATH);
    }

    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);

        return null;
    }

    return $handle;
}

function runMigrations(string $action): void
{
    printMigrateLine('=== Миграции ===');
    printMigrateLine('База:   ' . DB_PATH);
    printMigrateLine('Режим:  ' . $action);
    printMigrateLine('');

    $pdo = connectMigrateDatabase();

    ensureMigrationsRegistry($pdo);

    $appliedChecksums = loadAppliedMigrations($pdo);
    $files            = collectMigrationFiles();

    if ($files === []) {
        printMigrateLine('В database/migrations/ нет файлов миграций.');

        return;
    }

    $applied = 0;
    $pending = 0;

    foreach ($files as $path) {
        $filename = basename($path);
        $checksum = hash_file('sha256', $path);

        if (isset($appliedChecksums[$filename])) {
            reportAppliedMigration($filename, $checksum, $appliedChecksums[$filename]);
            continue;
        }

        if ($action === 'status') {
            printMigrateLine('[НОВАЯ] ' . $filename);
            $pending++;
            continue;
        }

        if ($action === 'baseline') {
            recordMigration($pdo, $filename, $checksum);
            printMigrateLine('[ОТМЕЧЕНА] ' . $filename . ' — записана без выполнения');
            $applied++;
            continue;
        }

        try {
            applyMigration($pdo, $path, $checksum);
        } catch (Throwable $e) {
            printMigrateLine('[ОШИБКА] ' . $filename . ' — ' . $e->getMessage());
            printMigrateLine('');
            printMigrateLine('Остановлено. Следующие миграции не применялись.');
            failMigrate('Исправьте миграцию и запустите скрипт заново.');
        }

        printMigrateLine('[OK] ' . $filename);
        $applied++;
    }

    printMigrateLine('');
    printMigrateSummary($action, $applied, $pending);
}

function connectMigrateDatabase(): PDO
{
    $databaseDir = dirname(DB_PATH);

    if (!is_dir($databaseDir)) {
        failMigrate('Нет папки базы: ' . $databaseDir);
    }

    if (!is_writable($databaseDir)) {
        failMigrate('Папка базы недоступна на запись: ' . $databaseDir);
    }

    if (!is_file(DB_PATH)) {
        printMigrateLine('Файла базы нет — будет создан пустой: ' . DB_PATH);
        printMigrateLine('');
    }

    try {
        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (Throwable $e) {
        failMigrate('Не удалось подключиться к базе: ' . $e->getMessage());
    }

    // Те же правила, что в app/core/db.php: миграция не должна выполняться
    // с другой целостностью, чем работает приложение.
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    // Сайт может работать во время выкладки: ждём снятия блокировки,
    // а не падаем с «database is locked» посреди цепочки.
    $pdo->exec('PRAGMA busy_timeout = ' . MG_BUSY_TIMEOUT_MS);

    return $pdo;
}

/*
Уже применённый файл: сверяем контрольную сумму. Расхождение означает, что
миграцию отредактировали после применения — на другом сервере она накатится
в новой редакции, здесь останется старая. Это предупреждение, а не ошибка:
остановить выкладку из-за правки в комментарии было бы хуже.
*/
function reportAppliedMigration(string $filename, string $checksum, string $appliedChecksum): void
{
    if ($appliedChecksum !== '' && !hash_equals($appliedChecksum, $checksum)) {
        printMigrateLine('[ИЗМЕНЕНА] ' . $filename . ' — файл правили после применения');
        countMigrateWarning(true);

        return;
    }

    printMigrateLine('[уже есть] ' . $filename);
}

// Счётчик предупреждений: вызов с true увеличивает, без аргумента — читает.
function countMigrateWarning(bool $increment = false): int
{
    static $warnings = 0;

    if ($increment) {
        $warnings++;
    }

    return $warnings;
}

function printMigrateSummary(string $action, int $applied, int $pending): void
{
    if ($action === 'status') {
        printMigrateLine(
            $pending > 0
                ? 'Готово к применению: ' . $pending . '. Запустите скрипт без --status.'
                : 'Непримененных миграций нет.'
        );
    } elseif ($action === 'baseline') {
        printMigrateLine(
            $applied > 0
                ? 'Отмечено без выполнения: ' . $applied . '. Схема базы должна уже соответствовать этим файлам.'
                : 'Отмечать нечего — все файлы уже записаны.'
        );
    } else {
        printMigrateLine(
            $applied > 0
                ? 'Готово. Применено: ' . $applied . '.'
                : 'Применять нечего — база актуальна.'
        );
    }

    $warnings = countMigrateWarning();

    if ($warnings > 0) {
        printMigrateLine('');
        printMigrateLine('Предупреждений: ' . $warnings . '. Разберитесь до следующей выкладки.');
    }
}

// ─── Вывод ───────────────────────────────────────────────────────────────

function printMigrateLine(string $line): void
{
    echo $line . "\n";
}

// Останавливает скрипт с кодом 1 — по нему сценарий выкладки видит провал.
function failMigrate(string $message): void
{
    printMigrateLine($message);
    exit(1);
}
