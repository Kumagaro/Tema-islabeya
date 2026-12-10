/**
 * «Dejar de vender» (WP-V): confirma con el diálogo del tema (islabeyaCore.openDialog) antes de enviar el formulario.
 * Sin JS el formulario se envía con su casilla de confirmación, que el servidor exige siempre.
 */
(function () {
	'use strict';

	const dialog = document.getElementById('islabeya-seller-stop-dialog');
	const core = window.islabeyaCore;
	if (!dialog || !core) {
		return;
	}

	document.querySelectorAll('form[data-seller-stop]').forEach((form) => {
		const check = form.querySelector('[data-seller-stop-check]');
		const box = form.elements.confirm;
		if (check) {
			check.hidden = true; // El diálogo hace de confirmación.
		}
		form.addEventListener('submit', (event) => {
			if (box.checked) {
				return;
			}
			event.preventDefault();
			const button = form.querySelector('button[type="submit"]');
			core.openDialog(dialog, button).then((value) => {
				if (value === 'confirm') {
					box.checked = true;
					core.busy(button, true);
					form.submit();
				}
			});
		});
	});
})();
