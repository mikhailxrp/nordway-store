<?php

/*
Хелперы шапки и подвала публичной витрины:
категории каталога со счётчиками опубликованных товаров (кэшируются на время запроса)
и ссылка профиля с подписью по текущей роли.
*/

function getStoreNavCategories(): array
{
    static $categories = null;

    if ($categories !== null) {
        return $categories;
    }

    require_once ROOT . 'app/models/categories.php';
    $categories = getCategoriesWithPublishedCount();

    return $categories;
}

function getStorePublishedProductsCount(): int
{
    $total = 0;

    foreach (getStoreNavCategories() as $category) {
        $total += (int)($category['published_count'] ?? 0);
    }

    return $total;
}

function hasStoreAvailableKits(): bool
{
    static $hasKits = null;

    if ($hasKits !== null) {
        return $hasKits;
    }

    require_once ROOT . 'app/models/kits.php';
    $hasKits = hasAvailableKits();

    return $hasKits;
}

function getProfileLink(): array
{
    if (isAdmin()) {
        return [
            'url'   => HOST . 'admin',
            'label' => 'Панель управления',
        ];
    }

    if (isLoggedIn()) {
        return [
            'url'   => HOST . 'account',
            'label' => 'Личный кабинет',
        ];
    }

    return [
        'url'   => HOST . 'login',
        'label' => 'Войти',
    ];
}
