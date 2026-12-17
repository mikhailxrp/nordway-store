/*
Интерактивность страницы товара NORDWAY:
— переключение миниатюр галереи и синхронизация фото в модальном окне зума;
— увеличение основного фото при наведении (2.5×) с отслеживанием курсора;
— выбор варианта товара по объёму/размеру и цвету из JSON ([data-product-variants])
  с живым обновлением цены, старой цены, скидки, артикула, веса, объёма и variant_id;
— оформление заказа в 1 клик (для прототипа).
*/

import { notify } from './notify.js';

export function initProductPage() {
	initGallery();
	initGalleryZoom();
	initVariantSelector();
	initOneClickForm();
}

function initGallery() {
	const stageImg = document.querySelector('[data-gallery-stage-img]');
	const zoomImg = document.querySelector('[data-gallery-zoom-img]');
	const stage = stageImg ? stageImg.closest('[data-gallery-stage]') : null;
	const thumbs = Array.from(document.querySelectorAll('[data-gallery-thumb]'));
	if (!stageImg || !thumbs.length) {
		return;
	}

	thumbs.forEach((thumb) => {
		thumb.addEventListener('click', () => {
			const src = thumb.dataset.src;
			const srcset = thumb.dataset.srcset || '';
			const alt = thumb.dataset.alt || stageImg.alt;
			if (!src) {
				return;
			}

			if (stage) {
				stage.classList.remove('is-zooming');
			}

			stageImg.src = src;
			if (srcset) {
				stageImg.srcset = srcset;
			} else {
				stageImg.removeAttribute('srcset');
			}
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

function initGalleryZoom() {
	const stage = document.querySelector('[data-gallery-stage]');
	const stageImg = stage ? stage.querySelector('[data-gallery-stage-img]') : null;
	if (!stage || !stageImg) {
		return;
	}

	const updateOrigin = (event) => {
		const rect = stage.getBoundingClientRect();
		if (rect.width <= 0 || rect.height <= 0) {
			return;
		}

		const x = Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100));
		const y = Math.min(100, Math.max(0, ((event.clientY - rect.top) / rect.height) * 100));

		stageImg.style.setProperty('--zoom-x', `${x.toFixed(2)}%`);
		stageImg.style.setProperty('--zoom-y', `${y.toFixed(2)}%`);
	};

	const isStageAction = (target) => target instanceof Element && target.closest('.product-gallery__stage-action') !== null;

	stage.addEventListener('pointerenter', (event) => {
		if (event.pointerType !== 'mouse' || isStageAction(event.target)) {
			return;
		}
		updateOrigin(event);
		stage.classList.add('is-zooming');
	});

	stage.addEventListener('pointermove', (event) => {
		if (event.pointerType !== 'mouse') {
			return;
		}
		if (isStageAction(event.target)) {
			stage.classList.remove('is-zooming');
			return;
		}
		updateOrigin(event);
		stage.classList.add('is-zooming');
	});

	const resetZoom = () => {
		stage.classList.remove('is-zooming');
	};

	stage.addEventListener('pointerleave', resetZoom);
	stage.addEventListener('pointercancel', resetZoom);
}

function initVariantSelector() {
	const jsonScript = document.querySelector('[data-product-variants]');
	if (!jsonScript) {
		return;
	}

	let variants = [];
	try {
		variants = JSON.parse(jsonScript.textContent || '[]');
	} catch (err) {
		console.error('Failed to parse product variants JSON:', err);
		return;
	}

	if (!Array.isArray(variants) || variants.length === 0) {
		return;
	}

	const sizeButtons = Array.from(document.querySelectorAll('[data-variant-size]'));
	const colorButtons = Array.from(document.querySelectorAll('[data-variant-color]'));
	const variantInput = document.querySelector('[data-product-variant-id]');
	const priceEl = document.querySelector('[data-product-price]');
	const oldPriceEl = document.querySelector('[data-product-old-price]');
	const discountEl = document.querySelector('[data-product-discount]');
	const skuEl = document.querySelector('[data-product-sku]');
	const skuSpecEl = document.querySelector('[data-product-sku-spec]');
	const weightSpecEl = document.querySelector('[data-product-weight-spec]');
	const weightRowEl = document.querySelector('[data-product-weight-spec-row]');
	const volumeSpecEl = document.querySelector('[data-product-volume-spec]');
	const volumeRowEl = document.querySelector('[data-product-volume-spec-row]');
	const colorNameEl = document.querySelector('[data-product-color-name]');

	const hasSizes = sizeButtons.length > 0;
	const hasColors = colorButtons.length > 0;

	let selectedSize = hasSizes ? String(variants[0].size_label || '') : '';
	let selectedColor = hasColors ? String(variants[0].color_name || '') : '';

	const findVariant = (size, color) => variants.find((v) => {
		const sizeOk = !hasSizes || String(v.size_label || '') === size;
		const colorOk = !hasColors || String(v.color_name || '') === color;
		return sizeOk && colorOk;
	});

	const applyVariant = (variant) => {
		if (!variant) {
			return;
		}

		if (variantInput) {
			variantInput.value = String(variant.id);
		}
		if (priceEl) {
			priceEl.textContent = variant.price_formatted || '';
		}
		if (oldPriceEl) {
			if (variant.old_price_formatted) {
				oldPriceEl.textContent = variant.old_price_formatted;
				oldPriceEl.removeAttribute('hidden');
			} else {
				oldPriceEl.textContent = '';
				oldPriceEl.setAttribute('hidden', '');
			}
		}
		if (discountEl) {
			if (variant.discount_percent > 0) {
				discountEl.textContent = `-${variant.discount_percent}%`;
				discountEl.removeAttribute('hidden');
			} else {
				discountEl.textContent = '';
				discountEl.setAttribute('hidden', '');
			}
		}
		if (skuEl) {
			skuEl.textContent = variant.sku || '';
		}
		if (skuSpecEl) {
			skuSpecEl.textContent = variant.sku || '';
		}
		if (weightSpecEl) {
			weightSpecEl.textContent = variant.weight_formatted || '—';
		}
		if (weightRowEl) {
			weightRowEl.textContent = variant.weight_formatted || '—';
		}
		if (volumeSpecEl) {
			volumeSpecEl.textContent = variant.volume_formatted || '—';
		}
		if (volumeRowEl) {
			volumeRowEl.textContent = variant.volume_formatted || '—';
		}
		if (colorNameEl) {
			colorNameEl.textContent = variant.color_name || '';
		}
	};

	const syncControls = () => {
		sizeButtons.forEach((btn) => {
			const sizeVal = btn.dataset.variantSize || '';
			const isActive = sizeVal === selectedSize;
			btn.classList.toggle('is-active', isActive);
			btn.setAttribute('aria-pressed', String(isActive));
		});

		colorButtons.forEach((btn) => {
			const colorVal = btn.dataset.variantColor || '';
			const isAvailable = Boolean(findVariant(selectedSize, colorVal));
			const isActive = isAvailable && colorVal === selectedColor;

			btn.classList.toggle('is-active', isActive);
			btn.setAttribute('aria-pressed', String(isActive));
			btn.setAttribute('aria-disabled', String(!isAvailable));
		});
	};

	sizeButtons.forEach((btn) => {
		btn.addEventListener('click', () => {
			if (btn.getAttribute('aria-disabled') === 'true') {
				return;
			}
			const nextSize = btn.dataset.variantSize || '';
			selectedSize = nextSize;

			let match = findVariant(selectedSize, selectedColor);
			if (!match && hasColors) {
				match = variants.find((v) => String(v.size_label || '') === selectedSize);
				if (match) {
					selectedColor = String(match.color_name || '');
				}
			}

			if (match) {
				syncControls();
				applyVariant(match);
			}
		});
	});

	colorButtons.forEach((btn) => {
		btn.addEventListener('click', () => {
			if (btn.getAttribute('aria-disabled') === 'true') {
				return;
			}
			const nextColor = btn.dataset.variantColor || '';
			const match = findVariant(selectedSize, nextColor);
			if (!match) {
				return;
			}

			selectedColor = nextColor;
			syncControls();
			applyVariant(match);
		});
	});

	syncControls();
	applyVariant(variants[0]);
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
