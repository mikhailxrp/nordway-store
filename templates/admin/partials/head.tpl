<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= e($pageDescription ?? 'Управление сайтом ' . APP_NAME) ?>">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?= e($pageTitle ?? APP_NAME) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= asset('assets/favicon/favicon.svg') ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= asset('assets/favicon/favicon-32x32.png') ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?= asset('assets/favicon/apple-touch-icon.png') ?>">
<meta name="theme-color" content="#202820">
<?php include ROOT . 'templates/admin/components/theme-init.tpl'; ?>
<link rel="preload" href="<?= HOST ?>assets/fonts/inter-cyrillic-variable.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= HOST ?>assets/fonts/manrope-cyrillic-variable.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/main.css') ?>">
