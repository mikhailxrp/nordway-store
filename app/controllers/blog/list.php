<?php

/*
Список опубликованных записей блога (/blog).
*/

require_once ROOT . 'app/models/posts.php';
require_once ROOT . 'app/services/images.php';

const BLOG_POST_PREVIEW_LENGTH = 150;

$posts = [];

foreach (getPublishedPosts(20) as $post) {
    $post['cover']   = getImageVariant($post['cover_variants'], 'card');
    $post['preview'] = truncateText((string)$post['content'], BLOG_POST_PREVIEW_LENGTH);
    $posts[]         = $post;
}

renderTemplate('pages/blog/list.tpl', [
    'posts' => $posts,
]);
