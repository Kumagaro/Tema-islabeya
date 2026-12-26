/**
 * Página «Harina Bonoli»: toneladas (total, sacos, mensaje de WhatsApp y cuadrícula), piezas de pan, galería, pausa de
 * la franja, barra de total y aparición al desplazar. El HTML ya trae todo el texto para 10 t.
 */
(function () {
	'use strict';

	const root = document.querySelector('.hb');
	if (!root) {
		return;
	}
	const all = (s) => root.querySelectorAll(s);
	const range = root.querySelector('#hb-t');
	const numero = root.querySelector('.hb-num');
	const min = Number(range.min);
	const canvas = root.querySelector('canvas');
	const ctx = canvas.getContext('2d');
	const porT = Number(root.dataset.sacos);
	const num = (n) =>
		String(Math.round(n)).replace(
			/\B(?=(\d{3})+(?!\d))/g,
			root.dataset.miles
		);
	const css = getComputedStyle(root);
	const colores = ['pale', ''].map((c) =>
		css.getPropertyValue(`--islabeya-color-brand${c ? `-${c}` : ''}`).trim()
	);
	let gramos = 80;
	let toneladas = min;

	// 1 cuadro = 1 saco; cada grupo de 8×5 = 1 big bag.
	const dibuja = (total) => {
		const t = Math.min(total, 100); // Más de 100 big bags no se distinguen.
		const cols = Math.ceil(Math.sqrt(t * 2));
		const ancho = canvas.width / cols;
		const lado = (ancho - 10) / 8;
		const alto = lado * 5 + 10;
		canvas.height = Math.ceil(t / cols) * alto;
		for (let i = 0; i < t * porT; i++) {
			const b = Math.floor(i / porT);
			const s = i % porT;
			ctx.fillStyle = colores[b < 10 ? 0 : 1];
			ctx.fillRect(
				(b % cols) * ancho + (s % 8) * lado + 1,
				Math.floor(b / cols) * alto + Math.floor(s / 8) * lado + 1,
				lado - 2,
				lado - 2
			);
		}
	};
	// Cálculo orientativo: 1 kg de harina ≈ 1,6 kg de masa.
	const panes = () => {
		root.querySelector('[data-piezas]').textContent = num(
			(toneladas * 1600000) / gramos
		);
	};
	const pinta = (t) => {
		toneladas = t;
		range.value = t;
		range.style.setProperty('--f', (range.value - min) / (range.max - min));
		if (Number(numero.value) !== t && document.activeElement !== numero) {
			numero.value = t;
		}
		all('[data-eur]').forEach(
			(e) =>
				(e.textContent = `${num((t * root.dataset.precio) / root.dataset.fx)} €`)
		);
		all('[data-t]').forEach((e) => (e.textContent = t));
		all('[data-s]').forEach((e) => (e.textContent = num(t * porT)));
		all('[data-usd]').forEach(
			(e) => (e.textContent = `${num(t * root.dataset.precio)} USD`)
		);
		all('[data-v]').forEach((b) =>
			b.setAttribute('aria-pressed', Number(b.dataset.v) === t)
		);
		all('[data-wa]').forEach((a) => {
			const url = new URL(a.href);
			url.searchParams.set(
				'text',
				url.searchParams
					.get('text')
					.replace(/\d+ toneladas/, `${t} toneladas`)
			);
			a.href = url.href;
		});
		dibuja(t);
		panes();
	};

	canvas.hidden = false;
	range.addEventListener('input', () => pinta(Number(range.value)));
	// Sin máximo; mientras se escribe solo se aplica un número válido.
	numero.addEventListener('input', () => {
		const t = Math.floor(Number(numero.value));
		if (t >= min && t <= 100000) {
			pinta(t);
		}
	});
	numero.addEventListener('change', () => {
		numero.value = toneladas;
	});
	all('[data-v]').forEach((b) =>
		b.addEventListener('click', () => pinta(Number(b.dataset.v)))
	);
	all('[data-g]').forEach((b) =>
		b.addEventListener('click', () => {
			gramos = Number(b.dataset.g);
			all('[data-g]').forEach((x) =>
				x.setAttribute('aria-pressed', x === b)
			);
			panes();
		})
	);
	pinta(Number(numero.value) || min);

	// Galería: sin JS cada enlace abre el archivo; con JS, en un visor a pantalla completa (Esc y foco los da <dialog>).
	const dlg = root.querySelector('.hb-dialog');
	if (dlg.showModal) {
		const fichas = [...all('.hb-tira a')];
		const img = dlg.querySelector('img');
		const video = dlg.querySelector('video');
		let actual = 0;
		const muestra = (i) => {
			actual = (i + fichas.length) % fichas.length;
			const a = fichas[actual];
			const esVideo = a.hasAttribute('data-video');
			video.pause();
			img.hidden = esVideo;
			video.hidden = !esVideo;
			dlg.setAttribute('aria-label', a.querySelector('span').textContent);
			dlg.querySelector('.islabeya-zoom__count').textContent =
				`${actual + 1} / ${fichas.length}`;
			if (esVideo) {
				video.poster = a.querySelector('img').currentSrc;
				video.src = a.href;
				// Si el navegador impide reproducir solo, quedan los controles.
				video.play().catch(() => {});
			} else {
				img.src = a.href;
				img.alt = a.querySelector('img').alt;
			}
		};
		fichas.forEach((a, i) =>
			a.addEventListener('click', (e) => {
				e.preventDefault();
				dlg.showModal();
				document.documentElement.style.overflow = 'hidden';
				muestra(i);
			})
		);
		dlg.querySelector('.islabeya-zoom__close').addEventListener('click', () =>
			dlg.close()
		);
		// Pulsar fuera de la foto o el vídeo cierra, como en la ficha.
		dlg.addEventListener('click', (e) => {
			if (e.target === dlg) {
				dlg.close();
			}
		});
		dlg.querySelectorAll('[data-paso]').forEach((b) =>
			b.addEventListener('click', () =>
				muestra(actual + Number(b.dataset.paso))
			)
		);
		dlg.addEventListener('keydown', (e) => {
			// Con el foco en el vídeo, las flechas avanzan o retroceden la reproducción.
			if (e.target !== video && /^Arrow(Left|Right)$/.test(e.key)) {
				muestra(actual + (e.key === 'ArrowLeft' ? -1 : 1));
			}
		});
		// Deslizar: a los lados cambia; hacia abajo cierra.
		let x = 0;
		let y = 0;
		dlg.addEventListener(
			'touchstart',
			(e) => {
				x = e.changedTouches[0].clientX;
				y = e.changedTouches[0].clientY;
			},
			{ passive: true }
		);
		dlg.addEventListener('touchend', (e) => {
			const dx = e.changedTouches[0].clientX - x;
			const dy = e.changedTouches[0].clientY - y;
			// La franja inferior del vídeo es su barra de progreso.
			const enBarra =
				e.target === video &&
				y > video.getBoundingClientRect().bottom - 80;
			if (enBarra) {
				return;
			}
			if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy)) {
				muestra(actual + (dx < 0 ? 1 : -1));
			} else if (dy > 90) {
				dlg.close();
			}
		});
		dlg.addEventListener('close', () => {
			video.pause();
			document.documentElement.style.overflow = '';
		});
	}

	const quieto = window.matchMedia(
		'(prefers-reduced-motion: reduce)'
	).matches;
	const franja = root.querySelector('.hb-franja');
	const pausa = franja.querySelector('button');
	// Fuera de pantalla no se anima: ahorra procesador y batería.
	new IntersectionObserver(([e]) =>
		franja.classList.toggle('is-fuera', !e.isIntersecting)
	).observe(franja);
	pausa.hidden = quieto;
	pausa.addEventListener('click', () =>
		pausa.setAttribute('aria-pressed', franja.classList.toggle('is-paused'))
	);

	const config = root.querySelector('#config');
	new IntersectionObserver(([e]) =>
		root
			.querySelector('.hb-fija')
			.classList.toggle(
				'is-on',
				!e.isIntersecting && e.boundingClientRect.top < 0
			)
	).observe(config);

	if (!quieto) {
		const ver = new IntersectionObserver(
			(es) =>
				es.forEach((e) => {
					if (e.isIntersecting) {
						e.target.classList.add('is-ver');
						ver.unobserve(e.target);
					}
				}),
			{ rootMargin: '0px 0px -10% 0px' }
		);
		root.classList.add('is-anim');
		all('.hb-ap').forEach((e) => ver.observe(e));
	}
})();
