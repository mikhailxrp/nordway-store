/*
Действия покупателя на витрине:
— добавление в корзину с обновлением счётчика в шапке ([data-add-to-cart]);
— переключение избранного ([data-wishlist-toggle]);
— переключение сравнения ([data-compare-toggle]);
— форма подписки на рассылку ([data-newsletter-form]).
*/

import { notify } from './notify.js';

export function initStoreActions() {
	initAddToCart();
	initToggleButtons('[data-wishlist-toggle]', 'Товар добавлен в избранное.', 'Товар убран из избранного.');
	initToggleButtons('[data-compare-toggle]', 'Товар добавлен к сравнению.', 'Товар убран из сравнения.');
	initNewsletterForm();
}

function initAddToCart() {
	const buttons = document.querySelectorAll('[data-add-to-cart]');
	if (!buttons.length) {
		return;
	}

	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			const productName = button.dataset.addToCart || 'Товар';
			const qtySelector = button.dataset.qtySource;
			let qty = 1;

			if (qtySelector) {
				const input = document.querySelector(qtySelector);
				if (input) {
					qty = Math.max(1, Number(input.value) || 1);
				}
			}

			incrementCartBadge(qty);
			notify(`${productName} (${qty} шт.) добавлен в корзину.`, 'success');
		});
	});
}

function incrementCartBadge(delta) {
	const badges = document.querySelectorAll('[data-cart-count]');
	badges.forEach((badge) => {
		const current = Number(badge.textContent.trim()) || 0;
		badge.textContent = String(current + delta);
	});
}

function initToggleButtons(selector, addedMsg, removedMsg) {
	const buttons = document.querySelectorAll(selector);
	if (!buttons.length) {
		return;
	}

	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			const isActive = button.getAttribute('aria-pressed') === 'true';
			const nextState = !isActive;
			button.setAttribute('aria-pressed', String(nextState));
			button.classList.toggle('is-active', nextState);
			notify(nextState ? addedMsg : removedMsg, 'info');
		});
	});
}

function initNewsletterForm() {
	const forms = document.querySelectorAll('[data-newsletter-form]');
	if (!forms.length) {
		return;
	}

	forms.forEach((form) => {
		form.addEventListener('submit', (event) => {
			event.preventDefault();
			const emailInput = form.querySelector('input[type="email"]');
			if (!emailInput) {
				return;
			}

			const value = emailInput.value.trim();
			if (!value || !value.includes('@')) {
				emailInput.setAttribute('aria-invalid', 'true');
				emailInput.focus();
				notify('Введите корректный адрес электронной почты.', 'error');
				return;
			}

			emailInput.removeAttribute('aria-invalid');
			emailInput.value = '';
			notify('Вы подписаны на рассылку NORDWAY. Новые маршруты придут на почту.', 'success');
		});
	});
}
