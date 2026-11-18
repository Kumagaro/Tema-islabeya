/**
 * Aviso para visitantes (REF: .ib-tip). Solo existe en el HTML sin sesión (DT-16).
 * - Al cerrarlo reaparece a los 30 s.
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
	const REOPEN_MS = 30000;
	const KEY = 'islabeya_tip_announced';
	const state = { closed: false, drawer: false, search: false };
	let timer = 0;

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
		clearTimeout(timer);
		timer = setTimeout(() => {
			state.closed = false;
			update();
		}, REOPEN_MS);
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
