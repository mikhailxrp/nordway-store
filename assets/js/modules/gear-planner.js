/*
Умный планировщик экипировки NORDWAY (prototypes/planner.html):
— пересчёт параметров маршрута, общей стоимости и веса комплекта;
— отметка «Уже есть» (исключает позицию из суммы покупки, оставляя вес в рюкзаке);
— замена позиции на альтернативу через модальное окно;
— добавление обязательной недостающей позиции (устранение предупреждения);
— интерактивный чек-лист готовности, печать и копирование ссылки.
*/

import { notify } from './notify.js';

export function initGearPlanner() {
	const root = document.querySelector('[data-planner]');
	if (!root) {
		return;
	}

	const form = root.querySelector('[data-planner-form]');
	const budgetSlider = root.querySelector('[data-planner-budget]');
	const durationSlider = root.querySelector('[data-planner-duration]');
	const itemsContainer = root.querySelector('[data-kit-items]');
	const totalPriceEl = root.querySelector('[data-kit-total-price]');
	const totalWeightEl = root.querySelector('[data-kit-total-weight]');
	const budgetNoteEl = root.querySelector('[data-kit-budget-note]');
	const paramsChipsEl = root.querySelector('[data-kit-params-chips]');
	const missingAlert = root.querySelector('[data-kit-missing-alert]');
	const budgetAlert = root.querySelector('[data-kit-budget-alert]');
	const missingSlot = root.querySelector('[data-kit-missing-slot]');
	const addMissingBtn = root.querySelector('[data-kit-add-missing]');
	const addKitToCartBtn = root.querySelector('[data-kit-add-cart]');
	const saveTripBtn = root.querySelector('[data-kit-save-trip]');

	if (!itemsContainer) {
		return;
	}

	let activeReplaceRow = null;

	const recalculate = () => {
		const rows = Array.from(itemsContainer.querySelectorAll('[data-kit-item]'));
		let buyTotal = 0;
		let totalWeightGrams = 0;
		let buyCount = 0;

		rows.forEach((row) => {
			if (row.hasAttribute('hidden')) {
				return;
			}
			const price = Number(row.dataset.price || 0);
			const weight = Number(row.dataset.weight || 0);
			const isOwned = row.classList.contains('kit-config__item--owned');

			totalWeightGrams += weight;
			if (!isOwned) {
				buyTotal += price;
				buyCount += 1;
			}
		});

		const budgetLimit = budgetSlider ? Number(budgetSlider.value) : 70000;
		const isOverBudget = buyTotal > budgetLimit;
		const hasMissing = missingSlot ? !missingSlot.hasAttribute('hidden') : false;

		if (totalPriceEl) {
			totalPriceEl.textContent = `${buyTotal.toLocaleString('ru-RU')} ₽`;
		}

		if (totalWeightEl) {
			const kg = (totalWeightGrams / 1000).toFixed(1).replace('.', ',');
			totalWeightEl.textContent = `${kg} кг`;
		}

		if (budgetNoteEl) {
			const diff = budgetLimit - buyTotal;
			if (diff >= 0) {
				budgetNoteEl.textContent = `В рамках бюджета (запас ${diff.toLocaleString('ru-RU')} ₽)`;
			} else {
				budgetNoteEl.textContent = `Превышение бюджета на ${Math.abs(diff).toLocaleString('ru-RU')} ₽`;
			}
		}

		if (budgetAlert) {
			if (isOverBudget) {
				budgetAlert.removeAttribute('hidden');
			} else {
				budgetAlert.setAttribute('hidden', '');
			}
		}

		if (missingAlert) {
			if (hasMissing) {
				missingAlert.removeAttribute('hidden');
			} else {
				missingAlert.setAttribute('hidden', '');
			}
		}

		if (addKitToCartBtn) {
			addKitToCartBtn.textContent = buyCount > 0
				? `Добавить комплект в корзину (${buyCount})`
				: 'Все позиции уже отмечены как имеющиеся';
			addKitToCartBtn.disabled = buyCount === 0;
		}

		syncParamsChips(form, paramsChipsEl, durationSlider, budgetSlider);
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
		if (!replaceBtn) {
			return;
		}
		activeReplaceRow = replaceBtn.closest('[data-kit-item]');
	});

	document.querySelectorAll('[data-alt-pick]').forEach((pickBtn) => {
		pickBtn.addEventListener('click', () => {
			if (!activeReplaceRow) {
				return;
			}
			const titleEl = activeReplaceRow.querySelector('[data-kit-item-title]');
			const metaEl = activeReplaceRow.querySelector('[data-kit-item-meta]');
			const priceEl = activeReplaceRow.querySelector('[data-kit-item-price]');
			const imgEl = activeReplaceRow.querySelector('[data-kit-item-img]');

			activeReplaceRow.dataset.price = pickBtn.dataset.price || activeReplaceRow.dataset.price;
			activeReplaceRow.dataset.weight = pickBtn.dataset.weight || activeReplaceRow.dataset.weight;

			if (titleEl && pickBtn.dataset.title) {
				titleEl.textContent = pickBtn.dataset.title;
			}
			if (metaEl && pickBtn.dataset.meta) {
				metaEl.textContent = pickBtn.dataset.meta;
			}
			if (priceEl && pickBtn.dataset.price) {
				priceEl.textContent = `${Number(pickBtn.dataset.price).toLocaleString('ru-RU')} ₽`;
			}
			if (imgEl && pickBtn.dataset.img) {
				imgEl.src = pickBtn.dataset.img;
				imgEl.alt = pickBtn.dataset.title || imgEl.alt;
			}

			const closeBtn = pickBtn.closest('.modal-backdrop')?.querySelector('[data-modal-close]');
			if (closeBtn) {
				closeBtn.click();
			}

			recalculate();
			notify(`Позиция заменена на «${pickBtn.dataset.title}».`, 'success');
		});
	});

	if (addMissingBtn && missingSlot) {
		addMissingBtn.addEventListener('click', () => {
			const hiddenRain = itemsContainer.querySelector('[data-kit-item-id="rain-shell"]');
			if (hiddenRain) {
				hiddenRain.removeAttribute('hidden');
			}
			missingSlot.setAttribute('hidden', '');
			recalculate();
			notify('Обязательная защита от дождя добавлена в комплект.', 'success');
		});
	}

	if (form) {
		form.addEventListener('submit', (event) => {
			event.preventDefault();
			recalculate();
			notify('Комплект пересчитан под выбранные условия путешествия.', 'info');
		});

		form.addEventListener('change', recalculate);
		form.addEventListener('input', recalculate);
	}

	if (addKitToCartBtn) {
		addKitToCartBtn.addEventListener('click', () => {
			const activeItems = Array.from(itemsContainer.querySelectorAll('[data-kit-item]'))
				.filter((row) => !row.hasAttribute('hidden') && !row.classList.contains('kit-config__item--owned'));
			const badges = document.querySelectorAll('[data-cart-count]');
			badges.forEach((badge) => {
				const current = Number(badge.textContent.trim()) || 0;
				badge.textContent = String(current + activeItems.length);
			});
			notify(`В корзину добавлен комплект из ${activeItems.length} позиций.`, 'success');
		});
	}

	if (saveTripBtn) {
		saveTripBtn.addEventListener('click', () => {
			notify('Проект «Алтай, лето, 7 дней» сохранён в личном кабинете.', 'success');
		});
	}

	initChecklist(root);
	recalculate();
}

function syncParamsChips(form, container, durationSlider, budgetSlider) {
	if (!form || !container) {
		return;
	}

	const trip = form.querySelector('input[name="trip_type"]:checked')?.dataset.label || 'Треккинг';
	const season = form.querySelector('input[name="season"]:checked')?.dataset.label || 'Лето';
	const exp = form.querySelector('input[name="experience"]:checked')?.dataset.label || 'Любитель';
	const people = form.querySelector('input[name="people"]:checked')?.dataset.label || '2 чел.';
	const days = durationSlider ? `${durationSlider.value} дн.` : '7 дн.';
	const budget = budgetSlider ? `до ${Number(budgetSlider.value).toLocaleString('ru-RU')} ₽` : 'до 70 000 ₽';

	const values = [trip, season, days, people, exp, budget];
	container.innerHTML = '';
	values.forEach((text) => {
		const badge = document.createElement('span');
		badge.className = 'badge badge--md';
		badge.textContent = text;
		container.appendChild(badge);
	});
}

function initChecklist(root) {
	const checks = Array.from(root.querySelectorAll('[data-checklist-item]'));
	const countEl = root.querySelector('[data-checklist-count]');
	const fillEl = root.querySelector('[data-checklist-fill]');
	const printBtn = root.querySelector('[data-checklist-print]');
	const shareBtn = root.querySelector('[data-checklist-share]');

	if (!checks.length) {
		return;
	}

	const updateProgress = () => {
		const done = checks.filter((c) => c.checked).length;
		const total = checks.length;
		const pct = Math.round((done / total) * 100);

		if (countEl) {
			countEl.textContent = `${done} из ${total} собрано`;
		}

		if (fillEl) {
			fillEl.classList.remove(
				'kit-checklist__progress-fill--50',
				'kit-checklist__progress-fill--60',
				'kit-checklist__progress-fill--80',
				'kit-checklist__progress-fill--100'
			);
			if (pct >= 100) fillEl.classList.add('kit-checklist__progress-fill--100');
			else if (pct >= 75) fillEl.classList.add('kit-checklist__progress-fill--80');
			else if (pct >= 55) fillEl.classList.add('kit-checklist__progress-fill--60');
			else fillEl.classList.add('kit-checklist__progress-fill--50');
		}
	};

	checks.forEach((check) => check.addEventListener('change', updateProgress));

	if (printBtn) {
		printBtn.addEventListener('click', () => window.print());
	}

	if (shareBtn) {
		shareBtn.addEventListener('click', async () => {
			try {
				if (navigator.clipboard) {
					await navigator.clipboard.writeText(window.location.href);
				}
				notify('Ссылка на комплект скопирована в буфер обмена.', 'success');
			} catch (err) {
				console.error('Copy link error:', err);
				notify('Ссылка готова: скопируйте адрес страницы из браузера.', 'info');
			}
		});
	}

	updateProgress();
}
