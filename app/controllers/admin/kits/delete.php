<?php

/*
Удаление готового комплекта. Только POST + CSRF.
Состав удаляется каскадом (kit_products ON DELETE CASCADE),
у привязанных статей kit_id становится NULL (ON DELETE SET NULL).
Обложка удаляется с диска и из таблицы files через deleteStoredImage().
*/

require_once ROOT . 'app/models/kits.php';
require_once ROOT . 'app/services/images.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$kit = getKitById($kitId);
requireFound($kit);

deleteKit($kitId);

if ((int)($kit['image_file_id'] ?? 0) > 0) {
    deleteStoredImage((int)$kit['image_file_id']);
}

setFlash('success', 'Комплект «' . $kit['title'] . '» удалён');
redirectTo('admin/kits');
