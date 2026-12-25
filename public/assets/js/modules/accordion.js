/*
Аккордеон — поддерживает режимы single (открыта одна секция)
и multiple (можно открыть несколько одновременно) с плавным раскрытием
и сворачиванием через grid-template-rows.
*/

const ACCORDION_TRANSITION_MS = 300;
const closeTimers = new WeakMap();

export function initAccordion() {
	const accordions = document.querySelectorAll('[data-accordion]');
	if (!accordions.length) {
		return;
	}

	accordions.forEach((accordion) => {
		const mode = accordion.dataset.accordionMode || 'single';
		const triggers = Array.from(accordion.querySelectorAll('[data-accordion-trigger]'));

		triggers.forEach((trigger) => {
			syncInitialState(accordion, trigger);

			trigger.addEventListener('click', () => {
				toggleItem(accordion, triggers, trigger, mode);
			});
		});
	});
}

function prefersReducedMotion() {
	return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function getPanel(accordion, trigger) {
	const panelId = trigger.getAttribute('aria-controls');
	return panelId ? accordion.querySelector(`#${CSS.escape(panelId)}`) : null;
}

function syncInitialState(accordion, trigger) {
	const panel = getPanel(accordion, trigger);
	if (!panel) {
		return;
	}

	const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
	panel.classList.toggle('is-open', isExpanded);
	if (isExpanded) {
		panel.removeAttribute('hidden');
	} else {
		panel.setAttribute('hidden', '');
	}
}

function toggleItem(accordion, triggers, activeTrigger, mode) {
	const isExpanded = activeTrigger.getAttribute('aria-expanded') === 'true';

	if (mode === 'single' && !isExpanded) {
		triggers.forEach((trigger) => {
			if (trigger !== activeTrigger && trigger.getAttribute('aria-expanded') === 'true') {
				setExpanded(accordion, trigger, false);
			}
		});
	}

	setExpanded(accordion, activeTrigger, !isExpanded);
}

function setExpanded(accordion, trigger, expanded) {
	trigger.setAttribute('aria-expanded', String(expanded));
	const panel = getPanel(accordion, trigger);
	if (!panel) {
		return;
	}

	const pending = closeTimers.get(panel);
	if (pending) {
		window.clearTimeout(pending);
		closeTimers.delete(panel);
	}

	if (expanded) {
		panel.removeAttribute('hidden');
		void panel.offsetHeight;
		panel.classList.add('is-open');
		return;
	}

	panel.classList.remove('is-open');

	const hidePanel = () => {
		panel.setAttribute('hidden', '');
		closeTimers.delete(panel);
	};

	if (prefersReducedMotion()) {
		hidePanel();
	} else {
		const timerId = window.setTimeout(hidePanel, ACCORDION_TRANSITION_MS);
		closeTimers.set(panel, timerId);
	}
}
