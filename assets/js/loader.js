/**
 * Pantalla de carga: barrido del logo en ciclos de 2,6 s y ocultación al cargar la página,
 * con un mínimo de 0,5 s y un máximo de 5 s (REF: docs/diseño/index.html).
 * - El contenido de debajo queda inactivo mientras se ve (islabeyaCore.inertOutside, RF-226.CA7).
 * - Se anuncia "Cargando IslaBeya" solo en la primera página de la visita (islabeya_loader_announced).
 * - Con prefers-reduced-motion, el logo se ve entero y quieto.
 *
 * @see RF-226
 */
(function () {
	'use strict';

	const root = document.documentElement;
	const el = document.getElementById('islabeya-loader');
	if (!el || !root.classList.contains('islabeya-loading')) {
		return;
	}

	const MIN_MS = 500;
	const MAX_MS = 5000;
	const CYCLE_MS = 2600;
	const START_DEG = 98;
	const SPAN_DEG = 248;
	const KEY = 'islabeya_loader_announced';
	const sweep = el.querySelector('.islabeya-loader__sweep');
	const text = el.querySelector('.islabeya-loader__text');
	const logo = el.querySelector('.islabeya-loader__logo');
	const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const restore = window.islabeyaCore
		? window.islabeyaCore.inertOutside([el])
		: () => {};
	let raf = 0;
	let done = false;

	try {
		if (!sessionStorage.getItem(KEY)) {
			sessionStorage.setItem(KEY, '1');
			el.removeAttribute('aria-hidden');
			const status = el.querySelector('[data-islabeya-loader-status]');
			status.setAttribute('role', 'status');
			setTimeout(() => {
				status.textContent = status.getAttribute('data-text');
			}, 50);
		}
	} catch {
		// Sin sessionStorage no se anuncia: la capa sigue oculta para los lectores.
	}

	const ease = (x) =>
		x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;

	function setMask(deg) {
		const g =
			'conic-gradient(from ' +
			START_DEG +
			'deg at 49.9% 50.6%, #000 ' +
			deg +
			'deg, transparent ' +
			(deg + 2) +
			'deg)';
		sweep.style.webkitMaskImage = g;
		sweep.style.maskImage = g;
	}

	function frame(now) {
		const p = (now % CYCLE_MS) / CYCLE_MS;
		const draw = Math.min(1, Math.max(0, (p - 0.12) / 0.5));
		setMask(ease(draw) * SPAN_DEG);
		// Fundido del texto: entra al principio del ciclo y sale al final (REF).
		let textOpacity = 1;
		if (p < 0.14) {
			textOpacity = 0.25 + (0.75 * p) / 0.14;
		} else if (p > 0.9) {
			textOpacity = 1 - (0.75 * (p - 0.9)) / 0.1;
		}
		text.style.opacity = textOpacity;
		logo.style.opacity = p > 0.9 ? 1 - (p - 0.9) / 0.1 : 1;
		raf = requestAnimationFrame(frame);
	}

	if (!still) {
		setMask(0);
		raf = requestAnimationFrame(frame);
	}

	function hide() {
		if (done) {
			return;
		}
		done = true;
		el.classList.add('is-leaving');
		restore();
		setTimeout(() => {
			cancelAnimationFrame(raf);
			root.classList.remove('islabeya-loading');
			el.setAttribute('aria-hidden', 'true');
		}, 380);
	}

	const hideAfterMin = () =>
		setTimeout(hide, Math.max(0, MIN_MS - performance.now()));
	if (document.readyState === 'complete') {
		hideAfterMin();
	} else {
		window.addEventListener('load', hideAfterMin, { once: true });
	}
	setTimeout(hide, Math.max(0, MAX_MS - performance.now()));
})();
