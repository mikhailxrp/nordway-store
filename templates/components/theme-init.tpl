<script>
	// Тема и состояние полосы доставки ставятся синхронно на <html> до первой отрисовки —
	// иначе при переходе между страницами мелькает светлый фон или прыгает шапка.
	(function () {
		try {
			var stored = localStorage.getItem('theme');
			var dark = stored !== null
				? stored === 'dark'
				: window.matchMedia('(prefers-color-scheme: dark)').matches;
			if (dark) document.documentElement.classList.add('dark-mode');
			if (sessionStorage.getItem('announcementBarHidden') === '1') {
				document.documentElement.classList.add('is-bar-hidden');
			}
		} catch (e) {}
	})();
</script>
