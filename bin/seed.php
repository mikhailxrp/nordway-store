<?php

/*
Заполнение пустой базы демо-контентом: php bin/seed.php

Рабочая база (storage/database/database.sqlite) в git не попадает, поэтому свежая
копия проекта разворачивается пустой. Схему накатывает php migrate.php,
содержимое — этот скрипт.

Запускается только вручную и только из консоли. Автоматического вызова
нет нигде: иначе демо-записи появились бы на боевом сайте при первом же
запросе к нему.

Скрипт идемпотентен: запись с таким slug уже есть — пропускается.
Если в таблице лежит что-то постороннее (не демо-записи), эта сущность
пропускается целиком и ничего не пишется — это чужой контент.

Данные — в database/seeds/: demo-posts.php, demo-pages.php, demo-catalog.php.
Новая демо-сущность — свой файл в seeds и своя строка в $entities ниже.
Каталог в $entities не помещается (товар ссылается на категорию, у товара
фото) и заводится отдельным блоком seedDemoCatalog() в конце файла.
Журнал (demo-posts.php) — тоже отдельным блоком seedDemoJournal(): у статьи
обложка и товары, поэтому он идёт после каталога.
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/app.php';

if (is_file(ROOT . 'config/local.php')) {
    require ROOT . 'config/local.php';
}

require ROOT . 'config/database.php';
require ROOT . 'app/core/db.php';
require ROOT . 'app/models/posts.php';
require ROOT . 'app/models/pages.php';
require ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/models/product-variants.php';
require ROOT . 'app/models/planner.php';
require_once ROOT . 'app/models/kits.php';
require ROOT . 'config/images.php';
require ROOT . 'app/core/error-logger.php';
require ROOT . 'app/services/images.php';

$entities = [
    [
        'title'  => 'Статические страницы',
        'seed'   => 'demo-pages.php',
        'all'    => 'getAllPages',
        'create' => 'createPage',
    ],
];

$fields  = ['title', 'slug', 'excerpt', 'content', 'status'];
$failed  = false;

foreach ($entities as $entity) {
    echo $entity['title'], ":\n";

    $rows      = require ROOT . 'database/seeds/' . $entity['seed'];
    $seedSlugs = array_column($rows, 'slug');
    $existing  = array_column(($entity['all'])(), 'slug');
    $foreign   = array_diff($existing, $seedSlugs);

    if ($foreign !== []) {
        fwrite(STDERR, "  В таблице уже есть записи, созданные не сидом:\n");

        foreach ($foreign as $slug) {
            fwrite(STDERR, '    ' . $slug . "\n");
        }

        fwrite(STDERR, "  Пропущено целиком. Чужой контент сид не трогает.\n\n");
        $failed = true;
        continue;
    }

    $added   = 0;
    $skipped = 0;

    foreach ($rows as $row) {
        if (in_array($row['slug'], $existing, true)) {
            echo '  - пропущено: ', $row['slug'], "\n";
            $skipped++;
            continue;
        }

        ($entity['create'])(array_intersect_key($row, array_flip($fields)));

        echo '  + добавлено: ', $row['slug'], "\n";
        $added++;
    }

    echo "  Добавлено: {$added}, пропущено: {$skipped}.\n\n";
}

if (!seedDemoCatalog()) {
    $failed = true;
}

if (!seedDemoVariants()) {
    $failed = true;
}

if (!seedDemoPlanner()) {
    $failed = true;
}

if (!seedDemoJournal()) {
    $failed = true;
}

if (!seedDemoKits()) {
    $failed = true;
}

if ($failed) {
    exit(1);
}

echo "Готово.\n";

/*
Демо-каталог: категории по slug, затем товары по slug с фото из
assets/img/products/. Правила те же, что у записей: что есть — пропускается,
посторонняя категория или товар в базе — каталог пропускается целиком.
false — каталог пропущен или фото не удалось обработать.
*/
function seedDemoCatalog(): bool
{
    echo "Каталог:\n";

    $seed = require ROOT . 'database/seeds/demo-catalog.php';

    $existingCategories = array_column(getAllCategories(), 'id', 'slug');
    $existingProducts   = array_column(getAllProducts(), 'slug');

    $foreign = array_merge(
        array_diff(array_keys($existingCategories), array_column($seed['categories'], 'slug')),
        array_diff($existingProducts, array_column($seed['products'], 'slug'))
    );

    if ($foreign !== []) {
        fwrite(STDERR, "  В каталоге уже есть записи, созданные не сидом:\n");

        foreach ($foreign as $slug) {
            fwrite(STDERR, '    ' . $slug . "\n");
        }

        fwrite(STDERR, "  Пропущено целиком. Чужой контент сид не трогает.\n\n");
        return false;
    }

    if (!extension_loaded('gd')) {
        fwrite(STDERR, "  Для фото товаров нужно расширение GD. Запустите сид PHP с GD.\n\n");
        return false;
    }

    $categoryIds = $existingCategories;
    $added       = 0;
    $skipped     = 0;

    foreach ($seed['categories'] as $category) {
        $coverFileName = (string)($category['cover'] ?? '');

        if (isset($categoryIds[$category['slug']])) {
            $existingCategory = getCategoryById((int)$categoryIds[$category['slug']]);

            if ($existingCategory !== false && empty($existingCategory['image_file_id']) && $coverFileName !== '') {
                $coverFileId = importLocalImage(PUBLIC_ROOT . 'assets/img/home/' . $coverFileName, 'category_cover', 0);

                if ($coverFileId === 0) {
                    fwrite(STDERR, '  Не удалось обработать обложку ' . $coverFileName . " — подробности в storage/logs/\n\n");
                    return false;
                }

                updateCategory((int)$existingCategory['id'], [
                    'name'          => (string)$existingCategory['name'],
                    'slug'          => (string)$existingCategory['slug'],
                    'description'   => (string)$existingCategory['description'],
                    'sort_order'    => (int)$existingCategory['sort_order'],
                    'image_file_id' => $coverFileId,
                ]);

                echo '  + добавлена обложка: ', $category['slug'], "\n";
                $added++;
                continue;
            }

            echo '  - пропущено: ', $category['slug'], "\n";
            $skipped++;
            continue;
        }

        $coverFileId = null;

        if ($coverFileName !== '') {
            $importedId = importLocalImage(PUBLIC_ROOT . 'assets/img/home/' . $coverFileName, 'category_cover', 0);

            if ($importedId === 0) {
                fwrite(STDERR, '  Не удалось обработать обложку ' . $coverFileName . " — подробности в storage/logs/\n\n");
                return false;
            }

            $coverFileId = $importedId;
        }

        $categoryIds[$category['slug']] = createCategory($category + ['image_file_id' => $coverFileId]);

        echo '  + добавлено: ', $category['slug'], "\n";
        $added++;
    }

    foreach ($seed['products'] as $product) {
        if (in_array($product['slug'], $existingProducts, true) || getProductBySku($product['sku']) !== false) {
            echo '  - пропущено: ', $product['slug'], "\n";
            $skipped++;
            continue;
        }

        $productId = createProduct($product + [
            'category_id'  => $categoryIds[$product['category']],
            'is_published' => 1,
        ]);

        foreach ($product['images'] as $sortOrder => $fileName) {
            $fileId = importLocalImage(PUBLIC_ROOT . 'assets/img/products/' . $fileName, 'product_photo', 0);

            if ($fileId === 0) {
                fwrite(STDERR, '  Не удалось обработать фото ' . $fileName . " — подробности в storage/logs/\n\n");
                return false;
            }

            addProductImage($productId, $fileId, $sortOrder);
        }

        echo '  + добавлено: ', $product['slug'], ' (фото: ', count($product['images']), ")\n";
        $added++;
    }

    echo "  Добавлено: {$added}, пропущено: {$skipped}.\n\n";

    return true;
}

/*
Демо-варианты: варианты для 4 демо-товаров (рюкзак, обувь, куртка, спальник).
Идемпотентно: если у товара уже есть хотя бы один вариант, товар пропускается.
*/
function seedDemoVariants(): bool
{
    echo "Варианты товаров:\n";

    $seed    = require ROOT . 'database/seeds/demo-variants.php';
    $added   = 0;
    $skipped = 0;

    foreach ($seed as $slug => $variants) {
        $product = getProductBySlug($slug);
        if ($product === false) {
            echo '  ! товар не найден, пропущено: ', $slug, "\n";
            $skipped++;
            continue;
        }

        $productId = (int)$product['id'];
        if (getProductVariants($productId) !== []) {
            echo '  - пропущено (уже есть варианты): ', $slug, "\n";
            $skipped++;
            continue;
        }

        saveProductVariants($productId, $variants);
        echo '  + добавлены варианты: ', $slug, ' (', count($variants), ")\n";
        $added += count($variants);
    }

    echo "  Добавлено вариантов: {$added}, пропущено товаров: {$skipped}.\n\n";

    return true;
}

/*
Демо-планировщик: признаки сезонности и назначения для демо-товаров и матрица
обязательных категорий (planner_rules) для всех 4 типов путешествий и 4 сезонов.
Повторный запуск идемпотентен: совпадающие признаки и существующие правила пропускаются.
*/
function seedDemoPlanner(): bool
{
    echo "Планировщик:\n";

    $seed        = require ROOT . 'database/seeds/demo-planner.php';
    $categoryIds = array_column(getAllCategories(), 'id', 'slug');

    $updatedAttrs = 0;
    $skippedAttrs = 0;

    foreach ($seed['product_attributes'] as $slug => $attrs) {
        $product = getProductBySlug($slug);
        if ($product === false) {
            echo '  ! товар не найден, пропущено: ', $slug, "\n";
            $skippedAttrs++;
            continue;
        }

        $productId       = (int)$product['id'];
        $targetSeasons   = array_values(array_unique($attrs['seasons']));
        $targetPurposes  = array_values(array_unique($attrs['purposes']));
        $currentSeasons  = getProductSeasons($productId);
        $currentPurposes = getProductPurposes($productId);

        sort($targetSeasons);
        sort($targetPurposes);
        sort($currentSeasons);
        sort($currentPurposes);

        if ($currentSeasons === $targetSeasons && $currentPurposes === $targetPurposes) {
            $skippedAttrs++;
            continue;
        }

        saveProductAttributes($productId, $targetSeasons, $targetPurposes);
        echo '  + признаки: ', $slug, "\n";
        $updatedAttrs++;
    }

    $addedRules   = 0;
    $skippedRules = 0;

    foreach ($seed['rules'] as $ruleGroup) {
        $catSlug  = (string)$ruleGroup['category'];
        $tripType = (string)$ruleGroup['trip_type'];

        if (!isset($categoryIds[$catSlug])) {
            echo '  ! категория не найдена, пропущено: ', $catSlug, "\n";
            $skippedRules += count($ruleGroup['seasons']);
            continue;
        }

        $categoryId = (int)$categoryIds[$catSlug];

        foreach ($ruleGroup['seasons'] as $season) {
            if (isPlannerRuleTaken($categoryId, $tripType, $season)) {
                $skippedRules++;
                continue;
            }

            createPlannerRule($categoryId, $tripType, $season);
            $addedRules++;
        }
    }

    echo "  Признаки товаров — обновлено: {$updatedAttrs}, без изменений: {$skippedAttrs}.\n";
    echo "  Правила планировщика — добавлено: {$addedRules}, пропущено: {$skippedRules}.\n\n";

    return true;
}

/*
Демо-журнал: 6 статей с обложками из assets/img/blog/ и товарами по slug.

1. Служебные записи стартового шаблона (legacy_slugs) удаляются вместе
   с обложками — журнал заменяет их.
2. Если в таблице есть статья, которой нет ни в сиде, ни в legacy_slugs, —
   это чужой контент: журнал пропускается целиком.
3. Статья с таким slug уже есть — пропускается (повторный запуск безопасен).
Товары, которых нет в каталоге, просто не привязываются (с предупреждением).
*/
function seedDemoJournal(): bool
{
    echo "Журнал:\n";

    $seed        = require ROOT . 'database/seeds/demo-posts.php';
    $legacySlugs = $seed['legacy_slugs'];
    $seedSlugs   = array_column($seed['posts'], 'slug');

    $removed = 0;
    foreach ($legacySlugs as $legacySlug) {
        $legacyPost = getPostBySlug($legacySlug);

        if ($legacyPost === false) {
            continue;
        }

        deletePost((int)$legacyPost['id']);

        if ((int)($legacyPost['cover_file_id'] ?? 0) > 0) {
            deleteStoredImage((int)$legacyPost['cover_file_id']);
        }

        echo '  - удалена служебная запись: ', $legacySlug, "\n";
        $removed++;
    }

    $existing = array_column(getAllPosts(), 'slug');
    $foreign  = array_diff($existing, $seedSlugs);

    if ($foreign !== []) {
        fwrite(STDERR, "  В журнале уже есть статьи, созданные не сидом:\n");

        foreach ($foreign as $slug) {
            fwrite(STDERR, '    ' . $slug . "\n");
        }

        fwrite(STDERR, "  Пропущено целиком. Чужой контент сид не трогает.\n\n");
        return false;
    }

    if (!extension_loaded('gd')) {
        fwrite(STDERR, "  Для обложек статей нужно расширение GD. Запустите сид PHP с GD.\n\n");
        return false;
    }

    $added   = 0;
    $skipped = 0;

    foreach ($seed['posts'] as $post) {
        if (in_array($post['slug'], $existing, true)) {
            echo '  - пропущено: ', $post['slug'], "\n";
            $skipped++;
            continue;
        }

        $productIds = [];
        foreach ($post['products'] as $productSlug) {
            $product = getProductBySlug($productSlug);

            if ($product === false) {
                fwrite(STDERR, '  ! товар не найден, не привязан: ' . $productSlug . "\n");
                continue;
            }

            $productIds[] = (int)$product['id'];
        }

        $postId = createPost([
            'title'     => $post['title'],
            'slug'      => $post['slug'],
            'excerpt'   => $post['excerpt'],
            'content'   => $post['content'],
            'status'    => 'published',
            'rubric'    => $post['rubric'],
            'trip_type' => $post['trip_type'],
            'position'  => $post['position'],
        ], $productIds);

        $coverFileId = importLocalImage(PUBLIC_ROOT . 'assets/img/blog/' . $post['cover'], 'post_cover', 0);

        if ($coverFileId === 0) {
            fwrite(STDERR, '  Не удалось обработать обложку ' . $post['cover'] . " — подробности в storage/logs/\n\n");
            return false;
        }

        setPostCover($postId, $coverFileId);

        echo '  + добавлено: ', $post['slug'], ' (товаров: ', count($productIds), ")\n";
        $added++;
    }

    echo "  Удалено служебных: {$removed}, добавлено: {$added}, пропущено: {$skipped}.\n\n";

    return true;
}

/*
Демо-комплекты: 3 готовых комплекта с обложками из assets/img/home/ и товарами
по slug, затем привязка к статьям журнала (только если kit_id у статьи пуст).
Если в таблице есть комплекты не из сида — сущность пропускается целиком.
*/
function seedDemoKits(): bool
{
    echo "Готовые комплекты:\n";

    $rows      = require ROOT . 'database/seeds/demo-kits.php';
    $seedSlugs = array_column($rows, 'slug');
    $existing  = array_column(getAllKits(), 'slug');
    $foreign   = array_diff($existing, $seedSlugs);

    if ($foreign !== []) {
        fwrite(STDERR, "  В таблице комплектов уже есть записи, созданные не сидом:\n");

        foreach ($foreign as $slug) {
            fwrite(STDERR, '    ' . $slug . "\n");
        }

        fwrite(STDERR, "  Пропущено целиком. Чужой контент сид не трогает.\n\n");
        return false;
    }

    if (!extension_loaded('gd')) {
        fwrite(STDERR, "  Для обложек комплектов нужно расширение GD. Запустите сид PHP с GD.\n\n");
        return false;
    }

    $added   = 0;
    $skipped = 0;

    foreach ($rows as $row) {
        if (in_array($row['slug'], $existing, true)) {
            echo '  - пропущено: ', $row['slug'], "\n";
            $skipped++;
            continue;
        }

        $productIds = [];
        foreach ($row['products'] as $productSlug) {
            $product = getProductBySlug($productSlug);

            if ($product === false) {
                fwrite(STDERR, '  ! товар не найден, не привязан: ' . $productSlug . "\n");
                continue;
            }

            $productIds[] = (int)$product['id'];
        }

        $kitId = createKit([
            'slug'        => $row['slug'],
            'title'       => $row['title'],
            'badge'       => $row['badge'],
            'description' => $row['description'],
            'trip_type'   => $row['trip_type'],
            'season'      => $row['season'],
            'experience'  => $row['experience'],
            'duration'    => $row['duration'],
            'people'      => $row['people'],
            'budget'      => $row['budget'],
            'status'      => $row['status'],
            'sort_order'  => $row['sort_order'],
        ], $productIds);

        if ($row['cover'] !== '') {
            $coverFileId = importLocalImage(PUBLIC_ROOT . 'assets/img/home/' . $row['cover'], 'kit_cover', 0);

            if ($coverFileId === 0) {
                fwrite(STDERR, '  Не удалось обработать обложку ' . $row['cover'] . " — подробности в storage/logs/\n\n");
                return false;
            }

            setKitCover($kitId, $coverFileId);
        }

        echo '  + добавлено: ', $row['slug'], ' (товаров: ', count($productIds), ")\n";
        $added++;
    }

    // Привязка комплектов к статьям — отдельным шагом, не трогая уже выбранный kit_id.
    $linked      = 0;
    $skippedLink = 0;

    foreach ($rows as $row) {
        $postSlug = (string)($row['post_slug'] ?? '');
        if ($postSlug === '') {
            continue;
        }

        $kit  = getKitBySlug($row['slug']);
        $post = getPostBySlug($postSlug);

        if ($kit === false) {
            continue;
        }

        if ($post === false) {
            fwrite(STDERR, '  ! статья не найдена, комплект не привязан: ' . $postSlug . "\n");
            continue;
        }

        if ((int)($post['kit_id'] ?? 0) > 0) {
            $skippedLink++;
            continue;
        }

        setPostKit((int)$post['id'], (int)$kit['id']);
        echo '  + привязан к статье: ', $row['slug'], ' -> ', $postSlug, "\n";
        $linked++;
    }

    echo "  Комплекты — добавлено: {$added}, пропущено: {$skipped}; привязок к статьям: {$linked} (уже были: {$skippedLink}).\n\n";

    return true;
}
