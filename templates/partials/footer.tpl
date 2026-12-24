<?php
$footerCategories   = getStoreNavCategories();
$footerHasKits      = hasStoreAvailableKits();
$footerAccountUrl   = (isLoggedIn() && !isAdmin()) ? HOST . 'account' : HOST . 'login';
$footerAccountLabel = (isLoggedIn() && !isAdmin()) ? 'Личный кабинет' : 'Вход';
?>
<footer class="store-footer store-footer--page">
	<div class="container">
		<div class="store-footer__grid">
			<div class="store-footer__brand">
				<a class="brand-logo brand-logo--inverse" href="<?= HOST ?>">
					<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" aria-hidden="true" focusable="false">
						<path d="M2 21L11 5l6 9 4-6 9 13" stroke="#F5F3EE" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
						<path d="M8.5 9.5L11 5l3 4.5" stroke="#D87936" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
					</svg>
					<span>NORDWAY</span>
				</a>
				<p class="store-footer__tagline">Снаряжение для путешествий, походов и жизни на природе.</p>
			</div>

			<div>
				<h2 class="store-footer__col-title">Каталог</h2>
				<ul class="store-footer__list">
					<?php if (!empty($footerCategories)): ?>
						<?php foreach ($footerCategories as $footerCategory): ?>
							<li>
								<a class="store-footer__link" href="<?= HOST ?>catalog/<?= e((string)$footerCategory['slug']) ?>">
									<?= e((string)$footerCategory['name']) ?>
								</a>
							</li>
						<?php endforeach; ?>
					<?php else: ?>
						<li><a class="store-footer__link" href="<?= HOST ?>catalog">Весь каталог</a></li>
					<?php endif; ?>
				</ul>
			</div>

			<div>
				<h2 class="store-footer__col-title">Экипировка</h2>
				<ul class="store-footer__list">
					<li><a class="store-footer__link" href="<?= HOST ?>planner">Подбор экипировки</a></li>
					<?php if ($footerHasKits): ?>
						<li><a class="store-footer__link" href="<?= HOST ?>#expert-kits">Готовые комплекты</a></li>
					<?php endif; ?>
					<li><a class="store-footer__link" href="<?= HOST ?>compare">Сравнение товаров</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>catalog?sort=new">Новинки</a></li>
				</ul>
			</div>

			<div>
				<h2 class="store-footer__col-title">Журнал</h2>
				<ul class="store-footer__list">
					<li><a class="store-footer__link" href="<?= HOST ?>journal?rubric=routes">Маршруты</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>journal?rubric=tips">Советы</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>journal?rubric=gear">Снаряжение</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>journal">Все статьи</a></li>
				</ul>
			</div>

			<div>
				<h2 class="store-footer__col-title">Покупателям</h2>
				<ul class="store-footer__list">
					<li><a class="store-footer__link" href="<?= e($footerAccountUrl) ?>"><?= e($footerAccountLabel) ?></a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>favorites">Избранное</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>cart">Корзина</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>pages/delivery">Доставка и оплата</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?>pages/warranty">Гарантия и возврат</a></li>
				</ul>
			</div>

			<div>
				<h2 class="store-footer__col-title">О компании</h2>
				<ul class="store-footer__list">
					<li><a class="store-footer__link" href="<?= HOST ?>pages/about">О NORDWAY</a></li>
				</ul>
			</div>
		</div>

		<div class="store-footer__bottom">
			<span>© <?= date('Y') ?> NORDWAY. Все права защищены.</span>
			<div class="store-footer__legal">
				<a class="store-footer__link" href="<?= HOST ?>pages/privacy-policy">Политика конфиденциальности</a>
				<a class="store-footer__link" href="<?= HOST ?>pages/terms-of-use">Пользовательское соглашение</a>
			</div>
		</div>
	</div>
</footer>

<script type="module" src="<?= asset('assets/js/main.js') ?>"></script>
