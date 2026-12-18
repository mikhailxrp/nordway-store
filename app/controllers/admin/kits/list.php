<?php

/*
Список готовых комплектов в админке: обложка, название, маршрут и сезон,
число позиций, статус, порядок.
*/

require_once ROOT . 'config/kits.php';
require_once ROOT . 'app/models/kits.php';
require_once ROOT . 'app/services/images.php';

$kits = getAllKits();

foreach ($kits as &$kit) {
    $kit['cover']        = getImageVariant($kit['cover_variants'] ?? null, 'thumb');
    $kit['is_available'] = $kit['status'] === 'published' && (int)$kit['published_products_count'] > 0;
}
unset($kit);

renderTemplate('admin/pages/kits/list.tpl', [
    'kits'      => $kits,
    'tripTypes' => PRODUCT_PURPOSES,
    'seasons'   => PRODUCT_SEASONS,
    'success'   => getFlash('success'),
    'error'     => getFlash('error'),
]);
