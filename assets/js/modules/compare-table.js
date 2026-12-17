/*
Таблица сравнения товаров (/compare):
— переключатель «Показать только отличия» ([data-compare-diff-toggle]) скрывает
  строки без .comparison-table__diff и показывает подсказку, если все параметры совпадают;
— на ширине ≤ 768px при 3–4 моделях селекты [data-compare-slot] выбирают пару моделей
  бок о бок без горизонтального скролла и пересчитывают отличия именно для выбранной пары.
*/

const PAIR_MEDIA_QUERY = '(max-width: 768px)';

export function initCompareTable() {
	const table = document.querySelector('[data-compare-table]');
	if (!table) {
		return;
	}

	const toggle = document.querySelector('[data-compare-diff-toggle]');
	const rows = Array.from(table.querySelectorAll('tbody tr[data-compare-row]'));
	const noDiffRow = table.querySelector('[data-compare-no-diff]');
	const slotSelects = Array.from(document.querySelectorAll('[data-compare-slot]'));
	const colCells = Array.from(table.querySelectorAll('[data-compare-col]'));
	const mediaQuery = window.matchMedia(PAIR_MEDIA_QUERY);

	let activeSlots = [0, 1];

	const applyPairSlots = () => {
		if (!slotSelects.length) {
			return;
		}

		const [leftCol, rightCol] = activeSlots;

		colCells.forEach((cell) => {
			const colIndex = Number(cell.dataset.compareCol);
			cell.classList.remove('is-mobile-slot-0', 'is-mobile-slot-1', 'is-mobile-hidden');

			if (colIndex === leftCol) {
				cell.classList.add('is-mobile-slot-0');
			} else if (colIndex === rightCol) {
				cell.classList.add('is-mobile-slot-1');
			} else {
				cell.classList.add('is-mobile-hidden');
			}
		});
	};

	const syncDiffHighlights = () => {
		const isPairMode = mediaQuery.matches && slotSelects.length === 2;

		rows.forEach((row) => {
			const cells = Array.from(row.querySelectorAll('td[data-compare-col]'));
			if (!cells.length) {
				return;
			}

			let isDiff = row.dataset.compareAllDiff === '1';

			if (isPairMode) {
				const visibleValues = activeSlots
					.map((slotIndex) => {
						const cell = cells.find((el) => Number(el.dataset.compareCol) === slotIndex);
						return cell ? cell.textContent.trim() : '';
					});
				isDiff = visibleValues.length > 1 && new Set(visibleValues).size > 1;
			}

			cells.forEach((cell) => {
				cell.classList.toggle('comparison-table__diff', isDiff);
			});
		});
	};

	const applyFilter = () => {
		if (!toggle || !rows.length) {
			return;
		}

		const onlyDiff = toggle.checked;
		let visibleCount = 0;

		rows.forEach((row) => {
			const hasDiff = row.querySelector('.comparison-table__diff') !== null;
			if (onlyDiff && !hasDiff) {
				row.setAttribute('hidden', '');
			} else {
				row.removeAttribute('hidden');
				visibleCount++;
			}
		});

		if (noDiffRow) {
			if (onlyDiff && visibleCount === 0) {
				noDiffRow.removeAttribute('hidden');
			} else {
				noDiffRow.setAttribute('hidden', '');
			}
		}
	};

	const updateView = () => {
		applyPairSlots();
		syncDiffHighlights();
		applyFilter();
	};

	if (slotSelects.length === 2) {
		const [leftSelect, rightSelect] = slotSelects;
		activeSlots = [Number(leftSelect.value) || 0, Number(rightSelect.value) || 1];

		leftSelect.addEventListener('change', () => {
			const nextLeft = Number(leftSelect.value);
			if (nextLeft === activeSlots[1]) {
				activeSlots[1] = activeSlots[0];
				rightSelect.value = String(activeSlots[1]);
			}
			activeSlots[0] = nextLeft;
			updateView();
		});

		rightSelect.addEventListener('change', () => {
			const nextRight = Number(rightSelect.value);
			if (nextRight === activeSlots[0]) {
				activeSlots[0] = activeSlots[1];
				leftSelect.value = String(activeSlots[0]);
			}
			activeSlots[1] = nextRight;
			updateView();
		});
	}

	if (toggle) {
		toggle.addEventListener('change', applyFilter);
	}

	mediaQuery.addEventListener('change', updateView);
	updateView();
}
