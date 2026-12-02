/**
 * Carrusel principal de la portada (RF-204, DV-05).
 * - Avanza cada 6 s con un deslizamiento de 900 ms (transform), como la REF.
 * - Se para con el ratón encima o el foco dentro, con el botón de pausa y siempre con prefers-reduced-motion.
 * - Las diapositivas ocultas no reciben foco (inert, con alternativa de tabindex).
 * Expone window.islabeyaMotionToggle para los carruseles de ofertas y la marquesina (mismo botón de pausa).
 */
(function () {
	'use strict';

	const cfg = window.islabeyaMotion || {
		pause: 'Pausar el movimiento',
		play: 'Reanudar el movimiento',
	};
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

	/**
	 * Botón de pausa común: cambia su nombre e icono y avisa con onChange(paused).
	 *
	 * @param {HTMLElement}               button   Botón .islabeya-motion-toggle.
	 * @param {(paused: boolean) => void} onChange Recibe true al pausar.
	 */
	function motionToggle(button, onChange) {
		const set = (paused) => {
			button.dataset.paused = paused ? 'true' : 'false';
			button.setAttribute('aria-label', paused ? cfg.play : cfg.pause);
			onChange(paused);
		};
		button.addEventListener('click', () =>
			set(button.dataset.paused !== 'true')
		);
		set(reduced.matches);
	}
	window.islabeyaMotionToggle = motionToggle;

	function setInert(el, off) {
		el.inert = off;
		el.setAttribute('aria-hidden', off ? 'true' : 'false');
		if (!('inert' in el)) {
			el.querySelectorAll('a, button').forEach((f) => {
				if (off) {
					f.setAttribute('tabindex', '-1');
				} else if (!f.classList.contains('islabeya-hero__area')) {
					f.removeAttribute('tabindex');
				}
			});
		}
	}

	document.querySelectorAll('[data-islabeya-hero]').forEach((hero) => {
		const track = hero.querySelector('.islabeya-hero__track');
		const controls = hero.querySelector('.islabeya-hero__controls');
		let slides = [...track.children].filter((s) => !s.hidden);
		const dots = [...hero.querySelectorAll('.islabeya-hero__dot')];
		let current = 0;
		let timer = 0;
		let paused = false;
		let hold = false;

		// RA-16: la página puede venir de caché con la campaña ya vencida; se retira aquí lo que lleva data-ends pasado.
		// Si no queda ninguna diapositiva, salen las normales (data-fallback) y la primera pasa a llevar el h1.
		const prune = () => {
			const gone = [...hero.querySelectorAll('[data-ends]')].filter(
				(el) => Date.now() >= Date.parse(el.dataset.ends)
			);
			if (!gone.length) {
				return false;
			}
			gone.forEach((el) => el.remove());
			slides = [...track.children].filter((s) => !s.hidden);
			if (!slides.length) {
				slides = [...track.querySelectorAll('[data-fallback]')];
				slides.forEach((s) => {
					s.hidden = false;
				});
				const title = slides[0]?.querySelector('h2');
				if (title) {
					const h1 = document.createElement('h1');
					h1.className = title.className;
					h1.innerHTML = title.innerHTML;
					title.replaceWith(h1);
				}
			}
			slides.forEach((s, i) =>
				s.setAttribute(
					'aria-label',
					s
						.getAttribute('aria-label')
						.replace(/^\d+(\D+)\d+$/, `${i + 1}$1${slides.length}`)
				)
			);
			while (dots.length > slides.length) {
				dots.pop().remove();
			}
			while (dots.length && dots.length < slides.length) {
				const d = dots[0].cloneNode(true);
				dots[dots.length - 1].after(d);
				dots.push(d);
			}
			dots.forEach((d, i) =>
				d.setAttribute(
					'aria-label',
					d.getAttribute('aria-label').replace(/\d+/, i + 1)
				)
			);
			if (controls) {
				controls.hidden = slides.length < 2;
			}
			return true;
		};
		prune();
		if (slides.length < 2 || !controls) {
			return;
		}
		controls.hidden = false;

		const go = (n) => {
			if (prune()) {
				n = 0;
			}
			current = (n + slides.length) % slides.length;
			track.style.transform = `translateX(${-100 * current}%)`;
			hero.dataset.slide = slides[current].className.match(
				/--(dark|light|graphite)/
			)?.[1];
			slides.forEach((s, i) => setInert(s, i !== current));
			dots.forEach((d, i) =>
				i === current
					? d.setAttribute('aria-current', 'true')
					: d.removeAttribute('aria-current')
			);
		};
		const schedule = () => {
			clearInterval(timer);
			if (!paused && !hold && !reduced.matches && slides.length > 1) {
				timer = setInterval(() => go(current + 1), 6000);
			}
		};

		controls.addEventListener('click', (e) => {
			const i = dots.indexOf(e.target.closest('.islabeya-hero__dot'));
			if (i >= 0) {
				go(i);
				schedule();
			}
		});
		hero.addEventListener('mouseenter', () => {
			hold = true;
			schedule();
		});
		hero.addEventListener('mouseleave', () => {
			hold = false;
			schedule();
		});
		hero.addEventListener('focusin', () => {
			hold = true;
			schedule();
		});
		hero.addEventListener('focusout', (e) => {
			if (!hero.contains(e.relatedTarget)) {
				hold = false;
				schedule();
			}
		});
		reduced.addEventListener('change', schedule);
		motionToggle(controls.querySelector('.islabeya-motion-toggle'), (p) => {
			paused = p;
			schedule();
		});
		go(0);
	});
})();
