/* Índice «En esta página»: abierto sin JS y en escritorio; plegado de entrada en móvil para no empujar el texto. */
(function () {
	const d = document.querySelector('.islabeya-pe__toc details');
	if (d && window.matchMedia('(max-width: 999px)').matches) {
		d.removeAttribute('open');
	}
})();
