<?php

/*
Валидатор добавления правила планировщика экипировки.
Не обращается к БД и ничего не выводит: допустимые ID категорий и найденные дубли
передаются из контроллера.
*/

require_once ROOT . 'config/catalog.php';

function validatePlannerRuleData(array $data, array $allowedCategoryIds, array $duplicateSeasons = []): array
{
    $errors = [];

    $categoryId = (int)($data['category_id'] ?? 0);
    if ($categoryId <= 0 || !in_array($categoryId, $allowedCategoryIds, true)) {
        $errors['category_id'] = 'Выберите категорию из каталога';
    }

    $tripType = trim((string)($data['trip_type'] ?? ''));
    if (!array_key_exists($tripType, PRODUCT_PURPOSES)) {
        $errors['trip_type'] = 'Выберите корректный тип путешествия';
    }

    $seasons = $data['seasons'] ?? [];
    if (!is_array($seasons) || $seasons === []) {
        $errors['seasons'] = 'Отметьте хотя бы один сезон';
    } else {
        $invalidFound = false;
        foreach ($seasons as $season) {
            if (!is_string($season) || !array_key_exists($season, PRODUCT_SEASONS)) {
                $invalidFound = true;
                break;
            }
        }

        if ($invalidFound) {
            $errors['seasons'] = 'Выберите корректные сезоны из списка';
        } elseif ($duplicateSeasons !== []) {
            if (count($seasons) === 1) {
                $errors['seasons'] = 'Правило уже есть';
            } else {
                $labels = [];
                foreach ($duplicateSeasons as $dupSeason) {
                    if (isset(PRODUCT_SEASONS[$dupSeason])) {
                        $labels[] = PRODUCT_SEASONS[$dupSeason];
                    }
                }
                $errors['seasons'] = $labels !== []
                    ? 'Правило уже есть (' . implode(', ', $labels) . ')'
                    : 'Правило уже есть';
            }
        }
    }

    return $errors;
}
