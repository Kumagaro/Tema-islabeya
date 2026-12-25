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

	// 1 cuadro = 1 saco; cada grupo de 8×5 = 1 big bag.
	const dibuja = (t) => {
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
			(range.value * 1600000) / gramos
		);
	};
	const pinta = (t) => {
		range.value = t;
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
	pinta(Number(range.value));

	// Galería: sin JS cada enlace abre la foto; con JS, en un diálogo (Esc y foco los da <dialog>).
	const dlg = root.querySelector('.hb-dialog');
	if (dlg.showModal) {
		all('.hb-tira a').forEach((a) =>
			a.addEventListener('click', (e) => {
				e.preventDefault();
				const img = dlg.querySelector('img');
				img.src = a.href;
				img.alt = a.querySelector('img').alt;
				dlg.showModal();
			})
		);
		dlg.addEventListener('click', (e) => {
			if (e.target.tagName !== 'IMG') {
				dlg.close();
			}
		});
	}

	const quieto = window.matchMedia(
		'(prefers-reduced-motion: reduce)'
	).matches;
	const franja = root.querySelector('.hb-franja');
	const pausa = franja.querySelector('button');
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
