<?php
$pageTitle       = $article['title'] . ' — Журнал NORDWAY';
$pageDescription = (string)$article['excerpt'] !== '' ? (string)$article['excerpt'] : 'Статья журнала NORDWAY.';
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
						<a class="breadcrumbs__link" href="<?= e(buildJournalUrl()) ?>">Журнал</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<span class="breadcrumbs__current" aria-current="page"><?= e($article['title']) ?></span>
					</li>
				</ol>
			</nav>

			<article class="store-section store-section--compact-top article" aria-labelledby="article-heading">
				<header class="article-head">
					<div class="article-head__meta">
						<?php if ($article['rubric_label'] !== ''): ?>
							<a class="badge <?= e($article['rubric_badge']) ?> article-head__rubric" href="<?= e(buildJournalUrl((string)$article['rubric'])) ?>">
								<?= e($article['rubric_label']) ?>
							</a>
						<?php endif; ?>
						<span class="article-head__meta-text">
							<time datetime="<?= e($article['date_iso']) ?>"><?= e($article['date_label']) ?></time>
							· <?= (int)$article['read_minutes'] ?> мин чтения
						</span>
					</div>
					<h1 class="article-head__title" id="article-heading"><?= e($article['title']) ?></h1>
					<?php if ((string)$article['excerpt'] !== ''): ?>
						<p class="article-head__lead"><?= e($article['excerpt']) ?></p>
					<?php endif; ?>
				</header>

				<?php if ($article['cover'] !== null): ?>
					<figure class="article-cover">
						<?php
						$image         = $article['cover'];
						$imageAlt      = $article['title'];
						$imageClass    = 'article-cover__img';
						$imageSizes    = '(min-width: 1280px) 1232px, 96vw';
						$imagePriority = true;
						include ROOT . 'templates/components/responsive-image.tpl';
						?>
					</figure>
				<?php endif; ?>

				<div class="article-layout">
					<div class="article-body">
						<?= $articleHtml /* renderArticleText(): текст экранирован до разбора */ ?>

						<a class="article-body__back" href="<?= e(buildJournalUrl()) ?>">
							<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5M11 18l-6-6 6-6"></path></svg>
							Все статьи журнала
						</a>
					</div>

					<aside class="article-gear" aria-labelledby="article-gear-heading">
						<h2 class="article-gear__title" id="article-gear-heading">Снаряжение из статьи</h2>

						<?php if ($products !== []): ?>
							<ul class="article-gear__list">
								<?php foreach ($products as $product): ?>
									<li class="article-gear__item">
										<span class="article-gear__thumb">
											<?php if ($product['cover'] !== null): ?>
												<?php
												$image         = $product['cover'];
												$imageAlt      = '';
												$imageClass    = 'article-gear__img';
												$imageSizes    = '64px';
												$imagePriority = false;
												include ROOT . 'templates/components/responsive-image.tpl';
												?>
											<?php endif; ?>
										</span>
										<span class="article-gear__info">
											<a class="article-gear__name" href="<?= e($product['url']) ?>"><?= e($product['name']) ?></a>
											<span class="article-gear__meta"><?= e($product['category_name']) ?></span>
										</span>
										<span class="article-gear__price"><?= !empty($product['has_variants']) ? 'от ' : '' ?><?= e(formatPrice((int)$product['price'])) ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else: ?>
							<p class="article-gear__empty">К этой статье товары пока не подобраны — загляните в каталог.</p>
						<?php endif; ?>

						<div class="article-gear__planner">
							<p class="article-gear__planner-text">
								<?php if ($tripLabel !== ''): ?>
									Соберите полный комплект для похода «<?= e(mb_strtolower($tripLabel)) ?>»: планировщик подскажет, чего не хватает.
								<?php else: ?>
									Соберите полный комплект: планировщик подскажет, чего не хватает.
								<?php endif; ?>
							</p>
							<a class="btn btn--primary btn--full" href="<?= e($plannerUrl) ?>">Собрать комплект</a>
							<a class="btn btn--ghost btn--full" href="<?= HOST ?>catalog">Перейти в каталог</a>
						</div>
					</aside>
				</div>

				<?php if ($articleKit !== null): ?>
					<section class="article-kit" aria-labelledby="article-kit-heading">
						<div class="article-kit__main">
							<div class="article-kit__head">
								<p class="article-kit__caption" id="article-kit-heading">Готовый комплект по этому маршруту</p>
								<div class="article-kit__title-row">
									<h2 class="article-kit__title"><?= e($articleKit['title']) ?></h2>
									<?php if ($articleKit['badge'] !== ''): ?>
										<span class="badge badge--accent"><?= e($articleKit['badge']) ?></span>
									<?php endif; ?>
								</div>
								<?php if ($articleKit['description'] !== ''): ?>
									<p class="article-kit__desc"><?= e($articleKit['description']) ?></p>
								<?php endif; ?>
							</div>

							<div class="article-kit__params" aria-label="Параметры комплекта">
								<?php foreach ($articleKit['chips'] as $chip): ?>
									<span class="badge badge--md"><?= e($chip) ?></span>
								<?php endforeach; ?>
							</div>

							<?php if (!empty($articleKit['products'])): ?>
								<ul class="article-kit__thumbs" aria-label="Товары в комплекте">
									<?php foreach ($articleKit['products'] as $kitItem): ?>
										<li class="article-kit__thumb-item">
											<a class="article-kit__thumb-link" href="<?= e($kitItem['url']) ?>" title="<?= e($kitItem['name']) ?>">
												<?php if ($kitItem['thumb'] !== null): ?>
													<?php
													$image         = $kitItem['thumb'];
													$imageAlt      = $kitItem['name'];
													$imageClass    = 'article-kit__thumb-img';
													$imageSizes    = '60px';
													$imagePriority = false;
													include ROOT . 'templates/components/responsive-image.tpl';
													?>
												<?php else: ?>
													<span class="article-kit__thumb-fallback"><?= e(mb_substr($kitItem['name'], 0, 1)) ?></span>
												<?php endif; ?>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>

						<div class="article-kit__side">
							<div class="article-kit__metrics">
								<div class="article-kit__price"><?= e(formatPrice((int)$articleKit['total_price'])) ?></div>
								<div class="article-kit__meta">
									<span><?= e($articleKit['items_label']) ?></span>
									<?php if ($articleKit['weight_label'] !== ''): ?>
										<span>Общий вес <?= e($articleKit['weight_label']) ?></span>
									<?php endif; ?>
								</div>
							</div>

							<div class="article-kit__actions">
								<form class="article-kit__cart-form" method="post" action="<?= HOST ?>cart/add-kit">
									<?= csrfField() ?>
									<input type="hidden" name="return_to" value="/journal/<?= e((string)$article['slug']) ?>">
									<?php foreach ($articleKit['product_ids'] as $kitProductId): ?>
										<input type="hidden" name="product_id[]" value="<?= (int)$kitProductId ?>">
									<?php endforeach; ?>
									<button class="btn btn--primary btn--full" type="submit">Добавить комплект в корзину</button>
								</form>
								<a class="btn btn--secondary btn--full" href="<?= e($articleKit['planner_url']) ?>">Открыть в планировщике</a>
							</div>
						</div>
					</section>
				<?php endif; ?>
			</article>

			<?php if ($relatedPosts !== []): ?>
				<section class="store-section store-section--compact-top article-more" aria-labelledby="article-more-heading">
					<div class="store-section__head">
						<h2 class="store-section__title" id="article-more-heading">Читайте также</h2>
						<a class="store-section__link" href="<?= e(buildJournalUrl()) ?>">
							<span>Все статьи</span>
							<svg class="store-section__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
						</a>
					</div>
					<div class="home-journal">
						<?php foreach ($relatedPosts as $card): ?>
							<?php $cardHeadingTag = 'h3'; ?>
							<?php include ROOT . 'templates/components/journal-card.tpl'; ?>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
