/**
 * Selector de prefijo telefónico (DV-16): convierte el `select` nativo en el botón con bandera y la lista de
 * la REF. Patrón listbox de ARIA: el botón abre la lista; flechas, Inicio/Fin y letras para moverse; Intro o
 * Espacio para elegir; Escape o Tab para cerrar. El `select` sigue siendo el valor que se envía.
 *
 * @see DV-16, T053
 */
(function () {
	'use strict';

	const cfg = window.islabeyaPhone || {
		label: 'Prefijo del país',
		chevron: '',
		check: '',
	};
	let uid = 0;

	const flag = (src) => {
		const el = document.createElement('span');
		el.className = 'islabeya-prefix__flag';
		el.setAttribute('aria-hidden', 'true');
		if (src) {
			const img = document.createElement('img');
			img.src = src;
			img.alt = '';
			el.append(img);
		}
		return el;
	};

	document.querySelectorAll('[data-islabeya-prefix]').forEach((box) => {
		const select = box.querySelector('select');
		if (!select) {
			return;
		}
		const id = 'islabeya-prefix-list-' + ++uid;
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'islabeya-prefix__btn';
		button.setAttribute('aria-haspopup', 'listbox');
		button.setAttribute('aria-expanded', 'false');
		button.setAttribute('aria-controls', id);

		const list = document.createElement('ul');
		list.id = id;
		list.className = 'islabeya-prefix__list';
		list.setAttribute('role', 'listbox');
		list.setAttribute('aria-label', cfg.label);
		list.tabIndex = 0; // axe: una región con scroll debe poder recibir el foco
		list.hidden = true;

		const options = [];
		[...select.options].forEach((opt) => {
			const li = document.createElement('li');
			if (opt.hasAttribute('data-separator')) {
				li.setAttribute('aria-hidden', 'true'); // solo una línea; un separator no es hijo válido de un listbox
				li.className = 'islabeya-prefix__sep';
				list.append(li);
				return;
			}
			li.setAttribute('role', 'option');
			li.id = id + '-' + opt.value;
			li.dataset.value = opt.value;
			li.className = 'islabeya-prefix__opt';
			const name = document.createElement('span');
			name.className = 'islabeya-prefix__name';
			name.textContent = opt.textContent;
			const tick = document.createElement('span');
			tick.className = 'islabeya-prefix__tick';
			tick.innerHTML = cfg.check;
			li.append(flag(opt.dataset.flag), name, tick);
			li.addEventListener('mousedown', (e) => e.preventDefault());
			li.addEventListener('click', () => choose(li));
			list.append(li);
			options.push(li);
		});

		// El botón sustituye al select (que sigue enviando el valor) y pasa a ser lo que nombran sus etiquetas.
		button.id = select.id + '-button';
		[...select.labels].forEach((label) => (label.htmlFor = button.id));
		select.hidden = true;
		box.append(button, list);

		let active = -1;
		const paint = () => {
			const opt = select.options[select.selectedIndex];
			button.textContent = '';
			const dial = document.createElement('span');
			dial.textContent = opt.dataset.dial;
			const chev = document.createElement('span');
			chev.className = 'islabeya-prefix__chevron';
			chev.innerHTML = cfg.chevron;
			button.append(flag(opt.dataset.flag), dial, chev);
			button.setAttribute(
				'aria-label',
				cfg.label +
					': ' +
					opt.textContent.replace(/\s*\(.*\)$/, '') +
					' ' +
					opt.dataset.dial
			);
			options.forEach((o) =>
				o.setAttribute(
					'aria-selected',
					o.dataset.value === select.value ? 'true' : 'false'
				)
			);
		};

		const move = (i) => {
			active = Math.max(0, Math.min(options.length - 1, i));
			list.setAttribute('aria-activedescendant', options[active].id);
			options.forEach((o, n) =>
				o.classList.toggle('is-active', n === active)
			);
			options[active].scrollIntoView({ block: 'nearest' });
		};

		const open = () => {
			list.hidden = false;
			// Si la lista se saldría por la derecha (pantallas estrechas), se alinea al borde derecho del botón.
			list.classList.toggle(
				'islabeya-prefix__list--end',
				box.getBoundingClientRect().left + list.offsetWidth >
					document.documentElement.clientWidth - 8
			);
			button.setAttribute('aria-expanded', 'true');
			list.focus();
			move(options.findIndex((o) => o.dataset.value === select.value));
		};

		const close = (focusButton) => {
			list.hidden = true;
			button.setAttribute('aria-expanded', 'false');
			if (focusButton) {
				button.focus();
			}
		};

		function choose(li) {
			select.value = li.dataset.value;
			select.dispatchEvent(new Event('change', { bubbles: true }));
			paint();
			close(true);
		}

		button.addEventListener('click', () =>
			list.hidden ? open() : close(true)
		);
		button.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				open();
			}
		});

		let typed = '';
		let typedAt = 0;
		list.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				move(active + (e.key === 'ArrowDown' ? 1 : -1));
			} else if (e.key === 'Home' || e.key === 'End') {
				e.preventDefault();
				move(e.key === 'Home' ? 0 : options.length - 1);
			} else if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				choose(options[active]);
			} else if (e.key === 'Escape') {
				e.preventDefault();
				e.stopPropagation();
				close(true);
			} else if (e.key === 'Tab') {
				close(false);
			} else if (
				e.key.length === 1 &&
				!e.ctrlKey &&
				!e.metaKey &&
				!e.altKey
			) {
				// Búsqueda por las primeras letras del país.
				const now = Date.now();
				typed =
					(now - typedAt > 700 ? '' : typed) + e.key.toLowerCase();
				typedAt = now;
				const norm = (t) =>
					t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
				const hit = options.findIndex((o) =>
					norm(o.textContent).startsWith(norm(typed))
				);
				if (hit >= 0) {
					move(hit);
				}
			}
		});
		// Un clic fuera cierra la lista (Safari no da foco a los botones, así que no sirve el blur).
		document.addEventListener('pointerdown', (e) => {
			if (!list.hidden && !box.contains(e.target)) {
				close(false);
			}
		});

		paint();
	});
})();
