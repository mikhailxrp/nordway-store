/*
Умный планировщик экипировки NORDWAY (/planner):
— пересчёт итоговой стоимости, веса и статуса бюджета по серверным данным позиций;
— отметка «Уже есть» (исключает позицию из суммы покупки и набора в корзину, оставляя вес);
— замена позиции на альтернативу той же категории из серверного <template>;
— синхронизация скрытых полей product_id[] формы POST /cart/add-kit.
*/

import { notify } from './notify.js';

export function initGearPlanner() {
	const root = document.querySelector('[data-planner]');
	if (!root) {
		return;
	}

	const kitConfig = root.querySelector('[data-kit-config]');
	const itemsContainer = root.querySelector('[data-kit-items]');
	if (!kitConfig || !itemsContainer) {
		return;
	}

	const totalPriceEl = root.querySelector('[data-kit-total-price]');
	const totalWeightEl = root.querySelector('[data-kit-total-weight]');
	const budgetNoteEl = root.querySelector('[data-kit-budget-note]');
	const budgetAlert = root.querySelector('[data-kit-budget-alert]');
	const budgetAlertTitle = root.querySelector('[data-kit-budget-alert-title]');
	const cartInputsContainer = root.querySelector('[data-kit-cart-inputs]');
	const saveInputsContainer = document.querySelector('[data-kit-save-inputs]');
	const addKitToCartBtn = root.querySelector('[data-kit-add-cart]');

	const altModal = document.getElementById('alt-picker-modal');
	const altList = altModal ? altModal.querySelector('[data-alt-picker-list]') : null;
	const altTitle = altModal ? altModal.querySelector('[data-alt-picker-title]') : null;

	const budgetLimit = Number(kitConfig.dataset.kitBudget || 80000);
	let activeReplaceRow = null;

	const recalculate = () => {
		const rows = Array.from(itemsContainer.querySelectorAll('[data-kit-item]'));
		let buyTotal = 0;
		let totalWeightGrams = 0;
		let hasWeight = false;
		const productIds = [];
		const allProductIds = [];
		const ownedProductIds = [];

		rows.forEach((row) => {
			if (row.hasAttribute('hidden')) {
				return;
			}

			const price = Number(row.dataset.price || 0);
			const weight = Number(row.dataset.weight || 0);
			const productId = Number(row.dataset.productId || 0);
			const isOwned = row.classList.contains('kit-config__item--owned');

			if (productId > 0) {
				allProductIds.push(productId);
			}

			if (weight > 0) {
				totalWeightGrams += weight;
				hasWeight = true;
			}

			if (isOwned) {
				if (productId > 0) {
					ownedProductIds.push(productId);
				}
			} else {
				buyTotal += price;
				if (productId > 0) {
					productIds.push(productId);
				}
			}
		});

		const diff = budgetLimit - buyTotal;
		const isOverBudget = buyTotal > budgetLimit;
		const buyCount = productIds.length;

		if (totalPriceEl) {
			totalPriceEl.textContent = formatPriceRub(buyTotal);
		}

		if (totalWeightEl) {
			totalWeightEl.textContent = hasWeight ? formatWeight(totalWeightGrams) : '—';
		}

		if (budgetNoteEl) {
			budgetNoteEl.classList.toggle('kit-config__budget-status--over', isOverBudget);
			if (isOverBudget) {
				budgetNoteEl.textContent = 'Сверх бюджета';
			} else if (diff > 0) {
				budgetNoteEl.textContent = `В рамках бюджета (запас ${formatPriceRub(diff)})`;
			} else {
				budgetNoteEl.textContent = 'В рамках бюджета';
			}
		}

		if (budgetAlert) {
			if (isOverBudget) {
				if (budgetAlertTitle) {
					budgetAlertTitle.textContent = `Комплект превышает бюджет на ${formatPriceRub(Math.abs(diff))}`;
				}
				budgetAlert.removeAttribute('hidden');
			} else {
				budgetAlert.setAttribute('hidden', '');
			}
		}

		if (cartInputsContainer) {
			cartInputsContainer.innerHTML = '';
			productIds.forEach((id) => {
				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = 'product_id[]';
				input.value = String(id);
				cartInputsContainer.appendChild(input);
			});
		}

		if (saveInputsContainer) {
			saveInputsContainer.innerHTML = '';
			allProductIds.forEach((id) => {
				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = 'product_id[]';
				input.value = String(id);
				saveInputsContainer.appendChild(input);
			});
			ownedProductIds.forEach((id) => {
				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = 'owned_id[]';
				input.value = String(id);
				saveInputsContainer.appendChild(input);
			});
		}

		if (addKitToCartBtn) {
			addKitToCartBtn.textContent = buyCount > 0
				? `Добавить комплект в корзину (${buyCount})`
				: 'Все позиции уже отмечены как имеющиеся';
			addKitToCartBtn.disabled = buyCount === 0;
		}
	};

	itemsContainer.addEventListener('change', (event) => {
		const toggle = event.target.closest('[data-owned-toggle]');
		if (!toggle) {
			return;
		}

		const row = toggle.closest('[data-kit-item]');
		if (!row) {
			return;
		}

		row.classList.toggle('kit-config__item--owned', toggle.checked);
		recalculate();
	});

	itemsContainer.addEventListener('click', (event) => {
		const replaceBtn = event.target.closest('[data-replace-trigger]');
		if (!replaceBtn || !altList) {
			return;
		}

		const row = replaceBtn.closest('[data-kit-item]');
		if (!row) {
			return;
		}

		activeReplaceRow = row;
		populateAlternatives(itemsContainer, row, altList, altTitle);
	});

	if (altModal && altList) {
		altModal.addEventListener('click', (event) => {
			const pickBtn = event.target.closest('[data-alt-pick]');
			if (!pickBtn || !activeReplaceRow) {
				return;
			}

			applyReplacement(activeReplaceRow, pickBtn);

			const closeBtn = altModal.querySelector('[data-modal-close]');
			if (closeBtn) {
				closeBtn.click();
			}

			recalculate();
			if (pickBtn.dataset.title) {
				notify(`Позиция заменена на «${pickBtn.dataset.title}».`, 'success');
			}
		});
	}

	recalculate();

	const autoOpenId = root.dataset.autoOpenModal;
	if (autoOpenId) {
		const trigger = root.querySelector(`[data-modal-open="${CSS.escape(autoOpenId)}"]`);
		if (trigger) {
			window.setTimeout(() => {
				trigger.click();
			}, 0);
		}
	}
}

function populateAlternatives(itemsContainer, row, altList, altTitle) {
	const slotId = row.dataset.slotId || '';
	const slotName = row.dataset.slotName || '';
	const template = itemsContainer.querySelector(`template[data-slot-alternatives="${CSS.escape(slotId)}"]`);

	altList.innerHTML = '';

	if (altTitle) {
		altTitle.textContent = slotName
			? `Заменить: ${slotName}`
			: 'Заменить позицию на альтернативу';
	}

	if (!template) {
		return;
	}

	// Исключаем текущий товар этой позиции и все товары, уже стоящие в других позициях комплекта.
	const usedProductIds = new Set(
		Array.from(itemsContainer.querySelectorAll('[data-kit-item]'))
			.filter((el) => !el.hasAttribute('hidden'))
			.map((el) => el.dataset.productId || '')
			.filter((id) => id !== '')
	);

	const fragment = template.content.cloneNode(true);
	const candidates = Array.from(fragment.querySelectorAll('[data-alt-candidate]'));
	let visibleCount = 0;

	candidates.forEach((item) => {
		if (usedProductIds.has(item.dataset.productId || '')) {
			item.remove();
		} else {
			visibleCount++;
		}
	});

	if (visibleCount === 0) {
		const emptyNote = document.createElement('p');
		emptyNote.className = 'text-small';
		emptyNote.textContent = 'Все подходящие модели этой категории уже выбраны в комплекте.';
		altList.appendChild(emptyNote);
		return;
	}

	altList.appendChild(fragment);
}

function applyReplacement(row, pickBtn) {
	const titleLink = row.querySelector('[data-kit-item-title]');
	const metaEl = row.querySelector('[data-kit-item-meta]');
	const priceEl = row.querySelector('[data-kit-item-price]');
	const thumbWrap = row.querySelector('[data-kit-item-thumb-wrap]');

	if (pickBtn.dataset.productId) {
		row.dataset.productId = pickBtn.dataset.productId;
	}
	if (pickBtn.dataset.price !== undefined) {
		row.dataset.price = pickBtn.dataset.price;
	}
	if (pickBtn.dataset.weight !== undefined) {
		row.dataset.weight = pickBtn.dataset.weight;
	}

	if (titleLink) {
		if (pickBtn.dataset.title) {
			titleLink.textContent = pickBtn.dataset.title;
		}
		if (pickBtn.dataset.url && titleLink.tagName === 'A') {
			titleLink.setAttribute('href', pickBtn.dataset.url);
		}
	}

	if (metaEl && pickBtn.dataset.meta !== undefined) {
		metaEl.textContent = pickBtn.dataset.meta;
	}

	if (priceEl && pickBtn.dataset.price !== undefined) {
		priceEl.textContent = formatPriceRub(Number(pickBtn.dataset.price || 0));
	}

	if (thumbWrap) {
		const imgSrc = pickBtn.dataset.img || '';
		const imgSrcset = pickBtn.dataset.imgSrcset || '';

		if (imgSrc !== '') {
			let img = thumbWrap.querySelector('img');
			if (!img) {
				thumbWrap.innerHTML = '';
				img = document.createElement('img');
				img.className = 'kit-config__item-thumb';
				img.width = 64;
				img.height = 64;
				img.loading = 'lazy';
				img.sizes = '64px';
				img.setAttribute('data-kit-item-img', '');
				thumbWrap.appendChild(img);
			}
			img.src = imgSrc;
			if (imgSrcset !== '') {
				img.srcset = imgSrcset;
			} else {
				img.removeAttribute('srcset');
			}
			img.alt = pickBtn.dataset.title || '';
		} else {
			thumbWrap.innerHTML = '<div class="kit-config__item-thumb" aria-hidden="true"></div>';
		}
	}
}

function formatPriceRub(amount) {
	return `${Math.round(amount).toLocaleString('ru-RU')} ₽`;
}

function formatWeight(grams) {
	if (grams < 1000) {
		return `${Math.round(grams).toLocaleString('ru-RU')} г`;
	}

	const kg = (grams / 1000).toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
	return `${kg} кг`;
}
