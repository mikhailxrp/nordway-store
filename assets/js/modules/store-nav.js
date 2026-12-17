/*
Навигация витрины NORDWAY:
— скрытие верхней полосы доставки ([data-bar-close]);
— выпадающие меню в шапке ([data-dropdown-toggle]);
— панель быстрого поиска ([data-search-toggle]);
— мобильное меню-drawer ([data-mobile-nav-open] / [data-mobile-nav-close]).
*/

export function initStoreNav() {
	initAnnouncementBar();
	const closeDropdowns = initNavDropdowns();
	const closeSearch = initSearchPanel(closeDropdowns);

	if (closeDropdowns && closeSearch) {
		document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => {
			btn.addEventListener('click', () => {
				closeSearch();
			});
		});
	}

	initMobileNav();
}

function initAnnouncementBar() {
	const closeBtn = document.querySelector('[data-bar-close]');
	if (!closeBtn) {
		return;
	}

	closeBtn.addEventListener('click', () => {
		const bar = closeBtn.closest('[data-announcement-bar]');
		if (bar) {
			bar.setAttribute('hidden', '');
			document.documentElement.classList.add('is-bar-hidden');
			try {
				sessionStorage.setItem('announcementBarHidden', '1');
			} catch (error) {
				// Приватный режим — просто не запоминаем выбор.
			}
		}
	});
}

function initNavDropdowns() {
	const triggers = Array.from(document.querySelectorAll('[data-dropdown-toggle]'));
	if (!triggers.length) {
		return null;
	}

	const closeAll = (restoreFocus = false) => {
		triggers.forEach((btn) => {
			const wasExpanded = btn.getAttribute('aria-expanded') === 'true';
			const item = btn.closest('[data-dropdown]');
			const focusInside = item && item.contains(document.activeElement);

			btn.setAttribute('aria-expanded', 'false');
			const menu = document.getElementById(btn.getAttribute('aria-controls') || '');
			if (menu) {
				menu.setAttribute('hidden', '');
			}

			if (restoreFocus && wasExpanded && focusInside) {
				btn.focus();
			}
		});
	};

	triggers.forEach((btn) => {
		btn.addEventListener('click', (event) => {
			event.stopPropagation();
			const isExpanded = btn.getAttribute('aria-expanded') === 'true';
			closeAll();

			if (!isExpanded) {
				btn.setAttribute('aria-expanded', 'true');
				const menu = document.getElementById(btn.getAttribute('aria-controls') || '');
				if (menu) {
					menu.removeAttribute('hidden');
				}
			}
		});
	});

	document.addEventListener('click', (event) => {
		if (!event.target.closest('[data-dropdown]')) {
			closeAll();
		}
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape') {
			closeAll(true);
		}
	});

	return closeAll;
}

function initSearchPanel(onOpen) {
	const toggle = document.querySelector('[data-search-toggle]');
	const panel = document.querySelector('[data-search-panel]');
	if (!toggle || !panel) {
		return null;
	}

	const input = panel.querySelector('input[type="search"]');
	const closeBtn = panel.querySelector('[data-search-close]');

	const setOpen = (isOpen) => {
		toggle.setAttribute('aria-expanded', String(isOpen));
		if (isOpen) {
			if (typeof onOpen === 'function') {
				onOpen();
			}
			panel.removeAttribute('hidden');
			if (input) {
				input.focus();
			}
		} else {
			panel.setAttribute('hidden', '');
		}
	};

	toggle.addEventListener('click', () => {
		const isOpen = toggle.getAttribute('aria-expanded') === 'true';
		setOpen(!isOpen);
	});

	if (closeBtn) {
		closeBtn.addEventListener('click', () => {
			setOpen(false);
			toggle.focus();
		});
	}

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && !panel.hasAttribute('hidden')) {
			setOpen(false);
			toggle.focus();
		}
	});

	return () => {
		if (!panel.hasAttribute('hidden')) {
			setOpen(false);
		}
	};
}

const DRAWER_TRANSITION_MS = 340;

function initMobileNav() {
	const openBtn = document.querySelector('[data-mobile-nav-open]');
	const drawer = document.querySelector('[data-mobile-nav]');
	if (!openBtn || !drawer) {
		return;
	}

	const closeButtons = drawer.querySelectorAll('[data-mobile-nav-close]');
	let closeTimer = null;

	const cancelCloseTimer = () => {
		if (closeTimer) {
			window.clearTimeout(closeTimer);
			closeTimer = null;
		}
	};

	const openDrawer = () => {
		cancelCloseTimer();
		drawer.removeAttribute('hidden');
		void drawer.offsetHeight;
		drawer.classList.add('is-open');
		openBtn.setAttribute('aria-expanded', 'true');
		const firstClose = drawer.querySelector('[data-mobile-nav-close]');
		if (firstClose) {
			firstClose.focus();
		}
	};

	const closeDrawer = () => {
		cancelCloseTimer();
		drawer.classList.remove('is-open');
		openBtn.setAttribute('aria-expanded', 'false');

		const finishClose = () => {
			drawer.setAttribute('hidden', '');
			closeTimer = null;
		};

		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			finishClose();
		} else {
			closeTimer = window.setTimeout(finishClose, DRAWER_TRANSITION_MS);
		}

		openBtn.focus();
	};

	openBtn.addEventListener('click', openDrawer);

	closeButtons.forEach((btn) => {
		btn.addEventListener('click', closeDrawer);
	});

	drawer.addEventListener('click', (event) => {
		if (event.target === drawer) {
			closeDrawer();
		}
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
			closeDrawer();
		}
	});
}
