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

	// Galería: sin JS cada enlace abre la foto; con JS, en un diálogo (Esc y foco los da <dialog>).
	const dlg = root.querySelector('.hb-dialog');
	if (dlg.showModal) {
		all('.hb-tira a').forEach((a) =>
			a.addEventListener('click', (e) => {
				e.preventDefault();
				const img = dlg.querySelector('img');
				const video = dlg.querySelector('video');
				const esVideo = a.hasAttribute('data-video');
				img.hidden = esVideo;
				video.hidden = !esVideo;
				if (esVideo) {
					video.src = a.href;
				} else {
					img.src = a.href;
					img.alt = a.querySelector('img').alt;
				}
				dlg.showModal();
			})
		);
		dlg.addEventListener('click', (e) => {
			if (!['IMG', 'VIDEO'].includes(e.target.tagName)) {
				dlg.close();
			}
		});
		dlg.addEventListener('close', () => dlg.querySelector('video').pause());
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
