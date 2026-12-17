<?php

/*
Хелперы журнала NORDWAY: разметка текста статьи, время чтения,
дата статьи и ссылки на журнал. SQL здесь нет.

Разметка текста (поле posts.content):
    ## Заголовок     → <h2 class="article-body__heading">
    - пункт          → <ul class="article-body__list"><li class="article-body__item">
    > текст          → <aside class="article-tip"> (префикс «Совет:» — подпись врезки)
    пустая строка    → граница блока
    остальное        → <p class="article-body__paragraph">, строки склеиваются пробелом

Каждая строка экранируется через e() ДО разбора, поэтому HTML из базы
выводится как текст. Других конструкций (ссылки, картинки) разметка не знает.
*/

const JOURNAL_MONTHS_GENITIVE = [
    1  => 'января',
    2  => 'февраля',
    3  => 'марта',
    4  => 'апреля',
    5  => 'мая',
    6  => 'июня',
    7  => 'июля',
    8  => 'августа',
    9  => 'сентября',
    10 => 'октября',
    11 => 'ноября',
    12 => 'декабря',
];

// Средняя скорость чтения, слов в минуту.
const JOURNAL_WORDS_PER_MINUTE = 180;

// Цвет бейджа рубрики — модификаторы .badge из дизайн-системы.
const JOURNAL_RUBRIC_BADGES = [
    'routes' => 'badge--new',
    'tips'   => 'badge--hit',
    'gear'   => 'journal-badge--gear',
];

function renderArticleText(string $text): string
{
    $lines = preg_split('/\R/u', $text) ?: [];
    $html  = [];

    $paragraph = [];
    $listItems = [];
    $tipLines  = [];

    $flushParagraph = static function () use (&$paragraph, &$html): void {
        if ($paragraph !== []) {
            $html[]    = '<p class="article-body__paragraph">' . implode(' ', $paragraph) . '</p>';
            $paragraph = [];
        }
    };

    $flushList = static function () use (&$listItems, &$html): void {
        if ($listItems !== []) {
            $items = array_map(
                static fn(string $item): string => '<li class="article-body__item">' . $item . '</li>',
                $listItems
            );
            $html[]    = '<ul class="article-body__list">' . implode('', $items) . '</ul>';
            $listItems = [];
        }
    };

    $flushTip = static function () use (&$tipLines, &$html): void {
        if ($tipLines === []) {
            return;
        }

        $tipText  = implode(' ', $tipLines);
        $tipLabel = 'Совет';

        // «Совет: …» — подпись врезки берётся из текста, сам префикс не дублируется.
        if (preg_match('/^([^:]{2,24}):\s*(.+)$/u', $tipText, $matches) === 1) {
            $tipLabel = $matches[1];
            // Текст после подписи начинается с заглавной: «Совет: закладывайте…» → «Закладывайте…».
            $tipText = mb_strtoupper(mb_substr($matches[2], 0, 1)) . mb_substr($matches[2], 1);
        }

        $html[]   = '<aside class="article-tip"><p class="article-tip__label">' . $tipLabel . '</p>'
            . '<p class="article-tip__text">' . $tipText . '</p></aside>';
        $tipLines = [];
    };

    $flushAll = static function () use ($flushParagraph, $flushList, $flushTip): void {
        $flushParagraph();
        $flushList();
        $flushTip();
    };

    foreach ($lines as $rawLine) {
        $line = trim($rawLine);

        if ($line === '') {
            $flushAll();
            continue;
        }

        if (str_starts_with($line, '## ')) {
            $flushAll();
            $html[] = '<h2 class="article-body__heading">' . e(trim(substr($line, 3))) . '</h2>';
            continue;
        }

        if (str_starts_with($line, '- ')) {
            $flushParagraph();
            $flushTip();
            $listItems[] = e(trim(substr($line, 2)));
            continue;
        }

        if (str_starts_with($line, '> ') || $line === '>') {
            $flushParagraph();
            $flushList();
            $tipLines[] = e(trim(substr($line, 1)));
            continue;
        }

        $flushList();
        $flushTip();
        $paragraph[] = e($line);
    }

    $flushAll();

    return implode("\n", $html);
}

/*
Время чтения в минутах, не меньше одной. Разметка (##, -, >) в счёт не идёт.
*/
function getReadingMinutes(string $text): int
{
    $plain = preg_replace('/^\s*(##|-|>)\s*/mu', '', $text) ?? $text;
    $words = preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY) ?: [];

    return max(1, (int)ceil(count($words) / JOURNAL_WORDS_PER_MINUTE));
}

/*
«17 декабря 2026» — дата статьи в часовом поясе сайта.
*/
function formatJournalDate(string $createdAt): string
{
    $month = (int)formatUtcDateTime($createdAt, 'n');

    if (!isset(JOURNAL_MONTHS_GENITIVE[$month])) {
        return formatUtcDateTime($createdAt, 'd.m.Y');
    }

    return formatUtcDateTime($createdAt, 'j') . ' ' . JOURNAL_MONTHS_GENITIVE[$month] . ' ' . formatUtcDateTime($createdAt, 'Y');
}

/*
Ссылка на журнал; $rubric — ключ POST_RUBRICS или null (все статьи).
*/
function buildJournalUrl(?string $rubric = null): string
{
    return HOST . 'journal' . ($rubric !== null && $rubric !== '' ? '?rubric=' . rawurlencode($rubric) : '');
}

/*
Данные карточки статьи для шаблона: обложка нужной версии, рубрика,
дата, время чтения, ссылка. $coverVariant — 'card' или 'full'.
*/
function prepareJournalCard(array $post, string $coverVariant = 'card'): array
{
    $rubric = (string)($post['rubric'] ?? '');

    return $post + [
        'url'          => HOST . 'journal/' . rawurlencode((string)$post['slug']),
        'cover'        => getImageVariant($post['cover_variants'] ?? null, $coverVariant),
        'rubric_label' => (string)(POST_RUBRICS[$rubric] ?? ''),
        'rubric_badge' => JOURNAL_RUBRIC_BADGES[$rubric] ?? 'badge--info',
        'date_label'   => formatJournalDate((string)$post['created_at']),
        'date_iso'     => formatUtcDateTime((string)$post['created_at'], 'Y-m-d'),
        'read_minutes' => getReadingMinutes((string)($post['content'] ?? '')),
    ];
}
