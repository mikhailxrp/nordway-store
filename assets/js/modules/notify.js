/*
Центральный модуль всплывающих уведомлений (toast) NORDWAY.
Контейнер #toast-stack использует aria-live="polite" и SVG-иконки.
*/

const TOAST_ICONS = {
	success: '<path d="M20 6L9 17l-5-5"></path>',
	warning: '<path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0z"></path>',
	error: '<circle cx="12" cy="12" r="9"></circle><path d="M15 9l-6 6M9 9l6 6"></path>',
	info: '<circle cx="12" cy="12" r="9"></circle><path d="M12 16v-4M12 8h.01"></path>',
};

export function initNotify() {
	// Контейнер создаётся лениво при первом вызове notify().
}

export function notify(message, variant = 'info') {
	const stack = getOrCreateStack();
	const toast = createToastElement(message, variant);
	stack.appendChild(toast);

	void toast.offsetHeight;
	toast.classList.add('is-visible');

	window.setTimeout(() => {
		toast.classList.remove('is-visible');
		window.setTimeout(() => toast.remove(), 260);
	}, 3600);
}

function getOrCreateStack() {
	let stack = document.getElementById('toast-stack');
	if (!stack) {
		stack = document.createElement('div');
		stack.id = 'toast-stack';
		stack.className = 'toast-stack';
		stack.setAttribute('aria-live', 'polite');
		stack.setAttribute('aria-atomic', 'false');
		document.body.appendChild(stack);
	}
	return stack;
}

function createToastElement(message, variant) {
	const toast = document.createElement('div');
	toast.className = `toast toast--${variant}`;
	toast.setAttribute('role', 'status');

	const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
	icon.setAttribute('class', 'toast__icon');
	icon.setAttribute('viewBox', '0 0 24 24');
	icon.setAttribute('fill', 'none');
	icon.setAttribute('stroke', 'currentColor');
	icon.setAttribute('stroke-width', '2');
	icon.setAttribute('stroke-linecap', 'round');
	icon.setAttribute('stroke-linejoin', 'round');
	icon.setAttribute('aria-hidden', 'true');
	icon.setAttribute('focusable', 'false');
	icon.innerHTML = TOAST_ICONS[variant] || TOAST_ICONS.info;

	const body = document.createElement('div');
	body.className = 'toast__body';
	body.textContent = message;

	toast.appendChild(icon);
	toast.appendChild(body);
	return toast;
}
