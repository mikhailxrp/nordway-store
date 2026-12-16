<?php

/*
Валидатор категории каталога. Не обращается к БД и ничего не выводит.
Флаг $isSlugTaken передаётся из контроллера после проверки в модели.
*/

function validateCategoryData(array $data, bool $isSlugTaken = false): array
{
    $errors = [];

    $name = trim((string)($data['name'] ?? ''));

    if ($name === '') {
        $errors['name'] = 'Введите название категории';
    } elseif (mb_strlen($name) > 120) {
        $errors['name'] = 'Название не длиннее 120 символов';
    }

    $slug = trim((string)($data['slug'] ?? ''));

    if ($slug !== '') {
        if (mb_strlen($slug) > 120) {
            $errors['slug'] = 'URL-адрес не длиннее 120 символов';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $errors['slug'] = 'Только строчные латинские буквы, цифры и дефис';
        } elseif ($isSlugTaken) {
            $errors['slug'] = 'Категория с таким URL-адресом уже существует';
        }
    }

    $description = trim((string)($data['description'] ?? ''));

    if (mb_strlen($description) > 1000) {
        $errors['description'] = 'Описание не длиннее 1000 символов';
    }

    $sortOrder = trim((string)($data['sort_order'] ?? '0'));

    if ($sortOrder !== '' && !preg_match('/^-?\d+$/', $sortOrder)) {
        $errors['sort_order'] = 'Порядок сортировки должен быть целым числом';
    }

    return $errors;
}
