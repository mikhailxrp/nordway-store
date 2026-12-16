<?php if (isAdmin()): ?>
	</div>
</div>
<?php else: ?>
<footer class="site-footer">
	<div class="site-footer__inner">
		<p class="site-footer__copy">© <?= date('Y') ?> NORDWAY</p>
	</div>
</footer>
<?php endif; ?>

<script type="module" src="<?= asset('assets/js/main.js') ?>"></script>
