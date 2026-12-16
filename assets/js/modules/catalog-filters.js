/*
Фильтрация, сортировка, активные чипы и мобильный drawer фильтров
на странице каталога (prototypes/catalog.html).
*/

export function initCatalogFilters() {
	const root = document.querySelector('[data-catalog]');
	if (!root) {
		return;
	}

	const grid = root.querySelector('[data-catalog-grid]');
	const cards = Array.from(root.querySelectorAll('[data-product-card]'));
	const catButtons = Array.from(root.querySelectorAll('[data-filter-category]'));
	const seasonChecks = Array.from(root.querySelectorAll('[data-filter-season]'));
	const activityChecks = Array.from(root.querySelectorAll('[data-filter-activity]'));
	const priceRange = root.querySelector('[data-filter-price]');
	const weightRange = root.querySelector('[data-filter-weight]');
	const stockToggle = root.querySelector('[data-filter-stock]');
	const sortSelect = root.querySelector('[data-catalog-sort]');
	const chipsWrap = root.querySelector('[data-catalog-chips]');
	const countEl = root.querySelector('[data-catalog-count]');
	const emptyEl = root.querySelector('[data-catalog-empty]');
	const resetButtons = Array.from(root.querySelectorAll('[data-catalog-reset]'));

	if (!grid || !cards.length) {
		return;
	}

	initFilterDrawer(root);

	let activeCategory = 'all';

	const applyFilters = () => {
		const activeSeasons = seasonChecks.filter((el) => el.checked).map((el) => el.value);
		const activeActivities = activityChecks.filter((el) => el.checked).map((el) => el.value);
		const maxPrice = priceRange ? Number(priceRange.value) : Infinity;
		const maxWeight = weightRange ? Number(weightRange.value) : Infinity;
		const inStockOnly = stockToggle ? stockToggle.checked : false;

		let visibleCards = [];

		cards.forEach((card) => {
			const cat = card.dataset.category || '';
			const seasons = (card.dataset.seasons || '').split(',');
			const activities = (card.dataset.activities || '').split(',');
			const price = Number(card.dataset.price || 0);
			const weight = Number(card.dataset.weight || 0);
			const inStock = card.dataset.stock === 'true';

			const matchCat = activeCategory === 'all' || cat === activeCategory;
			const matchSeason = !activeSeasons.length || activeSeasons.some((s) => seasons.includes(s));
			const matchActivity = !activeActivities.length || activeActivities.some((a) => activities.includes(a));
			const matchPrice = price <= maxPrice;
			const matchWeight = weight <= maxWeight;
			const matchStock = !inStockOnly || inStock;

			const isVisible = matchCat && matchSeason && matchActivity && matchPrice && matchWeight && matchStock;

			if (isVisible) {
				card.removeAttribute('hidden');
				visibleCards.push(card);
			} else {
				card.setAttribute('hidden', '');
			}
		});

		if (sortSelect) {
			sortCards(grid, visibleCards, sortSelect.value);
		}

		if (countEl) {
			countEl.textContent = formatCount(visibleCards.length);
		}

		if (emptyEl) {
			if (visibleCards.length === 0) {
				emptyEl.removeAttribute('hidden');
			} else {
				emptyEl.setAttribute('hidden', '');
			}
		}

		renderChips(chipsWrap, {
			activeCategory,
			catButtons,
			seasonChecks,
			activityChecks,
			priceRange,
			weightRange,
			stockToggle,
			onClear: (type, value) => {
				if (type === 'category') {
					setCategory('all');
				} else if (type === 'season') {
					const target = seasonChecks.find((c) => c.value === value);
					if (target) target.checked = false;
				} else if (type === 'activity') {
					const target = activityChecks.find((c) => c.value === value);
					if (target) target.checked = false;
				} else if (type === 'price' && priceRange) {
					priceRange.value = priceRange.max;
					priceRange.dispatchEvent(new Event('input'));
				} else if (type === 'weight' && weightRange) {
					weightRange.value = weightRange.max;
					weightRange.dispatchEvent(new Event('input'));
				} else if (type === 'stock' && stockToggle) {
					stockToggle.checked = false;
				}
				applyFilters();
			},
		});
	};

	const setCategory = (category) => {
		activeCategory = category;
		catButtons.forEach((btn) => {
			btn.setAttribute('aria-pressed', String(btn.dataset.filterCategory === category));
		});
	};

	const resetAll = () => {
		setCategory('all');
		seasonChecks.forEach((c) => { c.checked = false; });
		activityChecks.forEach((c) => { c.checked = false; });
		if (priceRange) {
			priceRange.value = priceRange.max;
			priceRange.dispatchEvent(new Event('input'));
		}
		if (weightRange) {
			weightRange.value = weightRange.max;
			weightRange.dispatchEvent(new Event('input'));
		}
		if (stockToggle) {
			stockToggle.checked = false;
		}
		if (sortSelect) {
			sortSelect.value = 'popular';
		}
		applyFilters();
	};

	catButtons.forEach((btn) => {
		btn.addEventListener('click', () => {
			setCategory(btn.dataset.filterCategory || 'all');
			applyFilters();
		});
	});

	[...seasonChecks, ...activityChecks].forEach((input) => {
		input.addEventListener('change', applyFilters);
	});

	if (priceRange) priceRange.addEventListener('input', applyFilters);
	if (weightRange) weightRange.addEventListener('input', applyFilters);
	if (stockToggle) stockToggle.addEventListener('change', applyFilters);
	if (sortSelect) sortSelect.addEventListener('change', applyFilters);

	resetButtons.forEach((btn) => {
		btn.addEventListener('click', resetAll);
	});

	applyFilters();
}

function initFilterDrawer(root) {
	const openBtn = root.querySelector('[data-filters-open]');
	const sidebar = root.querySelector('[data-filters-sidebar]');
	const backdrop = root.querySelector('[data-filters-backdrop]');
	const closeButtons = root.querySelectorAll('[data-filters-close]');
	if (!openBtn || !sidebar || !backdrop) {
		return;
	}

	const open = () => {
		sidebar.classList.add('is-open');
		backdrop.removeAttribute('hidden');
		openBtn.setAttribute('aria-expanded', 'true');
	};

	const close = () => {
		sidebar.classList.remove('is-open');
		backdrop.setAttribute('hidden', '');
		openBtn.setAttribute('aria-expanded', 'false');
	};

	openBtn.addEventListener('click', open);
	backdrop.addEventListener('click', close);
	closeButtons.forEach((btn) => btn.addEventListener('click', close));
	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
			close();
		}
	});
}

function sortCards(grid, cards, mode) {
	const sorted = [...cards].sort((a, b) => {
		if (mode === 'price-asc') {
			return Number(a.dataset.price) - Number(b.dataset.price);
		}
		if (mode === 'price-desc') {
			return Number(b.dataset.price) - Number(a.dataset.price);
		}
		if (mode === 'weight-asc') {
			return Number(a.dataset.weight) - Number(b.dataset.weight);
		}
		if (mode === 'rating-desc') {
			return Number(b.dataset.rating) - Number(a.dataset.rating);
		}
		return Number(a.dataset.order) - Number(b.dataset.order);
	});

	sorted.forEach((card) => grid.appendChild(card));
}

function renderChips(container, state) {
	if (!container) {
		return;
	}

	const chips = [];

	if (state.activeCategory !== 'all') {
		const btn = state.catButtons.find((b) => b.dataset.filterCategory === state.activeCategory);
		const label = btn ? btn.dataset.categoryLabel || state.activeCategory : state.activeCategory;
		chips.push({ type: 'category', value: state.activeCategory, label: `Категория: ${label}` });
	}

	state.seasonChecks.forEach((c) => {
		if (c.checked) {
			chips.push({ type: 'season', value: c.value, label: `Сезон: ${c.dataset.label || c.value}` });
		}
	});

	state.activityChecks.forEach((c) => {
		if (c.checked) {
			chips.push({ type: 'activity', value: c.value, label: `Назначение: ${c.dataset.label || c.value}` });
		}
	});

	if (state.priceRange && Number(state.priceRange.value) < Number(state.priceRange.max)) {
		const formatted = Number(state.priceRange.value).toLocaleString('ru-RU');
		chips.push({ type: 'price', value: 'price', label: `До ${formatted} ₽` });
	}

	if (state.weightRange && Number(state.weightRange.value) < Number(state.weightRange.max)) {
		const kg = (Number(state.weightRange.value) / 1000).toFixed(1).replace('.', ',');
		chips.push({ type: 'weight', value: 'weight', label: `Вес до ${kg} кг` });
	}

	if (state.stockToggle && state.stockToggle.checked) {
		chips.push({ type: 'stock', value: 'stock', label: 'Только в наличии' });
	}

	container.innerHTML = '';

	if (!chips.length) {
		container.setAttribute('hidden', '');
		return;
	}

	container.removeAttribute('hidden');

	chips.forEach((item) => {
		const chip = document.createElement('span');
		chip.className = 'chip chip--active';
		chip.textContent = item.label;

		const removeBtn = document.createElement('button');
		removeBtn.type = 'button';
		removeBtn.className = 'chip__remove';
		removeBtn.setAttribute('aria-label', `Сбросить фильтр: ${item.label}`);
		removeBtn.innerHTML = '<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M18 6L6 18M6 6l12 12"></path></svg>';
		removeBtn.addEventListener('click', () => state.onClear(item.type, item.value));

		chip.appendChild(removeBtn);
		container.appendChild(chip);
	});
}

function formatCount(count) {
	const mod10 = count % 10;
	const mod100 = count % 100;
	if (mod10 === 1 && mod100 !== 11) return `${count} товар`;
	if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return `${count} товара`;
	return `${count} товаров`;
}
