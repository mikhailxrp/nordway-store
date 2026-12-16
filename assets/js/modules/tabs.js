/*
Переключение табов с плавным появлением панели, поддержкой клавиатуры
(ArrowLeft, ArrowRight, Home, End) и синхронизацией ARIA-атрибутов.
*/

export function initTabs() {
	const tabGroups = document.querySelectorAll('[data-tabs]');
	if (!tabGroups.length) {
		return;
	}

	tabGroups.forEach((group) => {
		const tabs = Array.from(group.querySelectorAll('[role="tab"]'));
		if (!tabs.length) {
			return;
		}

		syncInitialPanels(group, tabs);

		tabs.forEach((tab) => {
			tab.addEventListener('click', () => activateTab(group, tabs, tab));
			tab.addEventListener('keydown', (event) => handleTabKeydown(event, group, tabs, tab));
		});
	});
}

function getPanel(group, tab) {
	const panelId = tab.getAttribute('aria-controls');
	return panelId ? group.querySelector(`#${CSS.escape(panelId)}`) : null;
}

function syncInitialPanels(group, tabs) {
	tabs.forEach((tab) => {
		const isSelected = tab.getAttribute('aria-selected') === 'true';
		const panel = getPanel(group, tab);
		if (!panel) {
			return;
		}

		panel.classList.toggle('is-active', isSelected);
		if (isSelected) {
			panel.removeAttribute('hidden');
		} else {
			panel.setAttribute('hidden', '');
		}
	});
}

function activateTab(group, tabs, selectedTab) {
	if (selectedTab.getAttribute('aria-selected') === 'true') {
		return;
	}

	tabs.forEach((tab) => {
		const isSelected = tab === selectedTab;
		tab.setAttribute('aria-selected', String(isSelected));
		tab.tabIndex = isSelected ? 0 : -1;

		const panel = getPanel(group, tab);
		if (!panel) {
			return;
		}

		if (isSelected) {
			panel.classList.remove('is-active');
			panel.removeAttribute('hidden');
			void panel.offsetHeight;
			panel.classList.add('is-active');
		} else {
			panel.classList.remove('is-active');
			panel.setAttribute('hidden', '');
		}
	});
}

function handleTabKeydown(event, group, tabs, currentTab) {
	const index = tabs.indexOf(currentTab);
	let nextIndex = null;

	if (event.key === 'ArrowRight') {
		nextIndex = (index + 1) % tabs.length;
	} else if (event.key === 'ArrowLeft') {
		nextIndex = (index - 1 + tabs.length) % tabs.length;
	} else if (event.key === 'Home') {
		nextIndex = 0;
	} else if (event.key === 'End') {
		nextIndex = tabs.length - 1;
	}

	if (nextIndex === null) {
		return;
	}

	event.preventDefault();
	activateTab(group, tabs, tabs[nextIndex]);
	tabs[nextIndex].focus();
}
