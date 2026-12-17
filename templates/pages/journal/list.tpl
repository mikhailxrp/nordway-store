<?php
$activeLabel     = $activeRubric !== null ? (string)$rubrics[$activeRubric] : '';
$pageTitle       = ($activeLabel !== '' ? $activeLabel . ' — ' : '') . 'Журнал NORDWAY';
$pageDescription = 'Журнал NORDWAY: короткие статьи о маршрутах, советы для похода и снаряжение, которое стоит взять с собой.';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/partials/header.tpl'; ?>

	<main class="page">
		<div class="container">
			<nav class="page-breadcrumbs" aria-label="Хлебные крошки">
				<ol class="breadcrumbs__list">
					<li class="breadcrumbs__item">
						<a class="breadcrumbs__link" href="<?= HOST ?>">Главная</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<span class="breadcrumbs__current" aria-current="page">Журнал</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top journal-page" aria-labelledby="journal-heading">
				<header class="journal-hero">
					<div class="journal-hero__copy">
						<h1 class="journal-hero__title" id="journal-heading">Журнал NORDWAY</h1>
						<p class="journal-hero__lead">Маршруты, советы и снаряжение — коротко и по делу. Читайте перед сборами, а нужные вещи берите прямо из статьи.</p>
					</div>

					<nav class="journal-rubrics" aria-label="Рубрики журнала">
						<a class="chip<?= $activeRubric === null ? ' chip--active' : '' ?>" href="<?= e(buildJournalUrl()) ?>"<?= $activeRubric === null ? ' aria-current="page"' : '' ?>>
							<span>Все статьи</span>
							<span class="journal-rubrics__count"><?= (int)$totalCount ?></span>
						</a>
						<?php foreach ($rubrics as $rubricKey => $rubricLabel): ?>
							<?php $isActiveRubric = $activeRubric === $rubricKey; ?>
							<a class="chip<?= $isActiveRubric ? ' chip--active' : '' ?>" href="<?= e(buildJournalUrl($rubricKey)) ?>"<?= $isActiveRubric ? ' aria-current="page"' : '' ?>>
								<span><?= e($rubricLabel) ?></span>
								<span class="journal-rubrics__count"><?= (int)($rubricCounts[$rubricKey] ?? 0) ?></span>
							</a>
						<?php endforeach; ?>
					</nav>
				</header>

				<?php if ($leadPost === null): ?>
					<div class="catalog-empty journal-empty">
						<h2 class="catalog-empty__title">
							<?= $activeLabel !== '' ? 'В рубрике «' . e($activeLabel) . '» пока нет статей' : 'Статей пока нет' ?>
						</h2>
						<p class="catalog-empty__desc">Загляните в другие рубрики или соберите снаряжение в планировщике.</p>
						<a class="btn btn--primary" href="<?= e(buildJournalUrl()) ?>">Все статьи</a>
					</div>
				<?php else: ?>
					<article class="journal-lead">
						<div class="journal-lead__media">
							<?php if ($leadPost['cover'] !== null): ?>
								<?php
								$image         = $leadPost['cover'];
								$imageAlt      = '';
								$imageClass    = 'journal-lead__img';
								$imageSizes    = '(min-width: 1024px) 720px, 92vw';
								$imagePriority = true;
								include ROOT . 'templates/components/responsive-image.tpl';
								?>
							<?php endif; ?>
						</div>
						<div class="journal-lead__body">
							<div class="journal-lead__meta">
								<span class="badge <?= e($leadPost['rubric_badge']) ?>"><?= e($leadPost['rubric_label']) ?></span>
								<span class="journal-lead__meta-text">
									<time datetime="<?= e($leadPost['date_iso']) ?>"><?= e($leadPost['date_label']) ?></time>
									· <?= (int)$leadPost['read_minutes'] ?> мин чтения
								</span>
							</div>
							<h2 class="journal-lead__title">
								<a class="journal-lead__link" href="<?= e($leadPost['url']) ?>"><?= e($leadPost['title']) ?></a>
							</h2>
							<?php if ((string)$leadPost['excerpt'] !== ''): ?>
								<p class="journal-lead__excerpt"><?= e($leadPost['excerpt']) ?></p>
							<?php endif; ?>
							<span class="journal-lead__more" aria-hidden="true">
								Читать статью
								<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
							</span>
						</div>
					</article>

					<?php if ($gridPosts !== []): ?>
						<div class="journal-grid">
							<?php foreach ($gridPosts as $card): ?>
								<?php include ROOT . 'templates/components/journal-card.tpl'; ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>

				<div class="catalog-planner-cta journal-page__planner">
					<div>
						<h2 class="catalog-planner-cta__title">Прочитали — пора собираться</h2>
						<p class="catalog-planner-cta__desc">Планировщик подберёт снаряжение под маршрут, сезон и бюджет и покажет вес рюкзака.</p>
					</div>
					<a class="btn btn--primary" href="<?= HOST ?>planner">Открыть планировщик</a>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
