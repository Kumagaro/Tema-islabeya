/**
 * Selector con búsqueda: ÚNICO componente de desplegable del sitio (checkout, Mi cuenta, registro y prefijo
 * telefónico). Mejora un `select` nativo, que sigue siendo la fuente del valor (se envía, dispara `change` y
 * funciona solo si no hay JS).
 *
 * Patrón ARIA: el disparador es un `combobox` (button) que abre un `listbox`; dentro, el cuadro «Buscar…» es el
 * combobox editable que filtra y mueve `aria-activedescendant`. Teclado: Intro, Espacio o Flecha abajo abren
 * (escribir una letra también); flechas, Inicio y Fin (con el cuadro vacío) mueven; escribir filtra; Intro elige;
 * Escape cierra y devuelve el foco; Tab cierra.
 *
 * Atributos del `select`:
 * - data-isla-select: lo activa.
 * - data-isla-parent="id": select padre; este solo lista las opciones de su `optgroup` con el mismo nombre que el
 *   valor del padre y queda bloqueado (data-isla-disabled-text) mientras el padre esté vacío.
 * - data-isla-locked: valor fijo; se ve bloqueado y se sigue enviando.
 * - data-isla-variant="prefix": disparador compacto; las opciones usan data-flag y data-short.
 *
 * @see assets/css/isla-select.css, inc/isla-select.php
 */
(function () {
	'use strict';

	const T = Object.assign(
		{
			search: 'Buscar…',
			searchIn: 'Buscar en %s',
			empty: 'Sin resultados',
			results: '%d resultados',
			chevron: '',
			check: '',
			lock: '',
		},
		window.islabeyaSelect || {}
	);
	const valueDescriptor = Object.getOwnPropertyDescriptor(
		HTMLSelectElement.prototype,
		'value'
	);
	let uid = 0;

	const norm = (t) => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
	const el = (tag, className, attrs) => {
		const node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		Object.entries(attrs || {}).forEach(([k, v]) =>
			node.setAttribute(k, v)
		);
		return node;
	};
	const icon = (html) => {
		const span = el('span', 'islabeya-select__icon', {
			'aria-hidden': 'true',
		});
		span.innerHTML = html; // SVG propio del tema (islabeya_icon), nunca texto del usuario
		return span;
	};
	const flag = (src) => {
		const box = el('span', 'islabeya-select__flag', {
			'aria-hidden': 'true',
		});
		if (src) {
			const img = el('img', '', { alt: '' });
			img.src = src;
			box.append(img);
		}
		return box;
	};

	function build(select) {
		const n = ++uid;
		const base = select.id || `isla-select-${n}`;
		const prefix = select.dataset.islaVariant === 'prefix';
		let host = select.parentElement;
		if (!host.classList.contains('islabeya-select')) {
			host = el('span', 'islabeya-select');
			select.before(host);
			host.append(select);
		}
		host.classList.add('is-enhanced');
		host.classList.toggle('islabeya-select--prefix', prefix);

		const labels = Array.from(select.labels || []);
		const label = labels[0];
		if (label && !label.id) {
			label.id = `${base}-label`;
		}
		let labelText = '';
		if (label) {
			// Sin el asterisco ni el «(obligatorio)» para lectores: solo el nombre del campo.
			const copia = label.cloneNode(true);
			copia
				.querySelectorAll('.required, .screen-reader-text, abbr')
				.forEach((nodo) => nodo.remove());
			labelText = copia.textContent.replace(/[*\u00a0]/g, ' ').trim();
		}

		const button = el('button', 'islabeya-select__btn islabeya-field', {
			type: 'button',
			id: `${base}-button`,
			role: 'combobox',
			'aria-haspopup': 'listbox',
			'aria-expanded': 'false',
			'aria-controls': `${base}-pop`,
		});
		const value = el('span', 'islabeya-select__value', {
			id: `${base}-value`,
		});
		button.setAttribute(
			'aria-labelledby',
			`${label ? label.id + ' ' : ''}${value.id}`
		);
		// Pulsar la etiqueta lleva el foco al disparador (el select queda oculto).
		labels.forEach((l) => {
			l.htmlFor = button.id;
		});
		const chevron = icon(T.chevron);
		chevron.classList.add('islabeya-select__chev');
		const tick = icon(T.check);
		tick.classList.add('islabeya-select__tick');

		const pop = el('div', 'islabeya-select__pop', { id: `${base}-pop` });
		pop.hidden = true;
		const search = el('input', 'islabeya-select__input', {
			type: 'text',
			role: 'combobox',
			autocomplete: 'off',
			spellcheck: 'false',
			placeholder: T.search,
			'aria-expanded': 'true',
			'aria-controls': `${base}-list`,
			'aria-autocomplete': 'list',
			'aria-label': T.searchIn.replace('%s', labelText || T.search),
		});
		const list = el('ul', 'islabeya-select__list', {
			id: `${base}-list`,
			role: 'listbox',
			'aria-label': labelText || T.search,
		});
		const status = el('div', 'islabeya-select__status', {
			role: 'status',
		});
		const box = el('div', 'islabeya-select__search');
		box.append(search);
		pop.append(box, list, status);
		button.append(...(prefix ? [flag('')] : []), value, chevron);
		host.append(button, pop);

		// El select nativo queda fuera de la vista y del orden de tabulación; el foco programático va al disparador.
		select.tabIndex = -1;
		select.setAttribute('aria-hidden', 'true');
		select.focus = (options) => button.focus(options);

		const api = { select, host, button, pop, list, search };
		select.islaSelect = api;
		let items = []; // { li, value, text, search }
		let visible = [];
		let active = -1;

		const optionData = () =>
			Array.from(select.options)
				.filter(
					(o) =>
						!o.hasAttribute('data-separator') &&
						o.value !== '' &&
						!o.hidden
				)
				.map((o) => ({
					value: o.value,
					text: o.textContent,
					flag: o.dataset.flag,
					short: o.dataset.short,
					search: norm(o.textContent + ' ' + (o.dataset.short || '')),
				}));

		function paint() {
			const opt = select.options[select.selectedIndex];
			const has = !!opt && opt.value !== '';
			const placeholder =
				select.disabled && select.dataset.islaDisabledText
					? select.dataset.islaDisabledText
					: (select.options[0] && select.options[0].textContent) ||
						'';
			value.textContent = has
				? (prefix && opt.dataset.short) || opt.textContent
				: placeholder;
			button.classList.toggle('is-placeholder', !has);
			if (prefix) {
				button
					.querySelector('.islabeya-select__flag')
					.replaceWith(flag(has ? opt.dataset.flag : ''));
			}
			button.disabled = select.disabled;
			const locked = select.hasAttribute('data-isla-locked');
			host.classList.toggle('is-locked', locked);
			host.classList.toggle('is-disabled', select.disabled);
			if (locked) {
				button.setAttribute('aria-disabled', 'true');
			} else {
				button.removeAttribute('aria-disabled');
			}
			['aria-invalid', 'aria-describedby'].forEach((name) => {
				if (select.hasAttribute(name)) {
					button.setAttribute(name, select.getAttribute(name));
				} else {
					button.removeAttribute(name);
				}
			});
			if (select.required || select.getAttribute('aria-required')) {
				button.setAttribute('aria-required', 'true');
			}
			items.forEach((it) =>
				it.li.setAttribute(
					'aria-selected',
					String(it.value === select.value)
				)
			);
			chevron.innerHTML = locked ? T.lock : T.chevron;
		}

		function rebuild() {
			list.replaceChildren();
			items = optionData().map((d, i) => {
				const li = el('li', 'islabeya-select__opt', {
					role: 'option',
					id: `${base}-o${i}`,
					'aria-selected': 'false',
				});
				if (prefix) {
					li.append(flag(d.flag));
				}
				li.append(el('span', 'islabeya-select__name'));
				li.lastChild.textContent = d.text;
				li.append(tick.cloneNode(true));
				li.addEventListener('mousedown', (e) => e.preventDefault());
				li.addEventListener('click', () => choose(d.value));
				return Object.assign(d, { li });
			});
			paint();
			filter(search.value);
		}

		function filter(query) {
			const q = norm(query.trim());
			visible = items.filter((it) => !q || it.search.includes(q));
			list.replaceChildren(...visible.map((it) => it.li));
			status.textContent = '';
			if (!visible.length) {
				status.textContent = T.empty;
			} else if (q) {
				status.textContent = T.results.replace('%d', visible.length);
			}
			list.hidden = !visible.length;
			move(
				Math.max(
					0,
					visible.findIndex((it) => it.value === select.value)
				)
			);
		}

		function move(i) {
			if (!visible.length) {
				active = -1;
				search.removeAttribute('aria-activedescendant');
				return;
			}
			active = Math.max(0, Math.min(visible.length - 1, i));
			visible.forEach((it, k) =>
				it.li.classList.toggle('is-active', k === active)
			);
			search.setAttribute('aria-activedescendant', visible[active].li.id);
			visible[active].li.scrollIntoView({ block: 'nearest' });
		}

		const isOpen = () => !pop.hidden;
		const blocked = () =>
			select.disabled || select.hasAttribute('data-isla-locked');

		function open(initial) {
			if (blocked() || isOpen()) {
				return;
			}
			document
				.querySelectorAll('.islabeya-select.is-open')
				.forEach((h) => {
					if (h !== host && h.querySelector('select').islaSelect) {
						h.querySelector('select').islaSelect.close(false);
					}
				});
			rebuild();
			search.value = initial || '';
			if (initial) {
				filter(initial);
			}
			pop.hidden = false;
			host.classList.add('is-open');
			button.setAttribute('aria-expanded', 'true');
			// Se abre hacia arriba si abajo no cabe y arriba sí; en la variante de prefijo, al borde derecho si se sale.
			const rect = host.getBoundingClientRect();
			const alto = pop.offsetHeight;
			host.classList.toggle(
				'is-up',
				rect.bottom + alto + 8 > window.innerHeight && rect.top > alto
			);
			host.classList.toggle(
				'is-end',
				prefix &&
					rect.left + pop.offsetWidth >
						document.documentElement.clientWidth - 8
			);
			search.focus({ preventScroll: true });
			if (visible[active]) {
				visible[active].li.scrollIntoView({ block: 'nearest' });
			}
		}

		function close(refocus) {
			if (!isOpen()) {
				return;
			}
			pop.hidden = true;
			host.classList.remove('is-open', 'is-up', 'is-end');
			button.setAttribute('aria-expanded', 'false');
			search.value = '';
			if (refocus) {
				button.focus();
			}
		}

		function choose(v) {
			const changed = select.value !== v;
			select.value = v;
			close(true);
			if (changed) {
				select.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}

		button.addEventListener('click', () =>
			isOpen() ? close(true) : open()
		);
		button.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				open();
			} else if (
				e.key.length === 1 &&
				e.key !== ' ' &&
				!e.ctrlKey &&
				!e.metaKey &&
				!e.altKey
			) {
				e.preventDefault();
				open(e.key);
			}
		});
		search.addEventListener('input', () => filter(search.value));
		search.addEventListener('keydown', (e) => {
			const step = { ArrowDown: 1, ArrowUp: -1, PageDown: 8, PageUp: -8 }[
				e.key
			];
			if (step) {
				e.preventDefault();
				move(active + step);
			} else if ((e.key === 'Home' || e.key === 'End') && !search.value) {
				e.preventDefault();
				move(e.key === 'Home' ? 0 : visible.length - 1);
			} else if (e.key === 'Enter') {
				e.preventDefault();
				e.stopPropagation(); // no envía ni «Continúa» el formulario del checkout
				if (visible[active]) {
					choose(visible[active].value);
				}
			} else if (e.key === 'Escape') {
				e.preventDefault();
				e.stopPropagation();
				close(true);
			} else if (e.key === 'Tab') {
				close(false);
			}
		});
		// Un clic o el foco fuera cierran la lista (Safari no da foco a los botones: se escucha también el puntero).
		document.addEventListener('pointerdown', (e) => {
			if (isOpen() && !host.contains(e.target)) {
				close(false);
			}
		});
		host.addEventListener('focusout', (e) => {
			if (
				isOpen() &&
				e.relatedTarget &&
				!host.contains(e.relatedTarget)
			) {
				close(false);
			}
		});

		// El valor asignado por código (borradores, restauraciones) también se refleja en el disparador.
		Object.defineProperty(select, 'value', {
			configurable: true,
			get() {
				return valueDescriptor.get.call(this);
			},
			set(v) {
				valueDescriptor.set.call(this, v);
				paint();
				dependents();
			},
		});

		function dependents() {
			if (!select.id) {
				return;
			}
			document
				.querySelectorAll(
					`select[data-isla-parent="${CSS.escape(select.id)}"]`
				)
				.forEach(
					(child) => child.islaSelect && child.islaSelect.sync()
				);
		}

		// Select hijo: solo las opciones de la provincia elegida y bloqueado mientras no haya.
		function sync() {
			const parent = document.getElementById(select.dataset.islaParent);
			if (!parent) {
				return;
			}
			if (!select.islaAll) {
				select.islaAll = Array.from(
					select.querySelectorAll('optgroup')
				).map((g) => ({
					label: g.label,
					options: Array.from(g.children).map((o) => [
						o.value,
						o.textContent,
					]),
				}));
				select.islaHint = select.options[0]
					? select.options[0].textContent
					: '';
			}
			const kept = select.value;
			const group = select.islaAll.find((g) => g.label === parent.value);
			const first = el('option');
			first.value = '';
			first.textContent = select.islaHint;
			select.replaceChildren(first);
			(group ? group.options : []).forEach(([v, text]) => {
				const o = el('option');
				o.value = v;
				o.textContent = text;
				o.selected = v === kept;
				select.append(o);
			});
			select.disabled = !group;
			if (!group) {
				select.setAttribute('data-isla-empty', '');
			} else {
				select.removeAttribute('data-isla-empty');
			}
			paint();
		}

		api.refresh = () => {
			if (isOpen()) {
				rebuild();
			} else {
				paint();
			}
			dependents();
		};
		api.sync = sync;
		api.close = close;
		api.open = open;

		select.addEventListener('change', () => {
			paint();
			dependents();
		});
		new MutationObserver(() => (isOpen() ? rebuild() : paint())).observe(
			select,
			{ childList: true }
		);
		new MutationObserver(paint).observe(select, {
			attributes: true,
			attributeFilter: [
				'disabled',
				'aria-invalid',
				'aria-describedby',
				'required',
				'data-isla-locked',
				'data-isla-disabled-text',
			],
		});
		window.addEventListener('pageshow', paint);

		if (select.dataset.islaParent) {
			sync();
			const parent = document.getElementById(select.dataset.islaParent);
			parent?.addEventListener('change', sync);
		}
		paint(); // la lista se construye al abrir (la de países tiene 250 opciones)
		dependents();
		return api;
	}

	function init(root) {
		(root || document)
			.querySelectorAll('select[data-isla-select]')
			.forEach((select) => {
				if (select.islaSelect) {
					select.islaSelect.refresh();
				} else {
					build(select);
				}
			});
	}

	window.islaSelect = { init };
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => init());
	} else {
		init();
	}
})();
