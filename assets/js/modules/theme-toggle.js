/*
Переключение светлой и тёмной темы.

Класс .dark-mode живёт на <html> — его синхронно ставит скрипт
в <head> (templates/components/theme-init.tpl) до первой отрисовки.
Здесь только реакция на клик и запись выбора в localStorage.
Поддерживаются все кнопки [data-theme-toggle] (шапка и мобильное меню).
*/

export function initThemeToggle() {
	const toggles = document.querySelectorAll('[data-theme-toggle]');

	if (!toggles.length) {
		return;
	}

	toggles.forEach((toggle) => {
		toggle.addEventListener('click', () => {
			const isDark = document.documentElement.classList.toggle('dark-mode');

			try {
				localStorage.setItem('theme', isDark ? 'dark' : 'light');
			} catch (error) {
				// Приватный режим — просто не запоминаем выбор.
			}
		});
	});
}
