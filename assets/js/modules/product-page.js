/*
Интерактивность страницы товара (prototypes/product.html):
— переключение миниатюр галереи и синхронизация фото в модальном окне зума;
— выбор объёма/размера (обновляет цену, старую цену и артикул);
— выбор цвета (обновляет подпись цвета и артикул);
— оформление заказа в 1 клик.
*/

import { notify } from './notify.js';

export function initProductPage() {
	initGallery();
	initVolumeSelector();
	initColorSelector();
	initOneClickForm();
}

function initGallery() {
	const stageImg = document.querySelector('[data-gallery-stage-img]');
	const zoomImg = document.querySelector('[data-gallery-zoom-img]');
	const thumbs = Array.from(document.querySelectorAll('[data-gallery-thumb]'));
	if (!stageImg || !thumbs.length) {
		return;
	}

	thumbs.forEach((thumb) => {
		thumb.addEventListener('click', () => {
			const src = thumb.dataset.src;
			const alt = thumb.dataset.alt || stageImg.alt;
			if (!src) {
				return;
			}

			stageImg.src = src;
			stageImg.alt = alt;
			if (zoomImg) {
				zoomImg.src = src;
				zoomImg.alt = alt;
			}

			thumbs.forEach((item) => {
				const isCurrent = item === thumb;
				item.classList.toggle('is-active', isCurrent);
				item.setAttribute('aria-pressed', String(isCurrent));
			});
		});
	});
}

function initVolumeSelector() {
	const buttons = Array.from(document.querySelectorAll('[data-variant-volume]'));
	if (!buttons.length) {
		return;
	}

	const priceEl = document.querySelector('[data-product-price]');
	const oldPriceEl = document.querySelector('[data-product-old-price]');
	const skuEl = document.querySelector('[data-product-sku]');
	const weightSpecEl = document.querySelector('[data-product-weight-spec]');
	const volumeSpecEl = document.querySelector('[data-product-volume-spec]');

	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			buttons.forEach((item) => {
				const isCurrent = item === button;
				item.classList.toggle('is-active', isCurrent);
				item.setAttribute('aria-pressed', String(isCurrent));
			});

			if (priceEl && button.dataset.price) {
				priceEl.textContent = button.dataset.price;
			}
			if (oldPriceEl && button.dataset.oldPrice) {
				oldPriceEl.textContent = button.dataset.oldPrice;
			}
			if (skuEl && button.dataset.sku) {
				skuEl.textContent = button.dataset.sku;
			}
			if (weightSpecEl && button.dataset.weight) {
				weightSpecEl.textContent = button.dataset.weight;
			}
			if (volumeSpecEl && button.dataset.variantVolume) {
				volumeSpecEl.textContent = button.dataset.variantVolume;
			}
		});
	});
}

function initColorSelector() {
	const buttons = Array.from(document.querySelectorAll('[data-variant-color]'));
	if (!buttons.length) {
		return;
	}

	const colorNameEl = document.querySelector('[data-product-color-name]');

	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			buttons.forEach((item) => {
				const isCurrent = item === button;
				item.classList.toggle('is-active', isCurrent);
				item.setAttribute('aria-pressed', String(isCurrent));
			});

			if (colorNameEl && button.dataset.variantColor) {
				colorNameEl.textContent = button.dataset.variantColor;
			}
		});
	});
}

function initOneClickForm() {
	const form = document.querySelector('[data-one-click-form]');
	if (!form) {
		return;
	}

	form.addEventListener('submit', (event) => {
		event.preventDefault();
		const phone = form.querySelector('input[type="tel"]');
		if (phone && phone.value.trim().length < 7) {
			phone.setAttribute('aria-invalid', 'true');
			phone.focus();
			notify('Укажите номер телефона для подтверждения быстрого заказа.', 'error');
			return;
		}

		if (phone) {
			phone.removeAttribute('aria-invalid');
		}
		form.reset();
		const closeBtn = form.closest('.modal-backdrop')?.querySelector('[data-modal-close]');
		if (closeBtn) {
			closeBtn.click();
		}
		notify('Заявка на покупку в 1 клик принята. Менеджер свяжется с вами в течение 15 минут.', 'success');
	});
}
