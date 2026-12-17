<?php
$pageTitle       = 'NORDWAY — Туристическое снаряжение для походов и путешествий';
$pageDescription = 'Интернет-магазин туристического снаряжения NORDWAY: рюкзаки, палатки, обувь, одежда и спальные системы для походов и экспедиций.';
$activities      = [
	[
		'title' => 'Треккинг',
		'desc'  => 'Маршруты на несколько дней и больше',
		'img'   => 'assets/img/home/activity-trekking.webp',
		'alt'   => 'Пеший треккинг по горной долине',
	],
	[
		'title' => 'Кемпинг',
		'desc'  => 'Комфортный отдых на природе',
		'img'   => 'assets/img/home/activity-camping.webp',
		'alt'   => 'Кемпинг у лесного озера на закате',
	],
	[
		'title' => 'Горные походы',
		'desc'  => 'Высота, характер и настоящий вызов',
		'img'   => 'assets/img/home/activity-mountains.webp',
		'alt'   => 'Высокогорный снежный хребет',
	],
	[
		'title' => 'Автопутешествия',
		'desc'  => 'Свобода маршрута и новые горизонты',
		'img'   => 'assets/img/home/activity-overland.webp',
		'alt'   => 'Внедорожник с экспедиционным багажником в горах',
	],
];
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/partials/header.tpl'; ?>

	<main class="page">
		<section class="home-hero" aria-label="Главный баннер" data-hero-slider>
			<div class="home-hero__slides">
				<div class="home-hero__slide is-active" data-hero-slide aria-hidden="false">
					<img class="home-hero__img" src="<?= asset('assets/img/home/hero-main.webp') ?>" alt="Турист с походным рюкзаком NORDWAY смотрит на горную долину на рассвете" width="1440" height="620" loading="eager">
					<div class="home-hero__overlay" aria-hidden="true"></div>
					<div class="container">
						<div class="home-hero__content">
							<h1 class="home-hero__title">Туда, где заканчиваются дороги</h1>
							<p class="home-hero__subtitle">Снаряжение для первых походов и больших экспедиций — чтобы вы могли отправляться дальше, выше и свободнее.</p>
							<div class="home-hero__actions">
								<a class="btn btn--primary btn--lg" href="<?= HOST ?>catalog">
									<span>Выбрать снаряжение</span>
									<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
										<path d="M5 12h14M13 6l6 6-6 6"></path>
									</svg>
								</a>
							</div>
						</div>
					</div>
				</div>

				<div class="home-hero__slide" data-hero-slide aria-hidden="true" inert>
					<img class="home-hero__img" src="<?= asset('assets/img/home/hero-camp.webp') ?>" alt="Палатка с тёплым светом в вечернем горном лагере" width="1440" height="620" loading="eager">
					<div class="home-hero__overlay" aria-hidden="true"></div>
					<div class="container">
						<div class="home-hero__content">
							<h2 class="home-hero__title">Лагерь, который держит любую погоду</h2>
							<p class="home-hero__subtitle">Трёхсезонные и экспедиционные палатки, утеплённые спальники и лёгкие коврики — собраны и проверены на маршрутах.</p>
							<div class="home-hero__actions">
								<a class="btn btn--primary btn--lg" href="<?= HOST ?>catalog">
									<span>Выбрать снаряжение</span>
									<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
										<path d="M5 12h14M13 6l6 6-6 6"></path>
									</svg>
								</a>
							</div>
						</div>
					</div>
				</div>

				<div class="home-hero__slide" data-hero-slide aria-hidden="true" inert>
					<img class="home-hero__img" src="<?= asset('assets/img/home/hero-trail.webp') ?>" alt="Горная тропа для многодневного треккинга в ясный день" width="1440" height="620" loading="eager">
					<div class="home-hero__overlay" aria-hidden="true"></div>
					<div class="container">
						<div class="home-hero__content">
							<h2 class="home-hero__title">Точный вес и надёжность на каждом километре</h2>
							<p class="home-hero__subtitle">Рюкзаки, мембранная одежда и треккинговая обувь с честными характеристиками веса, объёма и водозащиты в карточке каждого товара.</p>
							<div class="home-hero__actions">
								<a class="btn btn--primary btn--lg" href="<?= HOST ?>catalog">
									<span>Перейти в каталог</span>
									<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
										<path d="M5 12h14M13 6l6 6-6 6"></path>
									</svg>
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="home-hero__dots" role="tablist" aria-label="Слайды главного баннера">
				<button class="home-hero__dot" type="button" role="tab" aria-selected="true" aria-label="Слайд 1: Туда, где заканчиваются дороги" data-hero-dot>
					<span class="home-hero__dot-pill"></span>
				</button>
				<button class="home-hero__dot" type="button" role="tab" aria-selected="false" tabindex="-1" aria-label="Слайд 2: Лагерь, который держит любую погоду" data-hero-dot>
					<span class="home-hero__dot-pill"></span>
				</button>
				<button class="home-hero__dot" type="button" role="tab" aria-selected="false" tabindex="-1" aria-label="Слайд 3: Точный вес и надёжность на каждом километре" data-hero-dot>
					<span class="home-hero__dot-pill"></span>
				</button>
			</div>
		</section>

		<?php if (!empty($categories)): ?>
			<section class="store-section" aria-labelledby="categories-heading">
				<div class="container">
					<div class="store-section__head">
						<h2 class="store-section__title" id="categories-heading">Всё, что нужно в пути</h2>
						<a class="store-section__link" href="<?= HOST ?>catalog">
							<span>Весь каталог</span>
							<svg class="store-section__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="M5 12h14M13 6l6 6-6 6"></path>
							</svg>
						</a>
					</div>

					<div class="home-categories">
						<?php foreach ($categories as $category): ?>
							<a class="category-card" href="<?= HOST ?>catalog/<?= e($category['slug']) ?>">
								<?php if ($category['cover'] !== null): ?>
									<?php
									$image         = $category['cover'];
									$imageAlt      = $category['name'];
									$imageClass    = 'category-card__img';
									$imageSizes    = '(min-width: 961px) 400px, (min-width: 540px) 48vw, 96vw';
									$imagePriority = false;
									include ROOT . 'templates/components/responsive-image.tpl';
									?>
								<?php else: ?>
									<div class="category-card__bg category-card__bg--packs" aria-hidden="true"></div>
								<?php endif; ?>
								<div class="category-card__overlay" aria-hidden="true"></div>
								<div class="category-card__content">
									<h3 class="category-card__title"><?= e($category['name']) ?></h3>
									<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
										<path d="M5 12h14M13 6l6 6-6 6"></path>
									</svg>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="store-section<?= !empty($categories) ? ' store-section--compact-top' : '' ?>" id="activities" aria-labelledby="activities-heading">
			<div class="container">
				<div class="store-section__head">
					<h2 class="store-section__title" id="activities-heading">Куда отправимся?</h2>
				</div>

				<div class="home-activities">
					<?php foreach ($activities as $activity): ?>
						<a class="activity-card" href="<?= HOST ?>catalog">
							<img class="activity-card__img" src="<?= asset($activity['img']) ?>" alt="<?= e($activity['alt']) ?>" width="320" height="380" loading="lazy">
							<div class="activity-card__overlay" aria-hidden="true"></div>
							<div class="activity-card__footer">
								<div>
									<h3 class="activity-card__title"><?= e($activity['title']) ?></h3>
									<p class="activity-card__desc"><?= e($activity['desc']) ?></p>
								</div>
								<span class="btn btn--circle-arrow" aria-hidden="true">
									<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path d="M5 12h14M13 6l6 6-6 6"></path>
									</svg>
								</span>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php if (!empty($featuredProducts)): ?>
			<section class="store-section store-section--compact-top" aria-labelledby="bestsellers-heading">
				<div class="container">
					<div class="store-section__head">
						<h2 class="store-section__title" id="bestsellers-heading">Готовы к испытаниям</h2>
						<a class="store-section__link" href="<?= HOST ?>catalog">
							<span>Все бестселлеры</span>
							<svg class="store-section__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="M5 12h14M13 6l6 6-6 6"></path>
							</svg>
						</a>
					</div>

					<div class="products-grid">
						<?php
						$cardHeadingTag = 'h3';
						foreach ($featuredProducts as $product):
							$cardPriority = false;
							include ROOT . 'templates/components/product-card.tpl';
						endforeach;
						unset($cardHeadingTag);
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
