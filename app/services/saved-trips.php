<?php

/*
Сервис сохранённых проектов путешествий:
— хранение и чтение черновика гостя/ошибки валидации в сессии ($_SESSION['trip_draft']);
— нормализация списков product_id[] / owned_id[] из POST;
— подготовка карточек проектов для /account/trips (с ценами и весом по первому активному варианту).
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'config/trips.php';
require_once ROOT . 'app/models/saved-trips.php';
require_once ROOT . 'app/services/planner.php';

function saveTripDraft(array $draft): void
{
    $_SESSION['trip_draft'] = [
        'title'       => (string)($draft['title'] ?? ''),
        'notes'       => (string)($draft['notes'] ?? ''),
        'save_mode'   => in_array($draft['save_mode'] ?? 'new', ['new', 'update'], true)
            ? (string)$draft['save_mode']
            : 'new',
        'trip_id'     => max(0, (int)($draft['trip_id'] ?? 0)),
        'kit_id'      => max(0, (int)($draft['kit_id'] ?? 0)),
        'params'      => normalizePlannerParams(is_array($draft['params'] ?? null) ? $draft['params'] : []),
        'product_ids' => array_values(array_map('intval', is_array($draft['product_ids'] ?? null) ? $draft['product_ids'] : [])),
        'owned_ids'   => array_values(array_map('intval', is_array($draft['owned_ids'] ?? null) ? $draft['owned_ids'] : [])),
    ];
}

function getTripDraft(): ?array
{
    $draft = $_SESSION['trip_draft'] ?? null;
    if (!is_array($draft)) {
        return null;
    }

    return $draft;
}

function clearTripDraft(): void
{
    unset($_SESSION['trip_draft']);
}

/*
Извлекает целые положительные ID из массива POST без удаления дублей
(дубли отловит валидатор).
*/
function extractPostIntList(mixed $raw): array
{
    if (!is_array($raw)) {
        return [];
    }

    $result = [];
    foreach ($raw as $value) {
        if (is_scalar($value) && is_numeric((string)$value)) {
            $intVal = (int)$value;
            if ($intVal > 0) {
                $result[] = $intVal;
            }
        }
    }

    return $result;
}

/*
Подготавливает карточки сохранённых проектов для раздела /account/trips.
Цены и вес считаются через applyFirstActiveVariants() — совпадают с корзиной и планировщиком.
*/
function getSavedTripCardsForUser(int $userId): array
{
    $trips = getSavedTripsByUser($userId);
    if ($trips === []) {
        return [];
    }

    $tripIds      = array_map(static fn(array $trip): int => (int)$trip['id'], $trips);
    $itemsByTrip  = getSavedTripItemsByTripIds($tripIds, $userId);

    // Собираем все опубликованные товары из всех проектов в один батч для вариантов.
    $allPublishedRows = [];
    foreach ($itemsByTrip as $tripId => $rows) {
        foreach ($rows as $row) {
            if ((int)$row['is_published'] === 1) {
                $allPublishedRows[(int)$row['id']] = $row;
            }
        }
    }

    $pricedById = [];
    if ($allPublishedRows !== []) {
        foreach (applyFirstActiveVariants(array_values($allPublishedRows)) as $pricedRow) {
            $pricedById[(int)$pricedRow['id']] = $pricedRow;
        }
    }

    $cards = [];
    foreach ($trips as $trip) {
        $tripId           = (int)$trip['id'];
        $rows             = $itemsByTrip[$tripId] ?? [];
        $availableCount   = 0;
        $ownedCount       = 0;
        $unavailableCount = 0;
        $missingTotal     = 0;
        $totalWeightG     = 0;
        $hasWeight        = false;
        $missingIds       = [];

        foreach ($rows as $row) {
            if ((int)$row['is_published'] !== 1) {
                $unavailableCount++;
                continue;
            }

            $productId = (int)$row['id'];
            $priced    = $pricedById[$productId] ?? $row;
            $price     = (int)$priced['price'];
            $weightG   = $priced['weight_g'] !== null ? (int)$priced['weight_g'] : 0;
            $isOwned   = (int)$row['already_owned'] === 1;

            $availableCount++;

            if ($weightG > 0) {
                $totalWeightG += $weightG;
                $hasWeight     = true;
            }

            if ($isOwned) {
                $ownedCount++;
            } else {
                $missingTotal += $price;
                $missingIds[]  = $productId;
            }
        }

        $missingCount = count($missingIds);

        if ($unavailableCount > 0) {
            $badgeLabel = 'Есть недоступные позиции';
            $badgeClass = 'badge--warning';
        } elseif ($availableCount > 0 && $missingCount === 0) {
            $badgeLabel = 'Всё готово';
            $badgeClass = 'badge--success';
        } elseif ($missingCount > 0) {
            $badgeLabel = 'Осталось купить: ' . $missingCount;
            $badgeClass = 'badge--accent';
        } else {
            $badgeLabel = 'Состав пуст';
            $badgeClass = 'badge--warning';
        }

        $params = normalizePlannerParams([
            'trip_type'  => (string)$trip['trip_type'],
            'season'     => (string)$trip['season'],
            'experience' => (string)$trip['experience'],
            'duration'   => (int)$trip['duration'],
            'people'     => (string)$trip['people'],
            'budget'     => (int)$trip['budget'],
        ]);

        $cards[] = [
            'id'                => $tripId,
            'title'             => (string)$trip['title'],
            'notes'             => (string)$trip['notes'],
            'updated_at'        => (string)$trip['updated_at'],
            'updated_label'     => formatSavedTripDate((string)$trip['updated_at']),
            'chips'             => buildPlannerChips($params),
            'available_count'   => $availableCount,
            'owned_count'       => $ownedCount,
            'unavailable_count' => $unavailableCount,
            'missing_count'     => $missingCount,
            'missing_total'     => $missingTotal,
            'missing_ids'       => $missingIds,
            'total_weight_g'    => $totalWeightG,
            'has_weight'        => $hasWeight,
            'badge_label'       => $badgeLabel,
            'badge_class'       => $badgeClass,
            'planner_url'       => HOST . 'planner?trip=' . $tripId,
        ];
    }

    return $cards;
}

function formatSavedTripDate(string $sqliteDatetime): string
{
    $timestamp = strtotime($sqliteDatetime);
    if ($timestamp === false) {
        return $sqliteDatetime;
    }

    return date('d.m.Y', $timestamp);
}
