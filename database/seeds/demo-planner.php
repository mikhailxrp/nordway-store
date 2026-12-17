<?php

/*
Демо-наполнение умного планировщика экипировки NORDWAY:
1) product_attributes — привязка всех 30 демо-товаров к сезонам (PRODUCT_SEASONS)
   и типам путешествий (PRODUCT_PURPOSES) так, чтобы в каждой категории были
   кандидаты разного ценового уровня (бюджет / стандарт / экспедиция).
2) rules — матрица обязательных категорий (planner_rules) для всех 4 типов
   путешествий и 4 сезонов с разным диапазоном итогового бюджета:
   — Автопутешествие: ~31–38 тыс. ₽ в базе (заменами от ~15 до ~85 тыс. ₽);
   — Кемпинг:         ~41–75 тыс. ₽ в базе (заменами от ~23 до ~115 тыс. ₽);
   — Треккинг:        ~75–124 тыс. ₽ в базе (лето 75 450 ₽ в дефолтный бюджет 80 000 ₽);
   — Горный поход:    ~113–124 тыс. ₽ в базе (заменами до ~163 тыс. ₽ — проверка превышения бюджета).

Запуск — только вручную: php bin/seed.php (идемпотентно).
*/

return [
    'product_attributes' => [
        // ── Рюкзаки (8 990 – 32 990 ₽) ────────────────────────────
        'backpack-nordway-daypack-28' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['camping', 'roadtrip', 'trekking'],
        ],
        'backpack-nordway-summit-35' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'mountain', 'camping', 'roadtrip'],
        ],
        'backpack-nordway-weekend-45' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['trekking', 'camping', 'roadtrip'],
        ],
        'backpack-nordway-traverse-65' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'mountain', 'camping'],
        ],
        'backpack-nordway-expedition-80' => [
            'seasons'  => ['spring', 'autumn', 'winter'],
            'purposes' => ['mountain', 'trekking'],
        ],

        // ── Палатки (7 990 – 39 990 ₽) ────────────────────────────
        'tarp-nordway-tarp-shelter' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['camping', 'trekking', 'roadtrip'],
        ],
        'tent-nordway-peak-3' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'tent-nordway-ultralight-2' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['trekking', 'mountain'],
        ],
        'tent-nordway-family-4' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['camping', 'roadtrip'],
        ],
        'tent-nordway-storm-2' => [
            'seasons'  => ['autumn', 'winter'],
            'purposes' => ['mountain', 'trekking'],
        ],

        // ── Обувь (5 990 – 27 990 ₽) ──────────────────────────────
        'sandals-nordway-camp-sandal' => [
            'seasons'  => ['summer'],
            'purposes' => ['camping', 'roadtrip'],
        ],
        'sneakers-nordway-runner-light' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['trekking', 'camping', 'roadtrip'],
        ],
        'boots-nordway-trail-mid' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'boots-nordway-ridge-gtx' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'mountain', 'roadtrip'],
        ],
        'boots-nordway-alpine-winter' => [
            'seasons'  => ['autumn', 'winter'],
            'purposes' => ['mountain', 'trekking', 'roadtrip'],
        ],

        // ── Одежда (5 990 – 29 990 ₽) ─────────────────────────────
        'base-layer-nordway-merino-base' => [
            'seasons'  => ['spring', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'fleece-nordway-fleece-mid' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'pants-nordway-trek-pants' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['trekking', 'camping', 'roadtrip'],
        ],
        'down-jacket-nordway-down-hoodie' => [
            'seasons'  => ['spring', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'jacket-nordway-glacier-pro' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'mountain'],
        ],

        // ── Спальные системы (3 490 – 26 990 ₽) ───────────────────
        'sleep-set-nordway-foam-mat-pillow' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['camping', 'roadtrip', 'trekking'],
        ],
        'mat-nordway-air-mat-r38' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'sleeping-bag-nordway-summer-8' => [
            'seasons'  => ['summer'],
            'purposes' => ['trekking', 'camping', 'roadtrip'],
        ],
        'sleeping-bag-nordway-alpine-0' => [
            'seasons'  => ['spring', 'summer', 'autumn'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'sleeping-bag-nordway-polar-15' => [
            'seasons'  => ['autumn', 'winter'],
            'purposes' => ['mountain', 'trekking', 'camping', 'roadtrip'],
        ],

        // ── Аксессуары (2 990 – 5 490 ₽) ──────────────────────────
        'headlamp-nordway-headlamp' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'stove-nordway-gas-stove' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'thermos-nordway-thermos-1l' => [
            'seasons'  => ['spring', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'mountain', 'roadtrip'],
        ],
        'cookset-nordway-camp-set' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'camping', 'roadtrip'],
        ],
        'poles-nordway-trek-poles' => [
            'seasons'  => ['spring', 'summer', 'autumn', 'winter'],
            'purposes' => ['trekking', 'mountain'],
        ],
    ],

    'rules' => [
        // ── Треккинг (средний → высокий бюджет: 75–124 тыс. ₽) ────
        ['category' => 'backpacks',   'trip_type' => 'trekking', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'tents',       'trip_type' => 'trekking', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'footwear',    'trip_type' => 'trekking', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'clothing',    'trip_type' => 'trekking', 'seasons' => ['spring', 'autumn', 'winter']],
        ['category' => 'sleeping',    'trip_type' => 'trekking', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'accessories', 'trip_type' => 'trekking', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],

        // ── Кемпинг (доступный → средний бюджет: 41–75 тыс. ₽) ────
        ['category' => 'backpacks',   'trip_type' => 'camping',  'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'tents',       'trip_type' => 'camping',  'seasons' => ['spring', 'summer', 'autumn']],
        ['category' => 'footwear',    'trip_type' => 'camping',  'seasons' => ['spring', 'autumn']],
        ['category' => 'clothing',    'trip_type' => 'camping',  'seasons' => ['spring', 'autumn', 'winter']],
        ['category' => 'sleeping',    'trip_type' => 'camping',  'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'accessories', 'trip_type' => 'camping',  'seasons' => ['spring', 'summer', 'autumn', 'winter']],

        // ── Горный поход (верхний / экспедиционный: 113–124 тыс. ₽)
        ['category' => 'backpacks',   'trip_type' => 'mountain', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'tents',       'trip_type' => 'mountain', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'footwear',    'trip_type' => 'mountain', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'clothing',    'trip_type' => 'mountain', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'sleeping',    'trip_type' => 'mountain', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'accessories', 'trip_type' => 'mountain', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],

        // ── Автопутешествие (бюджетный диапазон: 31–38 тыс. ₽) ────
        ['category' => 'tents',       'trip_type' => 'roadtrip', 'seasons' => ['spring', 'summer', 'autumn']],
        ['category' => 'footwear',    'trip_type' => 'roadtrip', 'seasons' => ['winter']],
        ['category' => 'clothing',    'trip_type' => 'roadtrip', 'seasons' => ['spring', 'autumn', 'winter']],
        ['category' => 'sleeping',    'trip_type' => 'roadtrip', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
        ['category' => 'accessories', 'trip_type' => 'roadtrip', 'seasons' => ['spring', 'summer', 'autumn', 'winter']],
    ],
];
