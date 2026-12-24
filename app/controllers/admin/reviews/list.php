<?php

/*
Отзывы покупателей с фильтром ?status=. По умолчанию — ждущие проверки.
*/

require_once ROOT . 'app/services/reviews.php';

$activeFilter = normalizeReviewFilter($_GET['status'] ?? '');
$counts       = countReviewsByStatus();
$filters      = [];

foreach (REVIEW_STATUSES as $statusKey => $statusInfo) {
    $filters[$statusKey] = [
        'label' => $statusInfo['filter'],
        'count' => $counts[$statusKey] ?? 0,
    ];
}
$filters['all'] = ['label' => 'Все', 'count' => array_sum($counts)];

renderTemplate('admin/pages/reviews/list.tpl', [
    'reviews'      => getReviewsForModeration($activeFilter === 'all' ? null : $activeFilter),
    'statuses'     => REVIEW_STATUSES,
    'filters'      => $filters,
    'activeFilter' => $activeFilter,
    'success'      => getFlash('success'),
    'error'        => getFlash('error'),
]);
