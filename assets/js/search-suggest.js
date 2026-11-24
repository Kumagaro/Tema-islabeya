/**
 * Sugerencias del buscador (RF-225): desde 2 caracteres y tras 250 ms sin escribir, hasta 6 productos con su
 * precio, "Sin coincidencias para …" y "Ver todos los resultados". Patrón combobox de ARIA: flechas para
 * moverse, Intro para abrir, Escape para cerrar; el número de resultados se anuncia. Sin JS, el formulario
 * busca igual (CA4).
 *
 * @see RF-225, DT-09
 */
(function () {
	'use strict';

	const cfg = window.islabeyaSearch;
	const box = document.getElementById('islabeya-search');
	const input = document.getElementById('islabeya-search-input');
	if (!cfg || !box || !input) {
		return;
	}
	const form = input.form;

	const list = document.createElement('div');
	list.id = 'islabeya-search-list';
	list.className = 'islabeya-suggest';
	list.setAttribute('role', 'listbox');
	list.setAttribute('aria-label', cfg.label);
	list.hidden = true;
	const live = document.createElement('div');
	live.className = 'islabeya-sr-only';
	live.setAttribute('aria-live', 'polite');
	box.append(list, live);

	input.setAttribute('role', 'combobox');
	input.setAttribute('aria-autocomplete', 'list');
	input.setAttribute('aria-controls', list.id);
	input.setAttribute('aria-expanded', 'false');

	let timer = 0;
	let seq = 0;
	let active = -1;
	const cache = new Map();

	const options = () => Array.from(list.querySelectorAll('[role="option"]'));

	const close = () => {
		list.hidden = true;
		input.setAttribute('aria-expanded', 'false');
		input.removeAttribute('aria-activedescendant');
		active = -1;
	};

	const setActive = (i) => {
		const opts = options();
		if (!opts.length) {
			return;
		}
		active = (i + opts.length) % opts.length;
		opts.forEach((o, n) =>
			o.setAttribute('aria-selected', n === active ? 'true' : 'false')
		);
		input.setAttribute('aria-activedescendant', opts[active].id);
		opts[active].scrollIntoView({ block: 'nearest' });
	};

	const option = (id, cls) => {
		const o = document.createElement('a');
		o.id = id;
		o.className = cls;
		o.setAttribute('role', 'option');
		o.setAttribute('aria-selected', 'false');
		o.tabIndex = -1;
		// Que el clic no quite el foco del campo antes de navegar.
		o.addEventListener('mousedown', (e) => e.preventDefault());
		return o;
	};

	const render = (q, items, failed) => {
		list.textContent = '';
		items.forEach((it, i) => {
			const o = option('islabeya-sug-' + i, 'islabeya-suggest__row');
			o.href = it.url;
			const icon = box.querySelector('.islabeya-search__submit svg');
			if (icon) {
				const svg = icon.cloneNode(true);
				svg.setAttribute(
					'class',
					'islabeya-icon islabeya-suggest__icon'
				);
				o.append(svg);
			}
			const name = document.createElement('span');
			name.className = 'islabeya-suggest__name';
			name.textContent = it.name;
			const price = document.createElement('span');
			price.className = 'islabeya-suggest__price';
			// Como la REF, solo el precio vigente y como texto (el rebajado si hay oferta).
			const doc = new DOMParser().parseFromString(
				it.price_html,
				'text/html'
			);
			const now = doc.querySelector('ins') || doc.body;
			price.textContent = now.textContent.replace(/\s+/g, ' ').trim();
			o.append(name, price);
			list.append(o);
		});
		if (!items.length) {
			const none = document.createElement('div');
			none.className = 'islabeya-suggest__none';
			none.textContent = failed ? cfg.failure : cfg.none.replace('%s', q);
			list.append(none);
		}
		const all = option('islabeya-sug-all', 'islabeya-suggest__all');
		all.href =
			form.action +
			(form.action.includes('?') ? '&' : '?') +
			new URLSearchParams(new FormData(form)).toString();
		all.textContent = cfg.all;
		list.append(all);
		list.hidden = false;
		input.setAttribute('aria-expanded', 'true');
		active = -1;
		input.removeAttribute('aria-activedescendant');
		let announce = cfg.none.replace('%s', q);
		if (failed) {
			announce = cfg.failure;
		} else if (items.length) {
			announce = cfg.count.replace('%d', items.length);
		}
		live.textContent = announce;
	};

	const lookup = (q) => {
		const key = q.toLowerCase();
		if (cache.has(key)) {
			render(q, cache.get(key), false);
			return;
		}
		const mine = ++seq;
		fetch(
			cfg.url +
				'?action=islabeya_search_suggest&q=' +
				encodeURIComponent(q),
			{ credentials: 'same-origin' }
		)
			.then((r) => r.json())
			.then((res) => {
				if (mine !== seq) {
					return;
				}
				if (!res.success) {
					throw new Error();
				}
				cache.set(key, res.data.items);
				render(q, res.data.items, false);
			})
			.catch(() => {
				if (mine === seq) {
					render(q, [], true);
				}
			});
	};

	input.addEventListener('input', () => {
		clearTimeout(timer);
		const q = input.value.trim();
		if (q.length < 2) {
			seq++;
			close();
			return;
		}
		timer = setTimeout(() => lookup(q), 250);
	});

	input.addEventListener('keydown', (e) => {
		if (list.hidden) {
			if (e.key === 'ArrowDown' && input.value.trim().length >= 2) {
				lookup(input.value.trim());
			}
			return;
		}
		if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
			e.preventDefault();
			setActive(active + (e.key === 'ArrowDown' ? 1 : -1));
		} else if (e.key === 'Enter' && active >= 0) {
			e.preventDefault();
			window.location.href = options()[active].href;
		} else if (e.key === 'Escape') {
			// Primero se cierra la lista; el buscador móvil se cierra con el siguiente Escape (header.js).
			e.stopPropagation();
			close();
		}
	});

	input.addEventListener('blur', close);
	input.addEventListener('focus', () => {
		if (input.value.trim().length >= 2 && list.childElementCount) {
			list.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		}
	});
})();
