<?php

/*
Реестр ссылок на загруженные файлы. Описание — .docs/modules/file-manager.md.

Каждая колонка сущности, которая хранит ID из таблицы files, записывается
сюда одной строкой. По реестру файловый менеджер узнаёт, где используется
файл, какие файлы свободны и какие ссылки ведут в никуда. Отдельной таблицы
связей нет: источник правды — сами сущности, рассинхронизироваться нечему.

table  — таблица сущности
column — колонка с ID файла (files.id)
label  — что за место, как его показать в менеджере
title  — колонка с названием сущности
edit   — ссылка на редактирование от HOST, {id} — ID сущности

Имена таблиц и колонок подставляются в SQL, поэтому берутся только отсюда
и перед запросом сверяются со схемой (PRAGMA table_info) в app/models/files.php.
*/

define('FILE_REFERENCES', [
    [
        'table'  => 'posts',
        'column' => 'cover_file_id',
        'label'  => 'Обложка статьи журнала',
        'title'  => 'title',
        'edit'   => 'admin/blog/{id}/edit',
    ],
    [
        'table'  => 'pages',
        'column' => 'cover_file_id',
        'label'  => 'Обложка страницы',
        'title'  => 'title',
        'edit'   => 'admin/pages/{id}/edit',
    ],
    [
        'table'  => 'categories',
        'column' => 'image_file_id',
        'label'  => 'Обложка категории',
        'title'  => 'name',
        'edit'   => 'admin/categories/{id}/edit',
    ],
    [
        'table'  => 'product_images',
        'column' => 'file_id',
        'label'  => 'Фото товара',
        'title'  => 'product_id',
        'edit'   => '',
    ],
    [
        'table'  => 'kits',
        'column' => 'image_file_id',
        'label'  => 'Обложка комплекта',
        'title'  => 'title',
        'edit'   => 'admin/kits/{id}/edit',
    ],
]);
