/**
 * Filas desplazables de la portada (RF-206, RF-207, DV-05): categorías y carruseles "Ofertas en…".
 * - Flechas en escritorio (puntero fino) solo si la fila no cabe; se desactivan en los extremos.
 * - Los carruseles con data-islabeya-auto avanzan una tarjeta cada 3,5 s y vuelven al principio al final.
 *   Se paran con el ratón encima, el foco dentro, un toque, el botón de pausa y con prefers-reduced-motion.
 * Sin JS, desplazamiento nativo. Sin sondeos: un temporizador por carrusel (DT-03).
 */
(function () {
	'use strict';

	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	const fine = window.matchMedia('(hover: hover) and (pointer: fine)');

	document.querySelectorAll('[data-islabeya-scroller]').forEach((box) => {
		const track = box.querySelector('[data-islabeya-scroller-track]');
		const arrows = [...box.querySelectorAll('[data-islabeya-scroll]')];
		if (!track) {
			return;
		}
		const step = () => {
			const first = track.firstElementChild;
			const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			return first
				? first.getBoundingClientRect().width + gap
				: track.clientWidth * 0.8;
		};
		const behavior = () => (reduced.matches ? 'auto' : 'smooth');
		const update = () => {
			const max = track.scrollWidth - track.clientWidth;
			const show = fine.matches && max > 4;
			arrows.forEach((a) => {
				a.hidden = !show;
				a.disabled =
					a.dataset.islabeyaScroll === '-1'
						? track.scrollLeft <= 2
						: track.scrollLeft >= max - 2;
			});
		};
		arrows.forEach((a) =>
			a.addEventListener('click', () =>
				track.scrollBy({
					left: Number(a.dataset.islabeyaScroll) * step(),
					behavior: behavior(),
				})
			)
		);
		track.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		update();

		if (!('islabeyaAuto' in box.dataset)) {
			return;
		}
		const toggle = box.querySelector('.islabeya-motion-toggle');
		let paused = false;
		let hold = false;
		let timer = 0;
		const schedule = () => {
			clearInterval(timer);
			if (paused || hold || reduced.matches) {
				return;
			}
			timer = setInterval(() => {
				const max = track.scrollWidth - track.clientWidth;
				if (max < 40) {
					return;
				}
				const to =
					track.scrollLeft >= max - 4 ? 0 : track.scrollLeft + step();
				track.scrollTo({
					left: Math.min(to, max),
					behavior: behavior(),
				});
			}, 3500);
		};
		const holdOn = () => {
			hold = true;
			schedule();
		};
		const holdOff = () => {
			hold = false;
			schedule();
		};
		box.addEventListener('mouseenter', holdOn);
		box.addEventListener('mouseleave', holdOff);
		box.addEventListener('focusin', holdOn);
		box.addEventListener('focusout', (e) => {
			if (!box.contains(e.relatedTarget)) {
				holdOff();
			}
		});
		// Un toque detiene el avance 6 s, como la REF.
		track.addEventListener(
			'touchstart',
			() => {
				holdOn();
				setTimeout(holdOff, 6000);
			},
			{ passive: true }
		);
		reduced.addEventListener('change', schedule);
		if (toggle && window.islabeyaMotionToggle) {
			toggle.hidden = false;
			window.islabeyaMotionToggle(toggle, (p) => {
				paused = p;
				schedule();
			});
		} else {
			schedule();
		}
	});
})();
