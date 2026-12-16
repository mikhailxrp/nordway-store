/*
Интерактивные UI-контролы:
— закрытие dismissible-уведомлений ([data-alert-close]);
— показ всплывающего toast-уведомления ([data-toast-trigger]);
— счётчики количества ([data-counter]);
— отображение значения range-слайдера ([data-range-output]).
*/

import { notify } from './notify.js';

export function initUiControls() {
	initDismissibleAlerts();
	initToastTriggers();
	initCounters();
	initRangeOutputs();
}

function initDismissibleAlerts() {
	const buttons = document.querySelectorAll('[data-alert-close]');
	if (!buttons.length) {
		return;
	}

	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			const alert = button.closest('[data-alert]');
			if (alert) {
				alert.setAttribute('hidden', '');
			}
		});
	});
}

function initToastTriggers() {
	const triggers = document.querySelectorAll('[data-toast-trigger]');
	if (!triggers.length) {
		return;
	}

	triggers.forEach((trigger) => {
		trigger.addEventListener('click', () => {
			const variant = trigger.dataset.toastVariant || 'info';
			const message = trigger.dataset.toastMessage || 'Действие выполнено.';
			notify(message, variant);
		});
	});
}

function initCounters() {
	const counters = document.querySelectorAll('[data-counter]');
	if (!counters.length) {
		return;
	}

	counters.forEach((counter) => {
		const dec = counter.querySelector('[data-counter-dec]');
		const inc = counter.querySelector('[data-counter-inc]');
		const input = counter.querySelector('[data-counter-value]');
		if (!dec || !inc || !input) {
			return;
		}

		const min = Number(input.min || 1);
		const max = Number(input.max || 99);

		dec.addEventListener('click', () => {
			const next = Math.max(min, Number(input.value || min) - 1);
			input.value = String(next);
		});

		inc.addEventListener('click', () => {
			const next = Math.min(max, Number(input.value || min) + 1);
			input.value = String(next);
		});
	});
}

function initRangeOutputs() {
	const sliders = document.querySelectorAll('[data-range-output]');
	if (!sliders.length) {
		return;
	}

	sliders.forEach((slider) => {
		const output = document.getElementById(slider.dataset.rangeOutput);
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
	});
}
