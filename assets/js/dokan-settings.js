/**
 * Ajustes de la tienda y métodos de cobro del panel del vendedor (WP-H4).
 *
 * Mejora progresiva sobre las plantillas `dokan/settings/*`. Dokan guarda por AJAX con jQuery (`action=dokan_settings`):
 * este script no cambia esa petición, solo la prepara y la acompaña. Con él:
 * - validación antes de enviar con el error junto al campo (`aria-describedby` apunta a `{id}-err`), sin los mensajes
 *   de jQuery Validate (los campos no llevan `required`);
 * - subida de logo y banner con la política de imagen del tema (`islabeya_upload_image`: tipo real, 5 MB, WebP sin
 *   metadatos), vista previa, quitar y el id que Dokan guarda en `dokan_gravatar` / `dokan_banner`;
 * - horario con horas nativas: escribe en los campos ocultos el formato «09:00 am» que espera Dokan;
 * - aviso breve al guardar y errores del servidor en una lista; confirmación al desconectar un método de cobro.
 *
 * @see docs/pasos-wph4-ajustes.md
 */
(function () {
	'use strict';

	const cfg = window.islabeyaSettings || {};
	const core = window.islabeyaCore;
	const $ = window.jQuery;
	let uid = 0;

	// ---------- Errores junto al campo ----------
	function errorBox(field) {
		if (!field.id) {
			field.id = 'islabeya-set-f' + ++uid;
		}
		let box = document.getElementById(field.id + '-err');
		if (!box) {
			box = document.createElement('p');
			box.className = 'islabeya-field-error';
			box.id = field.id + '-err';
			box.setAttribute('role', 'alert');
			box.hidden = true;
			const anchor = field.closest('.islabeya-select') || field;
			anchor.insertAdjacentElement('afterend', box);
			const ids = (field.getAttribute('aria-describedby') || '')
				.split(' ')
				.filter(Boolean);
			ids.push(box.id);
			field.setAttribute('aria-describedby', ids.join(' '));
		}
		return box;
	}

	function showError(field, message) {
		const box = errorBox(field);
		box.textContent = message;
		box.hidden = false;
		field.setAttribute('aria-invalid', 'true');
	}

	function clearError(field) {
		const box = document.getElementById((field.id || '') + '-err');
		if (box) {
			box.textContent = '';
			box.hidden = true;
		}
		field.removeAttribute('aria-invalid');
	}

	function clearAll(form) {
		form.querySelectorAll('[aria-invalid="true"]').forEach(clearError);
		form.querySelectorAll('.islabeya-set-day__err').forEach((box) => {
			box.textContent = '';
			box.hidden = true;
		});
	}

	// ---------- Validación ----------
	const digits = (value) => String(value).replace(/\D+/g, '');

	function nameProblem(field) {
		const value = field.value.trim();
		if (!value) {
			return cfg.nameEmpty;
		}
		return field.maxLength > 0 && value.length > field.maxLength
			? cfg.nameLong
			: '';
	}

	function phoneProblem(field) {
		const value = digits(field.value);
		return value && (value.length < 6 || value.length > 15)
			? cfg.phoneInvalid
			: '';
	}

	function tncText(area) {
		const editor =
			window.tinyMCE && window.tinyMCE.get && window.tinyMCE.get(area.id);
		return editor && !editor.isHidden()
			? editor.getContent({ format: 'text' })
			: area.value.replace(/<[^>]*>/g, ' ');
	}

	// Escribe en los campos ocultos del horario el formato de Dokan («09:00 am») y devuelve los problemas.
	function prepareTimes(form) {
		const problems = [];
		const enabled = form.querySelector('#dokan-store-time-enable');
		form.querySelectorAll('[data-set-day]').forEach((row) => {
			const open = row.querySelector('[data-set-day-toggle]').checked;
			const from = row.querySelector('[data-set-from]');
			const to = row.querySelector('[data-set-to]');
			const fromH = row.querySelector('[data-set-from-h]');
			const toH = row.querySelector('[data-set-to-h]');
			const box = row.querySelector('.islabeya-set-day__err');
			const convert = (value) => {
				const [h, m] = value.split(':').map(Number);
				return (
					String(h % 12 || 12).padStart(2, '0') +
					':' +
					String(m).padStart(2, '0') +
					(h >= 12 ? ' pm' : ' am')
				);
			};
			fromH.value = open && from.value ? convert(from.value) : '';
			toH.value = open && to.value ? convert(to.value) : '';
			box.textContent = '';
			box.hidden = true;
			from.removeAttribute('aria-invalid');
			to.removeAttribute('aria-invalid');
			if (!open || !enabled || !enabled.checked) {
				return;
			}
			const name = row
				.querySelector('.islabeya-set-day__name')
				.textContent.trim();
			let message = '';
			if (!from.value || !to.value) {
				message = cfg.timeEmpty.replace('%s', name);
			} else if (from.value >= to.value) {
				message = cfg.timeOrder.replace('%s', name);
			}
			if (message) {
				box.textContent = message;
				box.hidden = false;
				(from.value ? to : from).setAttribute('aria-invalid', 'true');
				problems.push({
					field: from.value ? to : from,
					message,
					silent: true,
				});
			}
		});
		return problems;
	}

	function validate(form) {
		const problems = [];
		const add = (field, message) =>
			message && problems.push({ field, message });
		const name = form.querySelector('#dokan_store_name');
		if (name) {
			add(name, nameProblem(name));
		}
		const phone = form.querySelector('#islabeya-set-phone');
		if (phone) {
			add(phone, phoneProblem(phone));
		}
		const tnc = form.querySelector('#dokan_store_tnc');
		const tncOn = form.querySelector('#dokan_store_tnc_enable');
		if (tnc && tncOn && tncOn.checked && !tncText(tnc).trim()) {
			add(tnc, cfg.tncEmpty);
		}
		form.querySelectorAll(
			'[aria-required="true"], [data-set-required]'
		).forEach((field) => {
			if (
				field === name ||
				field.disabled ||
				'BUTTON' === field.tagName || // El botón del selector del tema copia aria-required: vale el select nativo.
				problems.some((p) => p.field === field)
			) {
				return;
			}
			const empty =
				'checkbox' === field.type
					? !field.checked
					: !String(field.value).trim();
			if (empty) {
				add(
					field,
					field.getAttribute('data-set-required') || cfg.required
				);
			}
		});
		form.querySelectorAll(
			'input[data-set-email], input[type="email"]'
		).forEach((field) => {
			const value = field.value.trim();
			if (value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
				add(field, cfg.emailInvalid);
			}
		});
		problems.push(...prepareTimes(form));
		return problems;
	}

	// Antes que jQuery Validate y el envío de Dokan: si algo no es válido no se envía nada.
	document.addEventListener(
		'submit',
		(event) => {
			const form = event.target;
			if (!form.matches || !form.matches('#store-form, #payment-form')) {
				return;
			}
			clearAll(form);
			const problems = validate(form);
			if (!problems.length) {
				return;
			}
			event.preventDefault();
			event.stopImmediatePropagation();
			problems.forEach((p) => !p.silent && showError(p.field, p.message));
			const first = problems[0].field;
			const target = first.closest('.islabeya-select')
				? first.closest('.islabeya-select').querySelector('button') ||
					first
				: first;
			target.focus();
		},
		true
	);

	// Un error se quita al corregir el campo; nombre y teléfono se comprueban al salir de ellos.
	document.addEventListener('input', (event) => {
		const field = event.target;
		if (field.matches && field.matches('[aria-invalid="true"]')) {
			clearError(field);
		}
	});
	document.addEventListener('change', (event) => {
		const field = event.target;
		if (field.matches && field.matches('[aria-invalid="true"]')) {
			clearError(field);
		}
	});
	document.addEventListener('focusout', (event) => {
		const field = event.target;
		if (!field.matches) {
			return;
		}
		let problem = '';
		if (field.matches('#dokan_store_name')) {
			problem = nameProblem(field);
		} else if (field.matches('#islabeya-set-phone')) {
			problem = phoneProblem(field);
		}
		if (problem) {
			showError(field, problem);
		}
	});

	// Los campos de correo de los métodos de Dokan (clase `email`) los valida este script: sin la clase, jQuery Validate
	// no pinta además su propio mensaje en inglés junto al nuestro.
	document.querySelectorAll('#payment-form input.email').forEach((input) => {
		input.classList.remove('email');
		input.setAttribute('data-set-email', '');
	});

	// ---------- Horario ----------
	const schedule = document.getElementById('islabeya-set-schedule');
	const scheduleOn = document.getElementById('dokan-store-time-enable');
	if (schedule && scheduleOn) {
		scheduleOn.addEventListener('change', () => {
			schedule.hidden = !scheduleOn.checked;
		});
	}
	document.querySelectorAll('[data-set-day-toggle]').forEach((toggle) => {
		toggle.addEventListener('change', () => {
			const row = toggle.closest('[data-set-day]');
			row.toggleAttribute('data-closed', !toggle.checked);
			row.querySelectorAll('[data-set-from], [data-set-to]').forEach(
				(input) => {
					input.disabled = !toggle.checked;
					input.removeAttribute('aria-invalid');
				}
			);
			const box = row.querySelector('.islabeya-set-day__err');
			box.textContent = '';
			box.hidden = true;
		});
	});

	// ---------- Logo y banner ----------
	function initImage(box) {
		const target = box.dataset.target;
		const kind = box.dataset.kind;
		const hidden = box.querySelector('[data-set-image-id]');
		const file = box.querySelector('[data-set-image-file]');
		const img = box.querySelector('[data-set-image-img]');
		const empty = box.querySelector('[data-set-image-empty]');
		const remove = box.querySelector('[data-set-image-remove]');
		const pick = box.querySelector('.islabeya-set-img__pick');
		const error = document.getElementById(
			file.id.replace(/-file$/, '-err')
		);

		function fail(message) {
			error.textContent = message;
			error.hidden = false;
			file.setAttribute('aria-invalid', 'true');
			file.value = '';
		}

		function show(url) {
			img.hidden = !url;
			empty.hidden = !!url;
			if (url) {
				img.src = url;
			}
			remove.hidden = !url;
		}

		async function send(data, done) {
			error.hidden = true;
			file.removeAttribute('aria-invalid');
			if (core) {
				core.busy(pick, true);
			}
			file.disabled = true;
			remove.disabled = true;
			try {
				const res = await fetch(cfg.ajax, {
					method: 'POST',
					body: data,
					credentials: 'same-origin',
				});
				const json = await res.json();
				if (json.success) {
					done(json.data || {});
				} else {
					fail((json.data && json.data.message) || cfg.imageFail);
				}
			} catch {
				fail(cfg.imageFail);
			}
			file.disabled = false;
			remove.disabled = false;
			if (core) {
				core.busy(pick, false);
			}
		}

		function body(action) {
			const data = new FormData();
			data.append('action', action);
			data.append('nonce', cfg.nonce);
			data.append('target', target);
			return data;
		}

		// Dimensiones antes de subir: así el aviso dice qué pasa (el servidor solo diría «no pudimos guardarla»).
		function tooSmall(blob) {
			return new Promise((resolve) => {
				const probe = new Image();
				const url = URL.createObjectURL(blob);
				probe.onload = () => {
					URL.revokeObjectURL(url);
					resolve(
						Math.min(probe.naturalWidth, probe.naturalHeight) <
							cfg.minSide
					);
				};
				probe.onerror = () => {
					URL.revokeObjectURL(url);
					resolve(false);
				};
				probe.src = url;
			});
		}

		file.addEventListener('change', async () => {
			const chosen = file.files[0];
			if (!chosen) {
				return;
			}
			error.hidden = true;
			file.removeAttribute('aria-invalid');
			if (!/^image\/(jpeg|png|webp)$/.test(chosen.type)) {
				fail(cfg.imageType);
				return;
			}
			if (chosen.size > cfg.maxBytes) {
				fail(cfg.imageSize);
				return;
			}
			if (await tooSmall(chosen)) {
				fail(cfg.imageSmall);
				return;
			}
			const data = body('islabeya_upload_image');
			data.append('file', chosen);
			await send(data, (res) => {
				hidden.value = res.id || '';
				show(res.url);
				if (core) {
					core.toast('logo' === kind ? cfg.logoDone : cfg.bannerDone);
				}
			});
			file.value = '';
		});

		remove.addEventListener('click', async () => {
			await send(body('islabeya_remove_image'), () => {
				hidden.value = '0';
				show('');
				if (core) {
					core.toast(cfg.imageRemoved);
				}
			});
			file.focus();
		});
	}
	document.querySelectorAll('[data-set-image]').forEach(initImage);

	// ---------- Guardado por AJAX (el de Dokan): avisos ----------
	function responseOf(xhr) {
		if (xhr.responseJSON) {
			return xhr.responseJSON;
		}
		try {
			return JSON.parse(xhr.responseText);
		} catch {
			return null;
		}
	}

	function showFailure(messages) {
		const holder = document.querySelector('.dokan-ajax-response');
		if (!holder) {
			return;
		}
		const alert = document.createElement('div');
		alert.className = 'dokan-alert dokan-alert-danger';
		alert.tabIndex = -1;
		const title = document.createElement('strong');
		title.textContent = cfg.failed;
		alert.append(title);
		const list = document.createElement('ul');
		messages.forEach((text) => {
			const item = document.createElement('li');
			item.textContent = text;
			list.append(item);
		});
		alert.append(list);
		holder.replaceChildren(alert);
		alert.focus({ preventScroll: true });
	}

	if ($) {
		$(document).ajaxComplete((event, xhr, settings) => {
			const sent = 'string' === typeof settings.data ? settings.data : '';
			if (-1 === sent.indexOf('action=dokan_settings')) {
				return;
			}
			const json = responseOf(xhr);
			if (json && json.success) {
				document
					.querySelectorAll('#store-form, #payment-form')
					.forEach(clearAll);
				if (core) {
					core.toast(cfg.saved);
				}
				return;
			}
			const data = json && json.data;
			const messages = (Array.isArray(data) ? data : [data])
				.filter((text) => 'string' === typeof text && text)
				.map((text) => text.replace(/<[^>]*>/g, ''));
			showFailure(messages.length ? messages : [cfg.failed]);
		});
		// Si la petición no llega, Dokan deja el indicador de carga para siempre y no avisa.
		$(document).ajaxError((event, xhr, settings) => {
			const sent = 'string' === typeof settings.data ? settings.data : '';
			if (-1 !== sent.indexOf('action=dokan_settings')) {
				document
					.querySelectorAll('.dokan-loading')
					.forEach((spinner) => spinner.remove());
				showFailure([cfg.requestFailed]);
			}
		});
	}

	// ---------- Desconectar un método de cobro: confirmación del tema ----------
	const dialog = document.getElementById('islabeya-set-confirm');
	document.addEventListener(
		'click',
		(event) => {
			const button = event.target.closest('[data-set-confirm]');
			if (
				!button ||
				button.hasAttribute('data-set-confirmed') ||
				!dialog ||
				!core
			) {
				return;
			}
			event.preventDefault();
			event.stopImmediatePropagation();
			const text = dialog.querySelector('.islabeya-dialog__text');
			if (text) {
				text.textContent = button.getAttribute('data-set-confirm');
			}
			core.openDialog(dialog, button).then((value) => {
				if ('confirm' === value) {
					button.setAttribute('data-set-confirmed', '');
					button.click();
					button.removeAttribute('data-set-confirmed');
				}
			});
		},
		true
	);
})();
