/*
Слайдер Hero-баннера на главной странице ([data-hero-slider]).
Плавный кроссфейд слайдов по точкам, клавишам ArrowLeft / ArrowRight
и мягкая автосмена с паузой при наведении или фокусе.
*/

const AUTOPLAY_INTERVAL_MS = 6500;

export function initHeroSlider() {
	const slider = document.querySelector('[data-hero-slider]');
	if (!slider) {
		return;
	}

	const slides = Array.from(slider.querySelectorAll('[data-hero-slide]'));
	const dots = Array.from(slider.querySelectorAll('[data-hero-dot]'));
	if (!slides.length || !dots.length) {
		return;
	}

	let currentIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));
	if (currentIndex < 0) {
		currentIndex = 0;
	}

	let autoplayTimer = null;

	const showSlide = (nextIndex) => {
		currentIndex = (nextIndex + slides.length) % slides.length;

		slides.forEach((slide, index) => {
			const isActive = index === currentIndex;
			slide.classList.toggle('is-active', isActive);
			slide.setAttribute('aria-hidden', String(!isActive));
			slide.inert = !isActive;
		});

		dots.forEach((dot, index) => {
			const isActive = index === currentIndex;
			dot.setAttribute('aria-selected', String(isActive));
			dot.tabIndex = isActive ? 0 : -1;
		});
	};

	const stopAutoplay = () => {
		if (autoplayTimer) {
			window.clearInterval(autoplayTimer);
			autoplayTimer = null;
		}
	};

	const startAutoplay = () => {
		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return;
		}
		stopAutoplay();
		autoplayTimer = window.setInterval(() => {
			showSlide(currentIndex + 1);
		}, AUTOPLAY_INTERVAL_MS);
	};

	dots.forEach((dot, index) => {
		dot.addEventListener('click', () => {
			showSlide(index);
			startAutoplay();
		});
		dot.addEventListener('keydown', (event) => {
			if (event.key === 'ArrowRight') {
				event.preventDefault();
				showSlide(index + 1);
				dots[(index + 1) % dots.length].focus();
				startAutoplay();
			} else if (event.key === 'ArrowLeft') {
				event.preventDefault();
				showSlide(index - 1);
				dots[(index - 1 + dots.length) % dots.length].focus();
				startAutoplay();
			}
		});
	});

	slider.addEventListener('mouseenter', stopAutoplay);
	slider.addEventListener('mouseleave', startAutoplay);
	slider.addEventListener('focusin', stopAutoplay);
	slider.addEventListener('focusout', (event) => {
		if (!slider.contains(event.relatedTarget)) {
			startAutoplay();
		}
	});

	showSlide(currentIndex);
	startAutoplay();
}
