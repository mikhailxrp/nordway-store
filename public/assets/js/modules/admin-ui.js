/*
Интерактивность прототипов админ-панели NORDWAY:
— мобильное меню-сайдбар ([data-admin-nav-open]);
— фильтрация и поиск в таблице товаров ([data-admin-products]);
— добавление и удаление модификаций в форме товара ([data-variants-list]);
— демо-валидация формы входа и сохранения товара.
*/

import { notify } from './notify.js';

export function initAdminUi() {
	initAdminSidebar();
	initAdminProductsFilter();
	initAdminVariants();
	initAdminForms();
}

function initAdminSidebar() {
	const openBtn = document.querySelector('[data-admin-nav-open]');
	const sidebar = document.querySelector('[data-admin-sidebar]');
	const backdrop = document.querySelector('[data-admin-backdrop]');
	const closeButtons = document.querySelectorAll('[data-admin-nav-close]');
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

function initAdminProductsFilter() {
	const root = document.querySelector('[data-admin-products]');
	if (!root) {
		return;
	}

	const searchInput = root.querySelector('[data-admin-search]');
	const catSelect = root.querySelector('[data-admin-category]');
	const statusSelect = root.querySelector('[data-admin-status]');
	const rows = Array.from(root.querySelectorAll('[data-admin-product-row]'));
	const countEl = root.querySelector('[data-admin-products-count]');
	const resetBtn = root.querySelector('[data-admin-reset]');
	const selectAll = root.querySelector('[data-select-all]');

	const filterRows = () => {
		const query = (searchInput?.value || '').trim().toLowerCase();
		const cat = catSelect?.value || 'all';
		const status = statusSelect?.value || 'all';
		let visible = 0;

		rows.forEach((row) => {
			const hay = (row.dataset.search || '').toLowerCase();
			const rowCat = row.dataset.category || '';
			const rowStatus = row.dataset.status || '';

			const ok = (!query || hay.includes(query))
				&& (cat === 'all' || rowCat === cat)
				&& (status === 'all' || rowStatus === status);

			if (ok) {
				row.removeAttribute('hidden');
				visible += 1;
			} else {
				row.setAttribute('hidden', '');
			}
		});

		if (countEl) {
			countEl.textContent = `Показано ${visible} из ${rows.length}`;
		}
	};

	if (searchInput) searchInput.addEventListener('input', filterRows);
	if (catSelect) catSelect.addEventListener('change', filterRows);
	if (statusSelect) statusSelect.addEventListener('change', filterRows);

	if (resetBtn) {
		resetBtn.addEventListener('click', () => {
			if (searchInput) searchInput.value = '';
			if (catSelect) catSelect.value = 'all';
			if (statusSelect) statusSelect.value = 'all';
			filterRows();
		});
	}

	if (selectAll) {
		selectAll.addEventListener('change', () => {
			root.querySelectorAll('[data-row-check]').forEach((cb) => {
				cb.checked = selectAll.checked;
			});
		});
	}

	filterRows();
}

function initAdminVariants() {
	const list = document.querySelector('[data-variants-list]');
	const addBtn = document.querySelector('[data-variant-add]');
	const template = document.getElementById('variant-row-template');
	if (!list || !addBtn || !template) {
		return;
	}

	let nextIndex = list.querySelectorAll('[data-variant-row]').length;

	addBtn.addEventListener('click', () => {
		const fragment = template.content.cloneNode(true);
		const rowIndex = nextIndex++;

		fragment.querySelectorAll('[data-var-input]').forEach((input) => {
			const key = input.dataset.varInput;
			const fieldId = `var-${key}-new-${rowIndex}`;
			input.id = fieldId;
			const label = fragment.querySelector(`[data-var-label="${key}"]`);
			if (label) {
				label.setAttribute('for', fieldId);
			}
		});

		list.appendChild(fragment);
		const addedRow = list.lastElementChild;
		const firstInput = addedRow?.querySelector('input:not([type="hidden"])');
		if (firstInput) {
			firstInput.focus();
		}
		notify('Добавлена строка варианта товара.', 'info');
	});

	list.addEventListener('click', (event) => {
		const removeBtn = event.target.closest('[data-variant-remove]');
		if (!removeBtn) {
			return;
		}
		const row = removeBtn.closest('[data-variant-row]');
		if (row) {
			row.remove();
			notify('Вариант удалён из формы. Сохраните товар для применения изменений.', 'info');
		}
	});
}

function initAdminForms() {
	const productForm = document.querySelector('[data-admin-product-form]');
	if (productForm) {
		productForm.addEventListener('submit', (event) => {
			event.preventDefault();
			const titleInput = productForm.querySelector('#product-title');
			if (titleInput && !titleInput.value.trim()) {
				titleInput.setAttribute('aria-invalid', 'true');
				titleInput.focus();
				notify('Укажите название товара перед сохранением.', 'error');
				return;
			}
			if (titleInput) titleInput.removeAttribute('aria-invalid');
			notify('Изменения товара «Рюкзак NORDWAY Traverse 65» сохранены.', 'success');
		});
	}

	const loginForm = document.querySelector('[data-admin-login-form]');
	if (loginForm) {
		loginForm.addEventListener('submit', (event) => {
			event.preventDefault();
			const email = loginForm.querySelector('#admin-email');
			const pass = loginForm.querySelector('#admin-password');
			const errorBox = loginForm.querySelector('[data-login-error]');

			if (!email?.value.trim() || !pass?.value.trim()) {
				if (errorBox) {
					errorBox.textContent = 'Введите электронную почту и пароль администратора.';
					errorBox.removeAttribute('hidden');
				}
				return;
			}

			if (errorBox) {
				errorBox.setAttribute('hidden', '');
			}
			window.location.href = 'dashboard.html';
		});
	}
}
