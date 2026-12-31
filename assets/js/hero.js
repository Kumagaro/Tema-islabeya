/**
 * Carrusel principal de la portada (RF-204, DV-05) y sus tres banners.
 * - Se desliza con el dedo (scroll-snap), los puntos o las flechas. Gira solo cada 6 s, en bucle, y se para con el
 *   ratón encima, el foco de teclado dentro, el dedo encima, la pestaña oculta, fuera de pantalla, con el botón de
 *   pausa y siempre con prefers-reduced-motion.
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
				} else {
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
		let hover = false;
		let focus = false;
		let touch = false;
		let seen = true;

		// Puntos, nombres «n de total» y controles al número de diapositivas que se ven.
		const sync = () => {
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
			controls.hidden = slides.length < 2;
		};

		// RA-16: la página puede venir de caché con la campaña ya vencida; se retira aquí lo que lleva data-ends pasado.
		// Si no queda ninguna diapositiva, salen los banners (data-fallback) y el primero pasa a llevar el h1.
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
				hero.classList.remove('islabeya-hero--camp');
			}
			sync();
			return true;
		};

		const mark = (n) => {
			current = n;
			slides.forEach((s, i) => setInert(s, i !== current));
			dots.forEach((d, i) =>
				i === current
					? d.setAttribute('aria-current', 'true')
					: d.removeAttribute('aria-current')
			);
		};
		const go = (n) => {
			if (prune()) {
				n = 0;
			}
			mark((n + slides.length) % slides.length);
			track.scrollTo({
				left: slides[current].offsetLeft - slides[0].offsetLeft,
				behavior: reduced.matches ? 'auto' : 'smooth',
			});
		};
		const schedule = () => {
			clearInterval(timer);
			const held = hover || focus || touch || !seen || document.hidden;
			if (!paused && !held && !reduced.matches) {
				timer = setInterval(() => go(current + 1), 6000);
			}
		};

		prune();
		sync();
		if (slides.length < 2) {
			return;
		}

		// El dedo desliza la pista: los puntos siguen a la diapositiva que queda a la vista.
		let settle = 0;
		track.addEventListener(
			'scroll',
			() => {
				clearTimeout(settle);
				settle = setTimeout(() => {
					const x = track.scrollLeft + slides[0].offsetLeft;
					const near = slides.reduce(
						(best, s, i) =>
							Math.abs(s.offsetLeft - x) <
							Math.abs(slides[best].offsetLeft - x)
								? i
								: best,
						0
					);
					if (near !== current) {
						mark(near);
					}
				}, 80);
			},
			{ passive: true }
		);
		controls.addEventListener('click', (e) => {
			const arrow = e.target.closest('.islabeya-hero__arrow');
			const i = dots.indexOf(e.target.closest('.islabeya-hero__dot'));
			if (arrow || i >= 0) {
				go(arrow ? current + Number(arrow.dataset.step) : i);
				schedule();
			}
		});
		// Solo el ratón de verdad: en táctil el «hover» emulado no se va y dejaría el carrusel parado.
		['pointerenter', 'pointerleave'].forEach((type) =>
			hero.addEventListener(type, (e) => {
				if (e.pointerType === 'mouse') {
					hover = type === 'pointerenter';
					schedule();
				}
			})
		);
		// Foco de teclado; el que deja un clic o un toque no cuenta.
		hero.addEventListener('focusin', (e) => {
			focus = e.target.matches(':focus-visible');
			schedule();
		});
		hero.addEventListener('focusout', (e) => {
			if (!hero.contains(e.relatedTarget)) {
				focus = false;
				schedule();
			}
		});
		['touchstart', 'touchend', 'touchcancel'].forEach((type) =>
			hero.addEventListener(
				type,
				() => {
					touch = type === 'touchstart';
					schedule();
				},
				{ passive: true }
			)
		);
		new IntersectionObserver(
			([e]) => {
				seen = e.isIntersecting;
				schedule();
			},
			{ threshold: 0.5 }
		).observe(hero);
		document.addEventListener('visibilitychange', schedule);
		reduced.addEventListener('change', schedule);
		mark(0);
		motionToggle(controls.querySelector('.islabeya-motion-toggle'), (p) => {
			paused = p;
			schedule();
		});
	});

	// ---------- Banner de motos: elegir modelo cambia foto, precio y enlace ----------
	document.querySelectorAll('[data-bn-motos]').forEach((banner) => {
		const moto = banner.querySelector('.islabeya-bn__moto');
		const chips = [...banner.querySelectorAll('[data-moto]')];
		let wait = 0;
		chips.forEach((chip) =>
			chip.addEventListener('click', () => {
				const m = JSON.parse(chip.dataset.moto);
				chips.forEach((c) =>
					c.setAttribute(
						'aria-pressed',
						c === chip ? 'true' : 'false'
					)
				);
				clearTimeout(wait);
				moto.classList.add('is-out');
				wait = setTimeout(
					() => {
						moto.src = m.img;
						moto.width = m.w;
						moto.height = m.h;
						moto.alt = m.name;
						banner.querySelector(
							'.islabeya-bn__ghost'
						).textContent = m.ghost;
						banner.querySelector(
							'.islabeya-bn__price span'
						).textContent = m.label;
						banner.querySelector(
							'.islabeya-bn__price b'
						).textContent = m.price;
						banner.querySelector('.islabeya-bn__cta').href = m.url;
						moto.classList.remove('is-out');
					},
					reduced.matches ? 0 : 180
				);
			})
		);
	});

	// ---------- Banner solar: al verse pasa solo del día al apagón, y vuelve a empezar la próxima vez ----------
	document.querySelectorAll('[data-bn-solar]').forEach((banner) => {
		const status = banner.querySelector('.islabeya-bn__status');
		const power = (off) => {
			banner.classList.toggle('is-off', off);
			status.textContent = off ? banner.dataset.on : banner.dataset.off;
		};
		let wait = 0;
		new IntersectionObserver(
			([e]) => {
				clearTimeout(wait);
				if (e.isIntersecting) {
					wait = setTimeout(power, 1600, true);
				} else {
					power(false);
				}
			},
			{ threshold: 0.7 }
		).observe(banner);
	});

	// ---------- Banner eléctrico: «Ver eléctricas» enciende el faro y después navega ----------
	document.querySelectorAll('[data-bn-electric]').forEach((link) => {
		const banner = link.closest('.islabeya-bn');
		let wait = 0;
		link.addEventListener('click', (e) => {
			// Otra pestaña o ventana: lo hace el navegador. Sin movimiento: navega sin espera.
			if (
				e.button ||
				e.ctrlKey ||
				e.metaKey ||
				e.shiftKey ||
				e.altKey ||
				reduced.matches
			) {
				return;
			}
			e.preventDefault();
			window.islabeyaCore.busy(link, true);
			banner.classList.add('is-on');
			clearTimeout(wait);
			wait = setTimeout(() => window.location.assign(link.href), 700);
		});
		// Al volver atrás (bfcache) la página reaparece tal cual quedó.
		window.addEventListener('pageshow', () => {
			clearTimeout(wait);
			banner.classList.remove('is-on');
		});
	});
})();
