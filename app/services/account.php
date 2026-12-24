<?php

/*
Данные личного кабинета покупателя, общие для всех его страниц:
карточка покупателя (инициалы, «с NORDWAY с …», число заказов и сумма)
и готовность профиля к быстрому заказу.
*/

require_once ROOT . 'app/models/orders.php';
require_once ROOT . 'app/models/saved-trips.php';
require_once ROOT . 'app/services/favorites.php';

const ACCOUNT_MONTHS_GENITIVE = [
    1  => 'января',
    2  => 'февраля',
    3  => 'марта',
    4  => 'апреля',
    5  => 'мая',
    6  => 'июня',
    7  => 'июля',
    8  => 'августа',
    9  => 'сентября',
    10 => 'октября',
    11 => 'ноября',
    12 => 'декабря',
];

/*
Сводка для карточки покупателя. $section — активный раздел меню
(orders, trips, profile, security).
*/
function buildAccountSummary(array $user, string $section): array
{
    $userId = (int)$user['id'];
    $name   = trim((string)($user['name'] ?? ''));
    $stats  = getUserOrderStats($userId);

    return [
        'section'         => $section,
        'name'            => $name !== '' ? $name : 'Покупатель',
        'email'           => (string)$user['email'],
        'initials'        => buildAccountInitials($name, (string)$user['email']),
        'member_since'    => formatAccountMemberSince((string)($user['created_at'] ?? '')),
        'orders_count'    => $stats['orders_count'],
        'trips_count'     => countSavedTripsByUser($userId),
        'favorites_count' => getFavoritesCount(),
        'total_spent'     => $stats['total_spent'],
    ];
}

function buildAccountInitials(string $name, string $email): string
{
    $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    if ($words === []) {
        return mb_strtoupper(mb_substr($email, 0, 1));
    }

    $initials = mb_substr($words[0], 0, 1);
    if (isset($words[1])) {
        $initials .= mb_substr($words[1], 0, 1);
    }

    return mb_strtoupper($initials);
}

/*
«с декабря 2026» — дата регистрации в часовом поясе сайта.
*/
function formatAccountMemberSince(string $createdAt): string
{
    if ($createdAt === '') {
        return '';
    }

    $month = (int)formatUtcDateTime($createdAt, 'n');
    $year  = formatUtcDateTime($createdAt, 'Y');

    if (!isset(ACCOUNT_MONTHS_GENITIVE[$month])) {
        return '';
    }

    return 'с ' . ACCOUNT_MONTHS_GENITIVE[$month] . ' ' . $year;
}

/*
Пункты готовности к быстрому заказу: то, что подставится в форму
оформления. Email есть всегда, поэтому в список не входит.
*/
function buildAccountReadiness(array $user): array
{
    $steps = [
        ['key' => 'name', 'label' => 'Имя', 'done' => trim((string)($user['name'] ?? '')) !== ''],
        ['key' => 'phone', 'label' => 'Телефон', 'done' => trim((string)($user['phone'] ?? '')) !== ''],
        ['key' => 'delivery_address', 'label' => 'Адрес доставки', 'done' => trim((string)($user['delivery_address'] ?? '')) !== ''],
    ];

    $doneCount = count(array_filter($steps, static fn(array $step): bool => $step['done']));

    return [
        'steps'      => $steps,
        'done_count' => $doneCount,
        'total'      => count($steps),
        'is_ready'   => $doneCount === count($steps),
    ];
}
