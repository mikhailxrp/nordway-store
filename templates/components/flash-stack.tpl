<?php
/*
Плавающие flash-уведомления витрины (стили — blocks/flash-stack.css).
Ожидает $flashItems: ['success' => ?string, 'error' => ?string].
Успех закрывается сам через 5 секунд, ошибка — через 10, у обоих есть крестик.
*/
$flashVisible = array_filter(
	$flashItems ?? [],
	static fn($text): bool => is_string($text) && $text !== ''
);
?>
<?php if ($flashVisible !== []): ?>
	<div class="flash-stack" data-flash-container>
		<?php foreach ($flashVisible as $flashType => $flashText): ?>
			<?php $flashIsError = $flashType !== 'success'; ?>
			<div class="alert <?= $flashIsError ? 'alert--error' : 'alert--success' ?>"
				role="<?= $flashIsError ? 'alert' : 'status' ?>"
				data-alert
				data-alert-auto-dismiss="<?= $flashIsError ? 10000 : 5000 ?>">
				<?php if ($flashIsError): ?>
					<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="9"></circle>
						<path d="M12 8v5M12 16h.01"></path>
					</svg>
				<?php else: ?>
					<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
						<path d="M20 6L9 17l-5-5"></path>
					</svg>
				<?php endif; ?>
				<div class="alert__content"><?= e($flashText) ?></div>
				<button class="alert__close" type="button" data-alert-close aria-label="Закрыть уведомление">
					<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
						<path d="M18 6L6 18M6 6l12 12"></path>
					</svg>
				</button>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
