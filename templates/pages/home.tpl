<?php
$pageTitle       = 'NORDWAY — Туристическое снаряжение для походов и путешествий';
$pageDescription = 'Интернет-магазин туристического снаряжения NORDWAY: рюкзаки, палатки, обувь, одежда и спальные системы для походов и экспедиций.';
$activities      = [
	[
		'trip_type' => 'trekking',
		'title'     => 'Треккинг',
		'desc'      => 'Маршруты на несколько дней и больше',
		'img'       => 'assets/img/home/activity-trekking.webp',
		'alt'       => 'Пеший треккинг по горной долине',
	],
	[
		'trip_type' => 'camping',
		'title'     => 'Кемпинг',
		'desc'      => 'Комфортный отдых на природе',
		'img'       => 'assets/img/home/activity-camping.webp',
		'alt'       => 'Кемпинг у лесного озера на закате',
	],
	[
		'trip_type' => 'mountain',
		'title'     => 'Горные походы',
		'desc'      => 'Высота, характер и настоящий вызов',
		'img'       => 'assets/img/home/activity-mountains.webp',
		'alt'       => 'Высокогорный снежный хребет',
	],
	[
		'trip_type' => 'roadtrip',
		'title'     => 'Автопутешествия',
		'desc'      => 'Свобода маршрута и новые горизонты',
		'img'       => 'assets/img/home/activity-overland.webp',
		'alt'       => 'Внедорожник с экспедиционным багажником в горах',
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
						<a class="activity-card" href="<?= HOST ?>planner?trip_type=<?= e($activity['trip_type']) ?>">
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

		<section class="store-section store-section--compact-top" aria-labelledby="planner-widget-heading">
			<div class="container">
				<div class="planner-widget planner-widget--photo">
					<img class="planner-widget__bg" src="<?= asset('assets/img/home/planner-banner.webp') ?>" alt="Горная долина на закате — фон планировщика экипировки" width="1280" height="420" loading="lazy">
					<div class="planner-widget__overlay" aria-hidden="true"></div>

					<div class="planner-widget__copy">
						<h2 class="planner-widget__title" id="planner-widget-heading">Большое путешествие начинается со сборов</h2>
						<p class="planner-widget__subtitle">Умный подбор экипировки под ваш маршрут, сезон и бюджет. Расскажите о планах — мы соберём оптимальный комплект с расчётом веса.</p>
					</div>

					<form class="planner-widget__form" action="<?= HOST ?>planner" method="get">
						<div class="field">
							<label class="planner-widget__field-label" for="home-trip-type">Тип путешествия</label>
							<span class="select select--with-icon">
								<svg class="select__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<path d="M3 20l7-12 4 6 3-4 4 10H3z"></path>
								</svg>
								<select class="input" id="home-trip-type" name="trip_type">
									<?php foreach ($plannerTripTypes as $tripKey => $tripLabel): ?>
										<option value="<?= e($tripKey) ?>"<?= $tripKey === $plannerDefaultTrip ? ' selected' : '' ?>><?= e($tripLabel) ?></option>
									<?php endforeach; ?>
								</select>
							</span>
						</div>

						<div class="field">
							<label class="planner-widget__field-label" for="home-season">Сезон</label>
							<span class="select select--with-icon">
								<svg class="select__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<circle cx="12" cy="12" r="4"></circle>
									<path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3"></path>
								</svg>
								<select class="input" id="home-season" name="season">
									<?php foreach ($plannerSeasons as $seasonKey => $seasonLabel): ?>
										<option value="<?= e($seasonKey) ?>"<?= $seasonKey === $plannerDefaultSeason ? ' selected' : '' ?>><?= e($seasonLabel) ?></option>
									<?php endforeach; ?>
								</select>
							</span>
						</div>

						<div class="field">
							<label class="planner-widget__field-label" for="home-duration">Длительность</label>
							<span class="select select--with-icon">
								<svg class="select__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<rect x="3" y="5" width="18" height="16" rx="2"></rect>
									<path d="M16 3v4M8 3v4M3 10h18"></path>
								</svg>
								<select class="input" id="home-duration" name="duration">
									<?php foreach ($plannerDurations as $daysValue => $daysLabel): ?>
										<option value="<?= (int)$daysValue ?>"<?= (int)$daysValue === (int)$plannerDefaultDays ? ' selected' : '' ?>><?= e($daysLabel) ?></option>
									<?php endforeach; ?>
								</select>
							</span>
						</div>

						<div class="field">
							<label class="planner-widget__field-label" for="home-budget">Бюджет</label>
							<span class="select select--with-icon">
								<svg class="select__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<rect x="2" y="6" width="20" height="12" rx="2"></rect>
									<circle cx="12" cy="12" r="2.5"></circle>
								</svg>
								<select class="input" id="home-budget" name="budget">
									<?php foreach ($plannerBudgets as $budgetValue => $budgetLabel): ?>
										<option value="<?= (int)$budgetValue ?>"<?= (int)$budgetValue === (int)$plannerDefaultBudget ? ' selected' : '' ?>><?= e($budgetLabel) ?></option>
									<?php endforeach; ?>
								</select>
							</span>
						</div>

						<button class="btn btn--primary btn--lg planner-widget__submit" type="submit">
							<span>Собрать экипировку</span>
							<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="M5 12h14M13 6l6 6-6 6"></path>
							</svg>
						</button>
					</form>
				</div>
			</div>
		</section>

		<?php if (!empty($homeKits)): ?>
			<section class="store-section store-section--compact-top" id="expert-kits" aria-labelledby="kits-heading">
				<div class="container">
					<div class="store-section__head">
						<h2 class="store-section__title" id="kits-heading">Собрано для приключений</h2>
					</div>

					<div class="home-kits<?= count($homeKits) >= 3 ? ' home-kits--three' : '' ?>">
						<?php foreach ($homeKits as $kitCard): ?>
							<article class="expert-kit-card">
								<div class="expert-kit-card__content">
									<span class="expert-kit-card__label"><?= e($kitCard['duration_label']) ?></span>
									<h3 class="expert-kit-card__title">
										<a class="expert-kit-card__title-link" href="<?= e($kitCard['planner_url']) ?>"><?= e($kitCard['title']) ?></a>
									</h3>
									<?php if ($kitCard['description'] !== ''): ?>
										<p class="expert-kit-card__desc"><?= e($kitCard['description']) ?></p>
									<?php endif; ?>
									<div class="expert-kit-card__footer">
										<div class="expert-kit-card__meta">
											<span class="expert-kit-card__price"><?= e(formatPrice((int)$kitCard['total_price'])) ?></span>
											<?php if ($kitCard['weight_label'] !== ''): ?>
												<span class="expert-kit-card__weight">Вес <?= e($kitCard['weight_label']) ?></span>
											<?php endif; ?>
											<span class="expert-kit-card__weight"><?= e($kitCard['items_label']) ?></span>
										</div>
										<a class="btn btn--circle-arrow expert-kit-card__arrow" href="<?= e($kitCard['planner_url']) ?>" aria-label="Открыть комплект «<?= e($kitCard['title']) ?>» в планировщике">
											<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
												<path d="M5 12h14M13 6l6 6-6 6"></path>
											</svg>
										</a>
									</div>
								</div>
								<div class="expert-kit-card__visual expert-kit-card__visual--photo">
									<?php if ($kitCard['cover'] !== null): ?>
										<?php
										$image         = $kitCard['cover'];
										$imageAlt      = 'Готовый комплект «' . $kitCard['title'] . '»';
										$imageClass    = '';
										$imageSizes    = '(min-width: 1025px) 400px, (min-width: 640px) 48vw, 96vw';
										$imagePriority = false;
										include ROOT . 'templates/components/responsive-image.tpl';
										?>
									<?php else: ?>
										<span><?= e($kitCard['title']) ?></span>
									<?php endif; ?>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if (!empty($journalPosts)): ?>
			<section class="store-section store-section--compact-top" id="journal" aria-labelledby="journal-heading">
				<div class="container">
					<div class="store-section__head">
						<h2 class="store-section__title" id="journal-heading">Истории за горизонтом</h2>
						<a class="store-section__link" href="<?= HOST ?>journal">
							<span>Все статьи</span>
							<svg class="store-section__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
						</a>
					</div>

					<div class="home-journal">
						<?php foreach ($journalPosts as $card): ?>
							<?php $cardHeadingTag = 'h3'; ?>
							<?php include ROOT . 'templates/components/journal-card.tpl'; ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
