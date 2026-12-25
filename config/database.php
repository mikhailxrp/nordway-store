<?php

/*
Путь к файлу базы. Больше здесь ничего нет.

База лежит в storage/, отдельно от миграций: storage/ — данные установки,
database/ — код из git, выкладка заменяет его целиком.

Структуру создают миграции из database/migrations/ — их накатывает migrate.php
(`php migrate.php` в консоли). Приложение
схему не трогает: getDB() только подключается и проверяет, что все миграции
применены.

Как менять схему — .docs/app/database-schema.md.
*/

define('DB_PATH', ROOT . 'storage/database/database.sqlite');
define('MIGRATIONS_DIR', ROOT . 'database/migrations/');
