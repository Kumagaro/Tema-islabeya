/**
 * Espejo JS de la política de contraseñas (D12). La fuente es inc/password-policy.php:
 * los textos y reglas llegan en islabeyaPasswordPolicy. Mismo veredicto que PHP (P-051).
 */
(function () {
	'use strict';

	const data = window.islabeyaPasswordPolicy || { rules: {}, minLength: 8 };

	/**
	 * Códigos de las reglas incumplidas, en el orden de PHP.
	 * @param {string} password Contraseña tal cual se escribió.
	 * @return {string[]} Códigos de regla incumplidos.
	 */
	function failed(password) {
		const ok = {
			length: Array.from(password).length >= data.minLength, // Puntos de código, como mb_strlen.
			letter: /\p{L}/u.test(password),
			number: /\p{Nd}/u.test(password),
		};
		return Object.keys(data.rules).filter(function (code) {
			return !ok[code];
		});
	}

	window.islabeyaPasswordPolicyFailed = failed;

	function bind(input) {
		const scope = input.closest('form') || document;
		const feedback = scope.querySelector('[data-password-feedback]');

		function update() {
			const bad = failed(input.value);
			scope
				.querySelectorAll('[data-password-rule]')
				.forEach(function (li) {
					li.classList.toggle(
						'is-met',
						input.value !== '' &&
							bad.indexOf(
								li.getAttribute('data-password-rule')
							) === -1
					);
				});
			if (feedback) {
				let texto = data.ok;
				if (input.value === '') {
					texto = '';
				} else if (bad.length) {
					texto =
						data.missing +
						' ' +
						bad
							.map(function (c) {
								return data.rules[c].label.toLowerCase();
							})
							.join(', ') +
						'.';
				}
				feedback.textContent = texto;
			}
		}

		input.addEventListener('input', update);
		update();
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-password-policy]').forEach(bind);
	});
})();
