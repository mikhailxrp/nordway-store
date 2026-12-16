/*
Сайдбар страниц дизайн-системы:
— добавляет .ds-sidebar--collapsible (без JS меню остаётся открытым);
— раскрывает/сворачивает панель на узком экране (<900px) и закрывает после выбора ссылки;
— подсвечивает текущий видимый раздел при прокрутке через IntersectionObserver.
*/

export function initDsSidebar() {
	const sidebar = document.getElementById('ds-sidebar');
	if (!sidebar) {
		return;
	}

	sidebar.classList.add('ds-sidebar--collapsible');

	const toggle = sidebar.querySelector('[data-ds-sidebar-toggle]');
	const panel = sidebar.querySelector('#ds-sidebar-panel');
	const subLinks = Array.from(sidebar.querySelectorAll('a[href^="#"]'));

	if (toggle && panel) {
		toggle.addEventListener('click', () => {
			const isOpen = sidebar.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', String(isOpen));
		});

		panel.addEventListener('click', (event) => {
			if (event.target.closest('a')) {
				closeSidebar(sidebar, toggle);
			}
		});

		document.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
				closeSidebar(sidebar, toggle);
				toggle.focus();
			}
		});
	}

	if (subLinks.length) {
		initScrollSpy(subLinks);
	}
}

function closeSidebar(sidebar, toggle) {
	sidebar.classList.remove('is-open');
	if (toggle) {
		toggle.setAttribute('aria-expanded', 'false');
	}
}

function initScrollSpy(links) {
	const linkMap = new Map();
	const sections = [];

	links.forEach((link) => {
		const id = link.getAttribute('href').slice(1);
		const section = document.getElementById(id);
		if (section) {
			linkMap.set(section, link);
			sections.push(section);
		}
	});

	if (!sections.length) {
		return;
	}

	setActiveLink(links, links[0]);

	const observer = new IntersectionObserver(
		(entries) => {
			const visible = entries
				.filter((entry) => entry.isIntersecting)
				.sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

			if (visible.length) {
				const targetLink = linkMap.get(visible[0].target);
				if (targetLink) {
					setActiveLink(links, targetLink);
				}
			}
		},
		{
			rootMargin: '-15% 0px -70% 0px',
			threshold: 0,
		}
	);

	sections.forEach((section) => observer.observe(section));
}

function setActiveLink(links, activeLink) {
	links.forEach((link) => {
		const isActive = link === activeLink;
		link.classList.toggle('ds-sidebar__link--active', isActive);
		if (isActive) {
			link.setAttribute('aria-current', 'true');
		} else {
			link.removeAttribute('aria-current');
		}
	});
}
