/**
 * Aviso para visitantes (REF: .ib-tip). Solo existe en el HTML sin sesión (DT-16).
 * - Al cerrarlo queda cerrado en todas las páginas durante HIDE_MS (localStorage islabeya_tip_closed) y
 *   vuelve en una visita posterior (decisión del aprobador, 2026-11-27; plazo provisional: ACLARAR-130).
 * - No se muestra con el menú móvil o el buscador abiertos.
 * - No tapa el elemento que tiene el foco (WCAG 2.4.11).
 * - Se anuncia una vez por visita (sessionStorage islabeya_tip_announced).
 *
 * @see RF-203
 */
(function () {
	'use strict';

	const tip = document.getElementById('islabeya-tip');
	if (!tip) {
		return;
	}
	const HIDE_MS = 24 * 60 * 60 * 1000; // ACLARAR-130: plazo provisional.
	const KEY = 'islabeya_tip_announced';
	const CLOSED = 'islabeya_tip_closed';
	let closedUntil = 0;
	try {
		closedUntil = Number(localStorage.getItem(CLOSED)) || 0;
	} catch {
		// Sin localStorage, el aviso sale en cada página.
	}
	const state = {
		closed: Date.now() < closedUntil,
		drawer: false,
		search: false,
	};

	function overlapsFocus() {
		const el = tip.ownerDocument.activeElement;
		if (!el || el === document.body || tip.contains(el)) {
			return false;
		}
		const a = el.getBoundingClientRect();
		const b = tip.getBoundingClientRect();
		return (
			a.left < b.right &&
			a.right > b.left &&
			a.top < b.bottom &&
			a.bottom > b.top
		);
	}

	function announceOnce() {
		try {
			if (sessionStorage.getItem(KEY)) {
				return;
			}
			sessionStorage.setItem(KEY, '1');
		} catch {
			return; // sin sessionStorage no se anuncia, para no repetirlo en cada página
		}
		const region = tip.querySelector('[data-islabeya-tip-announce]');
		region.textContent =
			tip.querySelector('.islabeya-tip__title').textContent +
			' ' +
			tip.querySelector('.islabeya-tip__text').textContent;
	}

	function update() {
		const open =
			!state.closed && !state.drawer && !state.search && !overlapsFocus();
		if (open && tip.getAttribute('data-open') !== 'true') {
			announceOnce();
		}
		tip.setAttribute('data-open', String(open));
	}

	tip.querySelector('.islabeya-tip__close').addEventListener('click', () => {
		// El foco pasa al siguiente elemento del orden (el logo) para no perderse al ocultar el aviso.
		const next = document.querySelector('.islabeya-header__logo');
		if (next) {
			next.focus();
		}
		state.closed = true;
		update();
		try {
			localStorage.setItem(CLOSED, String(Date.now() + HIDE_MS));
		} catch {
			// Sin localStorage queda cerrado solo en esta página.
		}
	});

	document.addEventListener('islabeya:drawer', (event) => {
		state.drawer = event.detail.open;
		update();
	});
	document.addEventListener('islabeya:search', (event) => {
		state.search = event.detail.open;
		update();
	});
	document.addEventListener('focusin', update);

	tip.hidden = false;
	requestAnimationFrame(update);
})();
