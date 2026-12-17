<?php

require_once ROOT . 'app/services/compare.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

clearCompare();
setFlash('success', 'Список сравнения очищен.');
redirectTo('compare');
