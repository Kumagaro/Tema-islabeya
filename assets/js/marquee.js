/**
 * Marquesina de marcas (RF-209, DV-05). La animación es CSS (transform); aquí solo:
 * - la duración, para ir a 30 px/s como la REF (ancho de una copia de la lista / 30);
 * - el botón de pausa (empieza en pausa con prefers-reduced-motion, y entonces el CSS no anima).
 */
(function () {
	'use strict';

	document.querySelectorAll('[data-islabeya-marquee]').forEach((mq) => {
		const set = mq.querySelector('.islabeya-mq__set');
		const toggle = mq
			.closest('.islabeya-brands')
			?.querySelector('.islabeya-motion-toggle');
		const speed = () => {
			if (set) {
				mq.style.setProperty(
					'--islabeya-mq-d',
					`${Math.max(8, set.getBoundingClientRect().width / 30)}s`
				);
			}
		};
		speed();
		window.addEventListener('resize', speed);
		if (toggle && window.islabeyaMotionToggle) {
			toggle.hidden = false;
			window.islabeyaMotionToggle(toggle, (paused) =>
				mq.classList.toggle('is-paused', paused)
			);
		}
	});
})();
