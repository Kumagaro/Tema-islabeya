/**
 * Mi cuenta (T054): mejoras sobre formularios que ya funcionan sin JS.
 * - El aviso «guardado» pasa a ser el diálogo de la REF (islabeyaCore.openDialog).
 * - Los municipios se filtran por la provincia elegida (el servidor valida la pertenencia igualmente).
 * - «Guardar» se desactiva mientras no haya cambios (datos y dirección) o falten campos (contraseña), como la REF.
 */
(function () {
	'use strict';

	function saved() {
		const note = document.querySelector('[data-account-saved]');
		const dialog = document.getElementById('islabeya-saved-dialog');
		if (note && dialog && window.islabeyaCore) {
			note.hidden = true;
			window.islabeyaCore.openDialog(dialog, null);
		}
	}

	function cities(province) {
		const city = document.querySelector('[data-account-city]');
		if (!city) {
			return;
		}
		function sync() {
			city.querySelectorAll('optgroup').forEach(function (group) {
				const match =
					province.value === '' ||
					group.getAttribute('data-province') === province.value;
				group.hidden = !match;
				group.disabled = !match;
			});
			const current = city.options[city.selectedIndex];
			if (current && current.parentElement.disabled) {
				city.value = '';
			}
		}
		province.addEventListener('change', sync);
		sync();
	}

	function snapshot(form) {
		return Array.from(new FormData(form).entries())
			.filter(function (pair) {
				return (
					typeof pair[1] === 'string' && pair[0].indexOf('nonce') < 0
				);
			})
			.join('|');
	}

	function guard(form) {
		const button = form.querySelector('[data-account-submit]');
		if (!button) {
			return;
		}
		const initial = snapshot(form);
		const mode = form.getAttribute('data-account-guard');
		function sync() {
			const off =
				mode === 'filled'
					? Array.from(
							form.querySelectorAll('input[aria-required="true"]')
						).some(function (input) {
							return input.value === '';
						})
					: snapshot(form) === initial;
			button.disabled = off;
		}
		['input', 'change'].forEach(function (name) {
			form.addEventListener(name, sync);
		});
		window.addEventListener('pageshow', sync);
		sync();
	}

	// Foto o logo (T055): con JS se elige y se sube sin recargar; sin JS es el formulario normal (POST + redirección).
	function photo(root) {
		const core = window.islabeyaCore;
		const form = root.querySelector('[data-photo-form]');
		const remove = root.querySelector('[data-photo-remove]');
		const input = root.querySelector('[data-photo-file]');
		const preview = root.querySelector('[data-photo-preview]');
		const error = root.querySelector('[data-photo-error]');
		const target = root.getAttribute('data-target');
		const ajax = root.getAttribute('data-ajax');
		const initial = root.getAttribute('data-initial');
		// El avatar de la cabecera, del cajón y del menú lateral se cambian a la vez; el logo solo está aquí.
		const spots = () =>
			target === 'avatar'
				? document.querySelectorAll(
						'.islabeya-avatar:not(.islabeya-avatar--guest)'
					)
				: [preview];

		function show(url) {
			spots().forEach(function (spot) {
				if (!url) {
					const span = document.createElement('span');
					span.className = 'islabeya-avatar__initial';
					span.textContent = initial;
					spot.replaceChildren(span);
					return;
				}
				const img = new Image();
				img.alt = '';
				img.width = 192;
				img.height = 192;
				img.src = url;
				spot.replaceChildren(img);
			});
		}

		function fail(message) {
			error.textContent = message;
			error.hidden = false;
			input.setAttribute('aria-invalid', 'true');
		}

		async function send(payload, button, done) {
			error.hidden = true;
			input.removeAttribute('aria-invalid');
			core.busy(button, true);
			input.disabled = true;
			let ok = false;
			try {
				const res = await fetch(ajax, {
					method: 'POST',
					body: payload,
					credentials: 'same-origin',
				});
				const json = await res.json();
				ok = json.success;
				if (ok) {
					done(json.data);
				} else {
					fail(json.data.message);
				}
			} catch {
				fail('No pudimos guardar la imagen. Inténtalo con otra.');
			}
			input.disabled = false;
			core.busy(button, false);
			return ok;
		}

		function body(action) {
			const data = new FormData();
			data.append('action', action);
			data.append('nonce', form.elements.nonce.value);
			data.append('target', target);
			return data;
		}

		form.querySelector('[data-photo-submit]').hidden = true;
		input.addEventListener('change', function () {
			const file = input.files[0];
			if (!file) {
				return;
			}
			if (file.size > 5 * 1024 * 1024) {
				input.value = '';
				fail('La imagen supera 5 MB.');
				return;
			}
			const data = body('islabeya_upload_image');
			data.append('file', file);
			const local = URL.createObjectURL(file);
			const before = preview.innerHTML;
			preview.replaceChildren(
				Object.assign(new Image(), { src: local, alt: '' })
			);
			send(data, preview, function (res) {
				show(res.url);
				remove.hidden = false;
				core.toast(
					target === 'avatar'
						? 'Tu nueva foto de perfil'
						: 'Tu nuevo logo'
				);
			}).then(function (ok) {
				if (!ok) {
					preview.innerHTML = before;
				}
				URL.revokeObjectURL(local);
				input.value = '';
			});
		});
		remove.addEventListener('submit', function (event) {
			event.preventDefault();
			send(
				body('islabeya_remove_image'),
				remove.querySelector('button'),
				function () {
					show('');
					remove.hidden = true;
					core.toast('Imagen quitada');
				}
			);
		});
	}

	function init() {
		saved();
		document.querySelectorAll('[data-photo]').forEach(photo);
		document.querySelectorAll('[data-account-province]').forEach(cities);
		document.querySelectorAll('[data-account-guard]').forEach(guard);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
