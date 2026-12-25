/*
Мобильный drawer фильтров и плавное прогрессивное обновление каталога
через fetch + history.pushState (/catalog, /catalog/{slug}).
При отключённом JS или ошибке сети сохраняется обычная GET-навигация.
*/

const CHECKBOX_DEBOUNCE_MS = 120;

export function initCatalogFilters() {
	const root = document.querySelector('[data-catalog]');
	if (!root) {
		return;
	}

	const drawer = initFilterDrawer(root);
	initProgressiveCatalog(root, drawer);
}

function initFilterDrawer(root) {
	const openBtn = root.querySelector('[data-filters-open]');
	const sidebar = root.querySelector('[data-filters-sidebar]');
	const backdrop = root.querySelector('[data-filters-backdrop]');
	const closeButtons = root.querySelectorAll('[data-filters-close]');
	if (!openBtn || !sidebar || !backdrop) {
		return { close: () => {} };
	}

	const open = () => {
		sidebar.classList.add('is-open');
		backdrop.removeAttribute('hidden');
		openBtn.setAttribute('aria-expanded', 'true');
		if (closeButtons.length) {
			closeButtons[0].focus();
		}
	};

	const close = (restoreFocus = false) => {
		if (!sidebar.classList.contains('is-open')) {
			return;
		}
		sidebar.classList.remove('is-open');
		backdrop.setAttribute('hidden', '');
		openBtn.setAttribute('aria-expanded', 'false');
		if (restoreFocus) {
			openBtn.focus();
		}
	};

	openBtn.addEventListener('click', open);
	backdrop.addEventListener('click', () => close(false));
	closeButtons.forEach((btn) => btn.addEventListener('click', () => close(true)));

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
			close(true);
		}
	});

	return { close };
}

function initProgressiveCatalog(root, drawer) {
	const form = root.querySelector('[data-catalog-form]');
	const resultsEl = root.querySelector('[data-catalog-results]');
	if (!form || !resultsEl) {
		return;
	}

	const sortSelect = root.querySelector('[data-catalog-sort]');
	let activeController = null;
	let debounceTimer = null;

	const buildTargetUrl = () => {
		const pairs = [];
		const searchInput = form.querySelector('[data-filter-search]');
		const priceRange = form.querySelector('[data-filter-price]');
		const weightRange = form.querySelector('[data-filter-weight]');
		const volumeRange = form.querySelector('[data-filter-volume]');

		if (searchInput && !searchInput.disabled && searchInput.value.trim() !== '') {
			pairs.push(`q=${encodeURIComponent(searchInput.value.trim())}`);
		}

		if (priceRange) {
			const value = Number(priceRange.value);
			const max = Number(priceRange.max);
			if (Number.isFinite(value) && value > 0 && value < max) {
				pairs.push(`price_max=${encodeURIComponent(String(value))}`);
			}
		}

		if (weightRange) {
			const value = Number(weightRange.value);
			const max = Number(weightRange.max);
			if (Number.isFinite(value) && value > 0 && value < max) {
				pairs.push(`weight_max=${encodeURIComponent(String(value))}`);
			}
		}

		if (volumeRange) {
			const value = Number(volumeRange.value);
			const max = Number(volumeRange.max);
			if (Number.isFinite(value) && value > 0 && value < max) {
				pairs.push(`volume_max=${encodeURIComponent(String(value))}`);
			}
		}

		form.querySelectorAll('input[name="season[]"]:checked').forEach((input) => {
			if (input.value) {
				pairs.push(`season[]=${encodeURIComponent(input.value)}`);
			}
		});

		form.querySelectorAll('input[name="purpose[]"]:checked').forEach((input) => {
			if (input.value) {
				pairs.push(`purpose[]=${encodeURIComponent(input.value)}`);
			}
		});

		if (sortSelect && sortSelect.value && sortSelect.value !== 'new') {
			pairs.push(`sort=${encodeURIComponent(sortSelect.value)}`);
		}

		const action = form.getAttribute('action') || window.location.pathname;
		return pairs.length ? `${action}?${pairs.join('&')}` : action;
	};

	const navigateCatalog = async (url, options = {}) => {
		const {
			pushHistory = true,
			syncControls = true,
			scrollToTop = false,
			closeDrawer = false,
		} = options;

		if (debounceTimer !== null) {
			window.clearTimeout(debounceTimer);
			debounceTimer = null;
		}

		if (activeController) {
			activeController.abort();
		}

		activeController = new AbortController();
		const { signal } = activeController;

		resultsEl.classList.add('is-loading');
		resultsEl.setAttribute('aria-busy', 'true');

		try {
			const response = await fetch(url, {
				method: 'GET',
				headers: { 'X-Requested-With': 'fetch' },
				signal,
			});

			if (!response.ok) {
				window.location.assign(url);
				return;
			}

			const html = await response.text();
			if (signal.aborted) {
				return;
			}

			const parsedDoc = new DOMParser().parseFromString(html, 'text/html');
			const nextResults = parsedDoc.querySelector('[data-catalog-results]');
			if (!nextResults) {
				window.location.assign(url);
				return;
			}

			applyCatalogUpdate(root, form, sortSelect, parsedDoc, syncControls);

			const finalUrl = response.url || url;
			if (pushHistory && finalUrl !== window.location.href) {
				window.history.pushState({ catalogUrl: finalUrl }, '', finalUrl);
			}

			if (closeDrawer) {
				drawer.close(false);
			}

			if (scrollToTop) {
				scrollCatalogIntoView(root);
			}
		} catch (error) {
			if (error && error.name === 'AbortError') {
				return;
			}
			console.error('Catalog fetch error:', error);
			window.location.assign(url);
		} finally {
			if (activeController && activeController.signal === signal) {
				resultsEl.classList.remove('is-loading');
				resultsEl.removeAttribute('aria-busy');
				activeController = null;
			}
		}
	};

	form.addEventListener('change', (event) => {
		const target = event.target;
		const isCheckbox = target instanceof HTMLInputElement && target.type === 'checkbox';

		if (isCheckbox) {
			if (debounceTimer !== null) {
				window.clearTimeout(debounceTimer);
			}
			debounceTimer = window.setTimeout(() => {
				debounceTimer = null;
				navigateCatalog(buildTargetUrl(), {
					pushHistory: true,
					syncControls: false,
				});
			}, CHECKBOX_DEBOUNCE_MS);
			return;
		}

		navigateCatalog(buildTargetUrl(), {
			pushHistory: true,
			syncControls: false,
		});
	});

	if (sortSelect && !form.contains(sortSelect)) {
		sortSelect.addEventListener('change', () => {
			navigateCatalog(buildTargetUrl(), {
				pushHistory: true,
				syncControls: false,
			});
		});
	}

	form.addEventListener('submit', (event) => {
		event.preventDefault();
		navigateCatalog(buildTargetUrl(), {
			pushHistory: true,
			syncControls: false,
		});
	});

	root.addEventListener('click', (event) => {
		if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		const link = event.target instanceof Element ? event.target.closest('a[data-catalog-link]') : null;
		if (!link || !link.href) {
			return;
		}

		const targetUrl = new URL(link.href, window.location.href);
		if (targetUrl.origin !== window.location.origin) {
			return;
		}

		event.preventDefault();

		const isCategoryOrReset = link.hasAttribute('data-catalog-category-link') || link.hasAttribute('data-catalog-reset');
		const shouldScrollTop = link.dataset.catalogScroll === 'top' || link.hasAttribute('data-catalog-category-link');

		navigateCatalog(targetUrl.href, {
			pushHistory: true,
			syncControls: true,
			scrollToTop: shouldScrollTop,
			closeDrawer: isCategoryOrReset,
		});
	});

	window.addEventListener('popstate', () => {
		navigateCatalog(window.location.href, {
			pushHistory: false,
			syncControls: true,
			scrollToTop: false,
		});
	});
}

function applyCatalogUpdate(root, form, sortSelect, nextDoc, syncControls) {
	if (nextDoc.title) {
		document.title = nextDoc.title;
	}

	syncCanonicalLink(nextDoc);

	const curBreadcrumbs = root.querySelector('[data-catalog-breadcrumbs]');
	const nextBreadcrumbs = nextDoc.querySelector('[data-catalog-breadcrumbs]');
	if (curBreadcrumbs && nextBreadcrumbs && curBreadcrumbs.innerHTML !== nextBreadcrumbs.innerHTML) {
		curBreadcrumbs.innerHTML = nextBreadcrumbs.innerHTML;
	}

	const curHero = root.querySelector('[data-catalog-hero]');
	const nextHero = nextDoc.querySelector('[data-catalog-hero]');
	if (curHero && nextHero) {
		const curTitle = curHero.querySelector('.catalog-hero__title');
		const nextTitle = nextHero.querySelector('.catalog-hero__title');
		if (curTitle && nextTitle && curTitle.textContent !== nextTitle.textContent) {
			curTitle.textContent = nextTitle.textContent;
		}

		const curSubtitle = curHero.querySelector('.catalog-hero__subtitle');
		const nextSubtitle = nextHero.querySelector('.catalog-hero__subtitle');
		if (curSubtitle && nextSubtitle && curSubtitle.textContent !== nextSubtitle.textContent) {
			curSubtitle.textContent = nextSubtitle.textContent;
		}

		const curCount = curHero.querySelector('[data-catalog-count]');
		const nextCount = nextHero.querySelector('[data-catalog-count]');
		if (curCount && nextCount && curCount.textContent !== nextCount.textContent) {
			curCount.textContent = nextCount.textContent;
		}
	}

	const curResults = root.querySelector('[data-catalog-results]');
	const nextResults = nextDoc.querySelector('[data-catalog-results]');
	if (curResults && nextResults) {
		curResults.innerHTML = nextResults.innerHTML;
	}

	const nextForm = nextDoc.querySelector('[data-catalog-form]');
	if (!nextForm) {
		return;
	}

	const nextAction = nextForm.getAttribute('action');
	if (nextAction) {
		form.setAttribute('action', nextAction);
	}

	const curCats = form.querySelector('[data-catalog-categories]');
	const nextCats = nextForm.querySelector('[data-catalog-categories]');
	if (curCats && nextCats && curCats.innerHTML !== nextCats.innerHTML) {
		curCats.innerHTML = nextCats.innerHTML;
	}

	const curReset = form.querySelector('[data-catalog-reset]');
	const nextReset = nextForm.querySelector('[data-catalog-reset]');
	if (curReset && nextReset) {
		const nextHref = nextReset.getAttribute('href');
		if (nextHref) {
			curReset.setAttribute('href', nextHref);
		}
	}

	const curSearch = form.querySelector('[data-filter-search]');
	const nextSearch = nextForm.querySelector('[data-filter-search]');
	if (curSearch && nextSearch) {
		curSearch.value = nextSearch.value;
		curSearch.disabled = nextSearch.disabled;
	}

	const curHeaderSearch = document.querySelector('[data-search-input]');
	const nextHeaderSearch = nextDoc.querySelector('[data-search-input]');
	if (curHeaderSearch && nextHeaderSearch && document.activeElement !== curHeaderSearch) {
		curHeaderSearch.value = nextHeaderSearch.value;
	}

	if (syncControls) {
		syncSliderGroup(form, nextForm, '[data-catalog-price-group]', '[data-filter-price]');
		syncSliderGroup(form, nextForm, '[data-catalog-weight-group]', '[data-filter-weight]');
		syncSliderGroup(form, nextForm, '[data-catalog-volume-group]', '[data-filter-volume]');
		syncCheckboxes(form, nextForm, 'season[]');
		syncCheckboxes(form, nextForm, 'purpose[]');

		const nextSort = nextDoc.querySelector('[data-catalog-sort]');
		if (sortSelect && nextSort) {
			sortSelect.value = nextSort.value;
		}
	}
}

function syncSliderGroup(curForm, nextForm, groupSelector, inputSelector) {
	const curGroup = curForm.querySelector(groupSelector);
	const nextGroup = nextForm.querySelector(groupSelector);
	if (!curGroup || !nextGroup) {
		return;
	}

	const nextInput = nextGroup.querySelector(inputSelector);
	if (!nextInput) {
		curGroup.setAttribute('hidden', '');
		curGroup.innerHTML = '';
		return;
	}

	curGroup.removeAttribute('hidden');
	const curInput = curGroup.querySelector(inputSelector);

	if (!curInput) {
		curGroup.innerHTML = nextGroup.innerHTML;
		const inserted = curGroup.querySelector(inputSelector);
		if (inserted) {
			bindSliderOutput(inserted);
		}
		return;
	}

	curInput.min = nextInput.min;
	curInput.max = nextInput.max;
	curInput.step = nextInput.step;
	curInput.value = nextInput.value;
	curInput.dispatchEvent(new Event('input'));
}

function bindSliderOutput(slider) {
	const outputId = slider.dataset.rangeOutput;
	if (!outputId) {
		return;
	}
	const output = document.getElementById(outputId);
	if (!output) {
		return;
	}
	const unit = slider.dataset.rangeUnit || '';
	const update = () => {
		const formatted = Number(slider.value).toLocaleString('ru-RU');
		output.textContent = unit ? `${formatted} ${unit}` : formatted;
	};
	slider.addEventListener('input', update);
	update();
}

function syncCheckboxes(curForm, nextForm, name) {
	const checkedValues = new Set(
		Array.from(nextForm.querySelectorAll(`input[name="${name}"]:checked`)).map((el) => el.value)
	);
	curForm.querySelectorAll(`input[name="${name}"]`).forEach((input) => {
		input.checked = checkedValues.has(input.value);
	});
}

function syncCanonicalLink(nextDoc) {
	const curCanonical = document.head.querySelector('link[rel="canonical"]');
	const nextCanonical = nextDoc.head.querySelector('link[rel="canonical"]');

	if (nextCanonical) {
		const href = nextCanonical.getAttribute('href');
		if (!href) {
			return;
		}
		if (curCanonical) {
			curCanonical.setAttribute('href', href);
		} else {
			const link = document.createElement('link');
			link.rel = 'canonical';
			link.href = href;
			document.head.appendChild(link);
		}
	} else if (curCanonical) {
		curCanonical.remove();
	}
}

function scrollCatalogIntoView(root) {
	const hero = root.querySelector('[data-catalog-hero]');
	if (!hero) {
		return;
	}

	const rect = hero.getBoundingClientRect();
	if (rect.top >= 0) {
		return;
	}

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	hero.scrollIntoView({
		behavior: reducedMotion ? 'auto' : 'smooth',
		block: 'start',
	});
}
