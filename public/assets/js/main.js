/*
Точка входа JS проекта NORDWAY.
Здесь только импорты модулей и их инициализация при DOMContentLoaded.
Никакой логики в этом файле быть не должно.
*/

import { initThemeToggle } from './modules/theme-toggle.js';
import { initConfirmSubmit } from './modules/confirm-submit.js';
import { initPasswordToggle } from './modules/password-toggle.js';
import { initCopyLink } from './modules/copy-link.js';
import { initSmtpForm } from './modules/smtp-form.js';
import { initNavCurrent } from './modules/nav-current.js';
import { initModal } from './modules/modal.js';
import { initTabs } from './modules/tabs.js';
import { initAccordion } from './modules/accordion.js';
import { initDsSidebar } from './modules/ds-sidebar.js';
import { initUiControls } from './modules/ui-controls.js';
import { initNotify } from './modules/notify.js';
import { initStoreNav } from './modules/store-nav.js';
import { initHeroSlider } from './modules/hero-slider.js';
import { initStoreActions } from './modules/store-actions.js';
import { initCatalogFilters } from './modules/catalog-filters.js';
import { initCompareTable } from './modules/compare-table.js';
import { initProductPage } from './modules/product-page.js';
import { initGearPlanner } from './modules/gear-planner.js';
import { initAdminUi } from './modules/admin-ui.js';

document.addEventListener('DOMContentLoaded', () => {
	initThemeToggle();
	initConfirmSubmit();
	initPasswordToggle();
	initCopyLink();
	initSmtpForm();
	initNavCurrent();
	initModal();
	initTabs();
	initAccordion();
	initDsSidebar();
	initUiControls();
	initNotify();
	initStoreNav();
	initHeroSlider();
	initStoreActions();
	initCatalogFilters();
	initCompareTable();
	initProductPage();
	initGearPlanner();
	initAdminUi();
});
