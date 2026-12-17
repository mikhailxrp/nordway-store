<?php

/*
Хелперы публичного каталога: разбор и нормализация GET-фильтров,
расчёт границ слайдеров, сборка URL, чипов активных фильтров,
пагинации и склонения счётчика.
*/

require_once ROOT . 'config/catalog.php';

/*
Строит параметры range-слайдера (min/max/step/value) по фактическим границам
категории. При отсутствии данных возвращает null.
*/
function buildCatalogSlider(?int $rawMin, ?int $rawMax, int $step, ?int $activeValue = null): ?array
{
    if ($rawMin === null || $rawMax === null || $rawMax <= 0) {
        return null;
    }

    $step = max(1, $step);
    $min  = (int)(floor($rawMin / $step) * $step);
    $max  = (int)(ceil($rawMax / $step) * $step);

    if ($min <= 0) {
        $min = $max >= $step ? $step : max(1, $rawMin);
    }

    if ($max < $min) {
        $max = $min;
    }

    $value = $max;
    if ($activeValue !== null && $activeValue > 0 && $activeValue < $max) {
        $value = max($min, min($max, $activeValue));
    }

    return [
        'min'   => $min,
        'max'   => $max,
        'step'  => $step,
        'value' => $value,
    ];
}

/*
Подбирает шаг и границы слайдеров цены и веса по данным текущей выборки.
*/
function buildCatalogSliders(array $bounds, array $filters = []): array
{
    $minPrice  = $bounds['min_price'] ?? null;
    $maxPrice  = $bounds['max_price'] ?? null;
    $priceStep = ($minPrice !== null && $maxPrice !== null && ($maxPrice - $minPrice) <= 5000) ? 500 : 1000;

    $minWeight  = $bounds['min_weight_g'] ?? null;
    $maxWeight  = $bounds['max_weight_g'] ?? null;
    $weightStep = ($maxWeight !== null && $maxWeight <= 1000) ? 50 : 100;

    $minVolume    = $bounds['min_volume_l'] ?? null;
    $maxVolume    = $bounds['max_volume_l'] ?? null;
    $volumeSlider = null;
    if ($minVolume !== null && $maxVolume !== null && $maxVolume > $minVolume) {
        $volumeStep   = $maxVolume <= 20 ? 1 : 5;
        $volumeSlider = buildCatalogSlider(
            $minVolume,
            $maxVolume,
            $volumeStep,
            isset($filters['volume_max']) ? (int)$filters['volume_max'] : null
        );
    }

    return [
        'price' => buildCatalogSlider(
            $minPrice,
            $maxPrice,
            $priceStep,
            isset($filters['price_max']) ? (int)$filters['price_max'] : null
        ),
        'weight' => buildCatalogSlider(
            $minWeight,
            $maxWeight,
            $weightStep,
            isset($filters['weight_max']) ? (int)$filters['weight_max'] : null
        ),
        'volume' => $volumeSlider,
    ];
}

/*
Нормализует поисковый запрос каталога: убирает крайние и лишние пробелы,
обрезает до 100 символов; запросы короче 2 символов игнорируются.
*/
function normalizeCatalogSearch(string $raw): string
{
    $trimmed   = trim($raw);
    $collapsed = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;

    if (mb_strlen($collapsed, 'UTF-8') > 100) {
        $collapsed = trim(mb_substr($collapsed, 0, 100, 'UTF-8'));
    }

    if (mb_strlen($collapsed, 'UTF-8') < 2) {
        return '';
    }

    return $collapsed;
}

/*
Разбирает и нормализует GET-параметры каталога по белым спискам.
Неизвестные значения отбрасываются молча, числа <= 0 считаются неактивными.
*/
function parseCatalogFilters(array $query, array $bounds): array
{
    $sliders = buildCatalogSliders($bounds);

    $searchQuery = '';
    if (isset($query['q']) && is_scalar($query['q'])) {
        $searchQuery = normalizeCatalogSearch((string)$query['q']);
    }

    $priceMax = null;
    if (isset($query['price_max']) && is_scalar($query['price_max'])) {
        $parsedPrice = (int)$query['price_max'];
        if ($parsedPrice > 0) {
            if ($sliders['price'] === null || $parsedPrice < $sliders['price']['max']) {
                $priceMax = $parsedPrice;
            }
        }
    }

    $weightMax = null;
    if (isset($query['weight_max']) && is_scalar($query['weight_max'])) {
        $parsedWeight = (int)$query['weight_max'];
        if ($parsedWeight > 0) {
            if ($sliders['weight'] === null || $parsedWeight < $sliders['weight']['max']) {
                $weightMax = $parsedWeight;
            }
        }
    }

    $volumeMax = null;
    if (isset($query['volume_max']) && is_scalar($query['volume_max'])) {
        $parsedVolume = (int)$query['volume_max'];
        if ($parsedVolume > 0) {
            if ($sliders['volume'] === null || $parsedVolume < $sliders['volume']['max']) {
                $volumeMax = $parsedVolume;
            }
        }
    }

    $allowedSeasons = array_keys(PRODUCT_SEASONS);
    $rawSeasons     = isset($query['season']) && is_array($query['season']) ? $query['season'] : [];
    $selectedSet    = [];
    foreach ($rawSeasons as $item) {
        if (is_scalar($item)) {
            $value = trim((string)$item);
            if (in_array($value, $allowedSeasons, true)) {
                $selectedSet[$value] = true;
            }
        }
    }
    $seasons = [];
    foreach ($allowedSeasons as $seasonKey) {
        if (isset($selectedSet[$seasonKey])) {
            $seasons[] = $seasonKey;
        }
    }

    $allowedPurposes = array_keys(PRODUCT_PURPOSES);
    $rawPurposes     = isset($query['purpose']) && is_array($query['purpose']) ? $query['purpose'] : [];
    $purposeSet      = [];
    foreach ($rawPurposes as $item) {
        if (is_scalar($item)) {
            $value = trim((string)$item);
            if (in_array($value, $allowedPurposes, true)) {
                $purposeSet[$value] = true;
            }
        }
    }
    $purposes = [];
    foreach ($allowedPurposes as $purposeKey) {
        if (isset($purposeSet[$purposeKey])) {
            $purposes[] = $purposeKey;
        }
    }

    $sort = 'new';
    if (isset($query['sort']) && is_scalar($query['sort'])) {
        $sortCandidate = trim((string)$query['sort']);
        if (array_key_exists($sortCandidate, CATALOG_SORTS)) {
            $sort = $sortCandidate;
        }
    }

    $page = 1;
    if (isset($query['page']) && is_scalar($query['page'])) {
        $pageRaw = trim((string)$query['page']);
        if ($pageRaw !== '' && preg_match('/^\d+$/', $pageRaw) && (int)$pageRaw >= 1) {
            $page = (int)$pageRaw;
        }
    }

    return [
        'q'          => $searchQuery,
        'price_max'  => $priceMax,
        'weight_max' => $weightMax,
        'volume_max' => $volumeMax,
        'seasons'    => $seasons,
        'purposes'   => $purposes,
        'sort'       => $sort,
        'page'       => $page,
    ];
}

function hasActiveCatalogFilters(array $filters): bool
{
    return ($filters['q'] ?? '') !== ''
        || $filters['price_max'] !== null
        || $filters['weight_max'] !== null
        || $filters['volume_max'] !== null
        || !empty($filters['seasons'])
        || !empty($filters['purposes']);
}

/*
Собирает query-строку каталога без лишних параметров по умолчанию.
На первой странице параметр page не добавляется.
*/
function buildCatalogQuery(array $filters, ?int $page = null): string
{
    $pairs = [];

    if (!empty($filters['q'])) {
        $pairs[] = 'q=' . rawurlencode((string)$filters['q']);
    }

    if (!empty($filters['price_max'])) {
        $pairs[] = 'price_max=' . (int)$filters['price_max'];
    }

    if (!empty($filters['weight_max'])) {
        $pairs[] = 'weight_max=' . (int)$filters['weight_max'];
    }

    if (!empty($filters['volume_max'])) {
        $pairs[] = 'volume_max=' . (int)$filters['volume_max'];
    }

    foreach ($filters['seasons'] ?? [] as $season) {
        $pairs[] = 'season[]=' . rawurlencode((string)$season);
    }

    foreach ($filters['purposes'] ?? [] as $purpose) {
        $pairs[] = 'purpose[]=' . rawurlencode((string)$purpose);
    }

    $sort = (string)($filters['sort'] ?? 'new');
    if ($sort !== '' && $sort !== 'new' && array_key_exists($sort, CATALOG_SORTS)) {
        $pairs[] = 'sort=' . rawurlencode($sort);
    }

    if ($page !== null && $page > 1) {
        $pairs[] = 'page=' . $page;
    }

    return implode('&', $pairs);
}

/*
Собирает полный URL каталога (всех категорий или одной категории) с параметрами.
*/
function buildCatalogUrl(string $categorySlug, array $filters = [], ?int $page = null): string
{
    $base  = $categorySlug !== '' ? HOST . 'catalog/' . rawurlencode($categorySlug) : HOST . 'catalog';
    $query = buildCatalogQuery($filters, $page);

    return $query !== '' ? $base . '?' . $query : $base;
}

/*
Готовит чипы активных фильтров: каждый чип ведёт на URL без своего значения.
*/
function buildCatalogChips(string $categorySlug, array $filters): array
{
    $chips = [];

    if (($filters['q'] ?? '') !== '') {
        $next      = $filters;
        $next['q'] = '';
        $label     = 'Поиск: ' . (string)$filters['q'];
        $chips[]   = [
            'label'      => $label,
            'aria_label' => 'Сбросить поиск: ' . (string)$filters['q'],
            'url'        => buildCatalogUrl($categorySlug, $next),
        ];
    }

    if ($filters['price_max'] !== null) {
        $next              = $filters;
        $next['price_max'] = null;
        $label             = 'Цена до ' . formatPrice((int)$filters['price_max']);
        $chips[]           = [
            'label'      => $label,
            'aria_label' => 'Сбросить фильтр: ' . $label,
            'url'        => buildCatalogUrl($categorySlug, $next),
        ];
    }

    if ($filters['weight_max'] !== null) {
        $next               = $filters;
        $next['weight_max'] = null;
        $label              = 'Вес до ' . number_format((int)$filters['weight_max'], 0, '', ' ') . ' г';
        $chips[]            = [
            'label'      => $label,
            'aria_label' => 'Сбросить фильтр: ' . $label,
            'url'        => buildCatalogUrl($categorySlug, $next),
        ];
    }

    if ($filters['volume_max'] !== null) {
        $next               = $filters;
        $next['volume_max'] = null;
        $label              = 'Объём до ' . (int)$filters['volume_max'] . ' л';
        $chips[]            = [
            'label'      => $label,
            'aria_label' => 'Сбросить фильтр: ' . $label,
            'url'        => buildCatalogUrl($categorySlug, $next),
        ];
    }

    foreach ($filters['seasons'] as $season) {
        $next            = $filters;
        $next['seasons'] = array_values(array_filter(
            $filters['seasons'],
            static fn (string $value): bool => $value !== $season
        ));
        $seasonTitle     = PRODUCT_SEASONS[$season] ?? $season;
        $label           = 'Сезон: ' . $seasonTitle;
        $chips[]         = [
            'label'      => $label,
            'aria_label' => 'Сбросить фильтр: ' . $label,
            'url'        => buildCatalogUrl($categorySlug, $next),
        ];
    }

    foreach ($filters['purposes'] as $purpose) {
        $next             = $filters;
        $next['purposes'] = array_values(array_filter(
            $filters['purposes'],
            static fn (string $value): bool => $value !== $purpose
        ));
        $purposeTitle     = PRODUCT_PURPOSES[$purpose] ?? $purpose;
        $label            = 'Назначение: ' . $purposeTitle;
        $chips[]          = [
            'label'      => $label,
            'aria_label' => 'Сбросить фильтр: ' . $label,
            'url'        => buildCatalogUrl($categorySlug, $next),
        ];
    }

    return $chips;
}

/*
Готовит данные пагинатора каталога (с сохранением фильтров и сортировки).
При 1 странице возвращает show = false.
*/
function buildCatalogPagination(int $currentPage, int $totalPages, string $categorySlug, array $filters): array
{
    if ($totalPages <= 1) {
        return [
            'show'     => false,
            'prev_url' => null,
            'next_url' => null,
            'items'    => [],
        ];
    }

    $pagesToShow = [1, $totalPages];
    for ($p = max(1, $currentPage - 1); $p <= min($totalPages, $currentPage + 1); $p++) {
        $pagesToShow[] = $p;
    }

    if ($currentPage <= 3) {
        for ($p = 1; $p <= min($totalPages, 4); $p++) {
            $pagesToShow[] = $p;
        }
    }

    if ($currentPage >= $totalPages - 2) {
        for ($p = max(1, $totalPages - 3); $p <= $totalPages; $p++) {
            $pagesToShow[] = $p;
        }
    }

    $pagesToShow = array_values(array_unique($pagesToShow));
    sort($pagesToShow);

    $items    = [];
    $prevPage = null;

    foreach ($pagesToShow as $p) {
        if ($prevPage !== null && $p - $prevPage > 1) {
            $items[] = ['type' => 'ellipsis'];
        }
        $items[]  = [
            'type'    => 'page',
            'number'  => $p,
            'url'     => buildCatalogUrl($categorySlug, $filters, $p),
            'current' => $p === $currentPage,
        ];
        $prevPage = $p;
    }

    return [
        'show'     => true,
        'prev_url' => $currentPage > 1 ? buildCatalogUrl($categorySlug, $filters, $currentPage - 1) : null,
        'next_url' => $currentPage < $totalPages ? buildCatalogUrl($categorySlug, $filters, $currentPage + 1) : null,
        'items'    => $items,
    ];
}

function formatCatalogCount(int $count): string
{
    return $count . ' ' . pluralRu($count, 'товар', 'товара', 'товаров');
}
