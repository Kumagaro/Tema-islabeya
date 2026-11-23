/**
 * Listados: altura de la barra fija, panel de filtros flotante en móvil, cierre del menú de orden y
 * aplicación inmediata de las casillas. Sin JS todo funciona con enlaces y formularios GET (RF-213.CA1).
 *
 * @see RF-213, T036
 */
(function () {
	'use strict';

	const root = document.documentElement;
	const bar = document.querySelector('[data-islabeya-listbar]');
	const panel = document.querySelector('[data-islabeya-filters]');
	const toggle = document.querySelector('[data-islabeya-filters-toggle]');
	const back = document.querySelector('[data-islabeya-filters-back]');
	const sort = document.querySelector('[data-islabeya-sort]');
	const form = document.querySelector('[data-islabeya-filters-form]');

	// Altura de la barra: coloca el panel lateral, el panel móvil y el aviso para visitantes.
	if (bar) {
		const setHeight = () =>
			root.style.setProperty(
				'--islabeya-listbar-h',
				bar.offsetHeight + 'px'
			);
		setHeight();
		if ('ResizeObserver' in window) {
			new ResizeObserver(setHeight).observe(bar);
		}
	}

	// ---------- Orden ----------
	const closeSort = (returnFocus) => {
		if (!sort || !sort.open) {
			return;
		}
		sort.open = false;
		if (returnFocus) {
			sort.querySelector('summary').focus();
		}
	};

	// ---------- Panel de filtros (móvil) ----------
	const isOpen = () => panel && panel.dataset.open === 'true';
	const setOpen = (open, returnFocus) => {
		if (!panel || !toggle) {
			return;
		}
		panel.dataset.open = open ? 'true' : 'false';
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		if (back) {
			back.hidden = !open;
		}
		if (open) {
			closeSort(false);
		} else if (returnFocus) {
			toggle.focus();
		}
	};

	if (toggle) {
		toggle.addEventListener('click', () => setOpen(!isOpen(), false));
	}
	if (back) {
		back.addEventListener('click', () => setOpen(false, false));
	}
	if (sort) {
		sort.addEventListener('toggle', () => {
			if (sort.open) {
				setOpen(false, false);
			}
		});
	}

	document.addEventListener('keydown', (e) => {
		if (e.key !== 'Escape') {
			return;
		}
		if (sort && sort.open) {
			closeSort(true);
		} else if (isOpen()) {
			setOpen(false, true);
		}
	});

	document.addEventListener('click', (e) => {
		if (sort && sort.open && !sort.contains(e.target)) {
			closeSort(false);
		}
	});

	// Si se pasa a escritorio con el panel abierto, se cierra (allí está siempre a la vista).
	const desktop = window.matchMedia('(min-width: 700px)');
	desktop.addEventListener('change', () => {
		if (desktop.matches) {
			setOpen(false, false);
		}
	});

	// ---------- Casillas: se aplican al marcarlas ----------
	if (form) {
		form.addEventListener('change', (e) => {
			if (e.target.matches('input[type="checkbox"]')) {
				form.submit();
			}
		});
	}
})();
