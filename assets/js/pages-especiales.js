/* Índice «En esta página»: abierto sin JS y en escritorio; plegado de entrada en móvil para no empujar el texto. */
(function () {
	const d = document.querySelector('.islabeya-pe__toc details');
	if (d && window.matchMedia('(max-width: 999px)').matches) {
		d.removeAttribute('open');
	}
})();

/* Índice de guías: buscador simple sobre las tarjetas (oculto hasta que hay JS). */
(function () {
	const box = document.querySelector('.islabeya-pe__search');
	const input = box && box.querySelector('input');
	if (!input) {
		return;
	}
	const norm = (t) =>
		t
			.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '');
	const cards = Array.from(
		document.querySelectorAll('.islabeya-pe__cards li')
	);
	const out = box.querySelector('.islabeya-pe__search-n');
	box.hidden = false;
	input.addEventListener('input', () => {
		const q = norm(input.value.trim());
		let n = 0;
		cards.forEach((li) => {
			const ok = !q || norm(li.textContent).includes(q);
			li.hidden = !ok;
			n += ok ? 1 : 0;
		});
		document.querySelectorAll('.islabeya-pe__blk').forEach((b) => {
			b.hidden = !b.querySelector('.islabeya-pe__cards li:not([hidden])');
		});
		let msg = '';
		if (q) {
			msg = n === 1 ? '1 guía encontrada' : `${n} guías encontradas`;
		}
		if (q && !n) {
			msg = 'Ninguna guía coincide. Prueba con otra palabra.';
		}
		out.textContent = msg;
	});
})();
