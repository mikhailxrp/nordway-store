<?php

/*
Единая точка входа. Все запросы приходят сюда через .htaccess.
Корень сайта — папка public/, код приложения лежит уровнем выше.
Порядок подключений менять нельзя: config/app.php определяет ROOT.
*/

require dirname(__DIR__) . '/app/core/error-logger.php';
app_register_error_handlers();

require dirname(__DIR__) . '/config/app.php';

// Локальные настройки и секреты (в git не попадают) — до config/mail.php,
// чтобы перекрыть его значения по умолчанию.
if (is_file(dirname(__DIR__) . '/config/local.php')) {
    require dirname(__DIR__) . '/config/local.php';
}

require dirname(__DIR__) . '/config/mail.php';
require dirname(__DIR__) . '/config/images.php';
require dirname(__DIR__) . '/config/files.php';
require dirname(__DIR__) . '/config/backups.php';
require dirname(__DIR__) . '/config/logs.php';
require dirname(__DIR__) . '/config/database.php';

require ROOT . 'app/core/router.php';
require ROOT . 'app/core/db.php';
require ROOT . 'app/core/renderer.php';
require ROOT . 'app/core/helpers.php';
require ROOT . 'app/core/auth.php';

require ROOT . 'config/routes.php';
