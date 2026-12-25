/*
Модальные окна — плавное открытие и закрытие, размытый оверлей,
закрытие по кнопке/фону/Escape, удержание и возврат фокуса.
*/

const FOCUSABLE_SELECTOR = [
	'a[href]',
	'button:not([disabled])',
	'input:not([disabled])',
	'select:not([disabled])',
	'textarea:not([disabled])',
	'[tabindex]:not([tabindex="-1"])',
].join(', ');

const MODAL_TRANSITION_MS = 280;
const closeTimers = new WeakMap();

let activeBackdrop = null;
let lastTrigger = null;

export function initModal() {
	const triggers = document.querySelectorAll('[data-modal-open]');
	if (!triggers.length) {
		return;
	}

	document.addEventListener('click', handleDocumentClick);
	document.addEventListener('keydown', handleKeydown);
}

function handleDocumentClick(event) {
	const openTrigger = event.target.closest('[data-modal-open]');
	if (openTrigger) {
		openModal(openTrigger.dataset.modalOpen, openTrigger);
		return;
	}

	const closeTrigger = event.target.closest('[data-modal-close]');
	if (closeTrigger && activeBackdrop) {
		closeModal();
		return;
	}

	if (activeBackdrop && event.target === activeBackdrop) {
		closeModal();
	}
}

function handleKeydown(event) {
	if (!activeBackdrop) {
		return;
	}

	if (event.key === 'Escape') {
		closeModal();
		return;
	}

	if (event.key === 'Tab') {
		trapFocus(event, activeBackdrop);
	}
}

function prefersReducedMotion() {
	return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function openModal(id, trigger) {
	const backdrop = document.getElementById(id);
	if (!backdrop) {
		return;
	}

	if (activeBackdrop && activeBackdrop !== backdrop) {
		closeModal(true);
	}

	cancelCloseTimer(backdrop);

	activeBackdrop = backdrop;
	lastTrigger = trigger;
	backdrop.removeAttribute('hidden');

	const dialog = backdrop.querySelector('[role="dialog"]');
	if (dialog) {
		dialog.setAttribute('aria-modal', 'true');
	}

	// Принудительный reflow фиксирует начальное состояние (opacity: 0) перед плавным переходом.
	void backdrop.offsetHeight;
	backdrop.classList.add('is-open');

	const focusables = getFocusableElements(backdrop);
	if (focusables.length) {
		focusables[0].focus();
	}
}

function closeModal(immediate = false) {
	if (!activeBackdrop) {
		return;
	}

	const backdrop = activeBackdrop;
	const triggerToRestore = lastTrigger;
	activeBackdrop = null;
	lastTrigger = null;

	const dialog = backdrop.querySelector('[role="dialog"]');
	if (dialog) {
		dialog.removeAttribute('aria-modal');
	}

	cancelCloseTimer(backdrop);
	backdrop.classList.remove('is-open');

	const hideBackdrop = () => {
		backdrop.setAttribute('hidden', '');
		closeTimers.delete(backdrop);
	};

	if (immediate || prefersReducedMotion()) {
		hideBackdrop();
	} else {
		const timerId = window.setTimeout(hideBackdrop, MODAL_TRANSITION_MS);
		closeTimers.set(backdrop, timerId);
	}

	if (triggerToRestore) {
		triggerToRestore.focus();
	}
}

function cancelCloseTimer(backdrop) {
	const existing = closeTimers.get(backdrop);
	if (existing) {
		window.clearTimeout(existing);
		closeTimers.delete(backdrop);
	}
}

function getFocusableElements(container) {
	return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR));
}

function trapFocus(event, container) {
	const focusables = getFocusableElements(container);
	if (!focusables.length) {
		return;
	}

	const first = focusables[0];
	const last = focusables[focusables.length - 1];

	if (event.shiftKey && document.activeElement === first) {
		event.preventDefault();
		last.focus();
	} else if (!event.shiftKey && document.activeElement === last) {
		event.preventDefault();
		first.focus();
	}
}
