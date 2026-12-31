/**
 * Listados: altura de la barra fija, panel de filtros flotante en móvil y tablet, cierre del menú de orden y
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

	// ---------- Panel de filtros (móvil y tablet) ----------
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
	const desktop = window.matchMedia('(min-width: 1200px)');
	desktop.addEventListener('change', () => {
		if (desktop.matches) {
			setOpen(false, false);
		}
	});

	// ---------- Casillas y provincia: se aplican al elegirlas ----------
	if (form) {
		form.addEventListener('change', (e) => {
			if (form.dataset.preload) {
				return;
			}
			if (e.target.matches('input[type="checkbox"], [data-islabeya-entrega]')) {
				form.submit();
			}
		});
	}

	// ---------- Entrega en: provincia recordada ----------
	// Solo precarga el control y ofrece el chip: el servidor filtra únicamente con ?entrega= (el HTML no varía por cookie).
	const KEY = 'islabeya.provincia';
	const select = document.querySelector('[data-islabeya-entrega]');
	const chip = document.querySelector('[data-islabeya-entrega-chip]');
	const live = document.querySelector('[data-islabeya-entrega-live]');
	const store = {
		get() {
			try {
				return window.localStorage.getItem(KEY) || '';
			} catch (e) {
				return '';
			}
		},
		set(v) {
			try {
				if (v) {
					window.localStorage.setItem(KEY, v);
				} else {
					window.localStorage.removeItem(KEY);
				}
			} catch (e) {
				// Sin almacenamiento: la preferencia no se recuerda.
			}
		},
	};
	if (select) {
		const active = select.value;
		const saved = store.get();
		const option = (v) =>
			Array.from(select.options).find((o) => o.value === v && v);
		if (active) {
			store.set(active); // La URL lleva la elección del usuario.
		} else if (saved && option(saved) && chip) {
			const url = new URL(window.location.href);
			url.searchParams.delete('paged');
			url.searchParams.set('entrega', saved);
			form.dataset.preload = '1';
			select.value = saved;
			select.dispatchEvent(new Event('change', { bubbles: true }));
			delete form.dataset.preload;
			chip.querySelector('[data-islabeya-entrega-name]').textContent =
				option(saved).textContent.replace(/\s*\(\d+\)$/, '');
			chip.querySelector('[data-islabeya-entrega-ver]').href = url.href;
			chip.classList.add('is-on');
			chip.removeAttribute('aria-hidden');
		}
		if (chip) {
			chip.querySelector('[data-islabeya-entrega-quitar]').addEventListener(
				'click',
				() => {
					store.set('');
					form.dataset.preload = '1';
					select.value = '';
					select.dispatchEvent(new Event('change', { bubbles: true }));
					delete form.dataset.preload;
					chip.classList.remove('is-on');
					chip.setAttribute('aria-hidden', 'true');
					if (live) {
						live.textContent = 'Se quitó la provincia recordada.';
					}
					select.focus();
				}
			);
		}
		const clear = document.querySelector('[data-islabeya-entrega-clear]');
		if (clear) {
			clear.addEventListener('click', () => store.set(''));
		}
	}
})();
