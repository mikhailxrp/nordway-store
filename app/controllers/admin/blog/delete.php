<?php

/*
Удаление. Только POST — по GET-ссылке удалять нельзя.
Вместе со статьёй удаляется её обложка (файлы с диска и строка в files),
а привязки к товарам — каскадом (post_products ON DELETE CASCADE).
*/

require ROOT . 'app/models/posts.php';
require_once ROOT . 'app/services/images.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$post = getPostById($postId);
requireFound($post);

deletePost($postId);

if ((int)($post['cover_file_id'] ?? 0) > 0) {
    deleteStoredImage((int)$post['cover_file_id']);
}

setFlash('success', 'Статья «' . $post['title'] . '» удалена');
redirectTo('admin/blog');
