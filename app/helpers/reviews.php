<?php

/*
Хелперы представления отзывов: средняя оценка, число отзывов,
распределение оценок для сводки и данные карточки отзыва. SQL здесь нет.
*/

require_once ROOT . 'config/reviews.php';

/*
Средняя оценка с одним знаком: 4.75 → «4,8».
*/
function formatRating(float $rating): string
{
    return number_format($rating, 1, ',', '');
}

function formatReviewsCount(int $count): string
{
    return $count . ' ' . pluralRu($count, 'отзыв', 'отзыва', 'отзывов');
}

/*
Сводка рейтинга из числа отзывов по оценкам ([5 => 8, 4 => 1]).
Без отзывов — null: сводку и рейтинг не показываем.
*/
function buildRatingSummary(array $countsByRating): ?array
{
    $total = array_sum($countsByRating);

    if ($total === 0) {
        return null;
    }

    $sum  = 0;
    $bars = [];

    foreach (array_reverse(array_keys(REVIEW_RATINGS)) as $rating) {
        $count  = (int)($countsByRating[$rating] ?? 0);
        $sum   += $rating * $count;
        $bars[] = [
            'rating'  => $rating,
            'percent' => (int)round($count / $total * 100),
        ];
    }

    return [
        'average' => $sum / $total,
        'count'   => $total,
        'bars'    => $bars,
    ];
}

/*
Отзыв для .review-card: инициалы, дата словами и машинная дата.
*/
function prepareReviewCard(array $review): array
{
    $words    = preg_split('/\s+/u', (string)$review['author_name'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = '';

    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }

    return [
        'author'     => (string)$review['author_name'],
        'initials'   => $initials,
        'rating'     => (int)$review['rating'],
        'body'       => (string)$review['body'],
        'date_iso'   => formatUtcDateTime((string)$review['created_at'], 'Y-m-d'),
        'date_label' => formatJournalDate((string)$review['created_at']),
    ];
}
