<?php

/*
Список статей журнала. Рубрика из ?rubric= — только из POST_RUBRICS,
неизвестное значение игнорируется (показываются все статьи).
Первая статья выводится крупной карточкой, остальные — сеткой.
*/

require_once ROOT . 'config/journal.php';
require_once ROOT . 'app/models/posts.php';
require_once ROOT . 'app/services/images.php';

$rawRubric    = isset($_GET['rubric']) && is_string($_GET['rubric']) ? trim($_GET['rubric']) : '';
$activeRubric = array_key_exists($rawRubric, POST_RUBRICS) ? $rawRubric : null;

$posts = getPublishedJournalPosts($activeRubric, JOURNAL_LIST_LIMIT);

$leadPost  = $posts !== [] ? prepareJournalCard($posts[0], 'full') : null;
$gridPosts = array_map(
    static fn(array $post): array => prepareJournalCard($post, 'card'),
    array_slice($posts, 1)
);

$rubricCounts = countPublishedPostsByRubric();

renderTemplate('pages/journal/list.tpl', [
    'leadPost'     => $leadPost,
    'gridPosts'    => $gridPosts,
    'rubrics'      => POST_RUBRICS,
    'rubricCounts' => $rubricCounts,
    'totalCount'   => array_sum($rubricCounts),
    'activeRubric' => $activeRubric,
]);
