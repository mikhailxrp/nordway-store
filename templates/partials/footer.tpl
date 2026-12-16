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
					<li><a class="store-footer__link" href="<?= HOST ?>catalog">Весь каталог</a></li>
				</ul>
			</div>

			<div>
				<h2 class="store-footer__col-title">Магазин</h2>
				<ul class="store-footer__list">
					<li><a class="store-footer__link" href="<?= HOST ?>">Главная</a></li>
					<li><a class="store-footer__link" href="<?= HOST ?><?= isAdmin() ? 'admin' : 'login' ?>">Панель управления</a></li>
				</ul>
			</div>
		</div>

		<div class="store-footer__bottom">
			<span>© <?= date('Y') ?> NORDWAY. Все права защищены.</span>
		</div>
	</div>
</footer>

<script type="module" src="<?= asset('assets/js/main.js') ?>"></script>
