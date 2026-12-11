/**
 * Pedidos y retiros del panel del vendedor (WP-H3).
 *
 * Mejora progresiva sobre las plantillas `dokan/orders/*` y `dokan/withdraw/*`: todo funciona sin este script (los
 * enlaces y formularios siguen su curso en Dokan). Con él:
 * - confirmación con el diálogo del tema en los enlaces `data-islabeya-confirm` (acciones de fila, cancelar un retiro);
 * - validación con el error junto al campo en acciones en lote, filtro de fechas, notas y solicitud de retiro;
 * - botón de imprimir el albarán, foco al abrir los formularios de Dokan y avisos breves al terminar sus peticiones AJAX.
 *
 * No se escribe ningún dato personal (ni el carnet) en el DOM desde aquí.
 *
 * @see docs/pasos-wph3-pedidos.md
 */
(function () {
	'use strict';

	const cfg = window.islabeyaOrders || {};
	const core = window.islabeyaCore;
	const $ = window.jQuery;

	// ---------- Confirmación con el diálogo del tema ----------
	const dialog = document.getElementById('islabeya-ord-confirm');
	document.addEventListener('click', (event) => {
		const link = event.target.closest('a[data-islabeya-confirm]');
		if (!link || !dialog || !core) {
			return;
		}
		event.preventDefault();
		const text = dialog.querySelector('.islabeya-dialog__text');
		if (text) {
			text.textContent =
				link.getAttribute('data-islabeya-confirm') ||
				cfg.defaultConfirm ||
				'';
		}
		core.openDialog(dialog, link).then((value) => {
			if ('confirm' === value) {
				core.busy(link, true);
				window.location.href = link.href;
			}
		});
	});

	// ---------- Errores junto al campo ----------
	function showError(field, box, message) {
		box.textContent = message;
		box.hidden = false;
		if (field) {
			field.setAttribute('aria-invalid', 'true');
			field.focus();
		}
	}

	function clearError(field, box) {
		box.textContent = '';
		box.hidden = true;
		if (field) {
			field.removeAttribute('aria-invalid');
		}
	}

	// Capturar el envío antes que los manejadores de Dokan (jQuery) permite pararlo.
	function guardSubmit(form, check) {
		if (!form) {
			return;
		}
		document.addEventListener(
			'submit',
			(event) => {
				if (event.target === form && !check(event)) {
					event.preventDefault();
					event.stopImmediatePropagation();
				}
			},
			true
		);
	}

	// Acciones en lote: hace falta una acción y al menos un pedido.
	const bulk = document.getElementById('order-filter');
	const bulkMsg = document.getElementById('islabeya-ord-bulk-msg');
	const bulkSelect = document.getElementById('bulk-order-action-selector');
	guardSubmit(bulk, (event) => {
		const submitter = event.submitter;
		if (!submitter || 'bulk_order_status_change' !== submitter.name) {
			return true;
		}
		const checked = bulk.querySelectorAll(
			'input[name="bulk_orders[]"]:checked'
		).length;
		let message = '';
		if (bulkSelect && '-1' === bulkSelect.value) {
			message = cfg.noAction;
		} else if (!checked) {
			message = cfg.noneSelected;
		}
		if (!message || !bulkMsg) {
			return true;
		}
		showError(null, bulkMsg, message);
		return false;
	});
	if (bulk && bulkMsg) {
		bulk.addEventListener('change', () => clearError(null, bulkMsg));
	}

	// Filtro de fechas: «Hasta» no puede ser anterior a «Desde».
	const filterForm = document.getElementById('islabeya-ord-filter-form');
	const from = document.getElementById('order_filter_start_date');
	const to = document.getElementById('order_filter_end_date');
	const dateError = document.getElementById('islabeya-ord-date-error');
	guardSubmit(filterForm, () => {
		if (
			from &&
			to &&
			dateError &&
			from.value &&
			to.value &&
			to.value < from.value
		) {
			showError(to, dateError, cfg.dateOrder);
			return false;
		}
		return true;
	});
	[from, to].forEach((input) => {
		if (input && dateError) {
			input.addEventListener('input', () => clearError(to, dateError));
		}
	});

	// Exportar a CSV no recarga la página: core.js dejaría el botón ocupado para siempre.
	document.querySelectorAll('form[data-islabeya-export]').forEach((form) => {
		form.addEventListener('submit', (event) => {
			const submitter = event.submitter;
			setTimeout(() => {
				form.removeAttribute('data-islabeya-submitting');
				if (core && submitter) {
					core.busy(submitter, false);
				}
			}, 2500);
		});
	});

	// ---------- Detalle del pedido ----------
	const print = document.querySelector('[data-islabeya-print]');
	if (print) {
		print.hidden = false;
		print.addEventListener('click', () => window.print());
	}

	// Nota vacía: error junto al campo en vez de no hacer nada.
	const noteForm = document.getElementById('add-order-note');
	const noteField = document.getElementById('add-note-content');
	const noteError = document.getElementById('islabeya-ord-note-error');
	guardSubmit(noteForm, () => {
		if (noteField && noteError && !noteField.value.trim()) {
			showError(noteField, noteError, cfg.noteEmpty);
			return false;
		}
		return true;
	});
	if (noteField && noteError) {
		noteField.addEventListener('input', () =>
			clearError(noteField, noteError)
		);
	}

	// Foco al abrir y cerrar los formularios que abre Dokan (cambio de estado y seguimiento).
	document.addEventListener('click', (event) => {
		const edit = event.target.closest('a.dokan-edit-status');
		const cancel = event.target.closest('a.dokan-cancel-status');
		const track = event.target.closest('#dokan-add-tracking-number');
		const trackClose = event.target.closest('#dokan-cancel-tracking-note');
		if (edit) {
			const row = edit.closest('li');
			setTimeout(() => {
				const field =
					row && row.nextElementSibling
						? row.nextElementSibling.querySelector(
								'.islabeya-select__btn, select, button'
							)
						: null;
				if (field) {
					field.focus();
				}
			}, 0);
		} else if (cancel) {
			const back =
				cancel.closest('li') &&
				cancel.closest('li').previousElementSibling
					? cancel
							.closest('li')
							.previousElementSibling.querySelector(
								'a.dokan-edit-status'
							)
					: null;
			setTimeout(() => back && back.focus(), 0);
		} else if (track) {
			setTimeout(() => {
				const field = document.getElementById('shipping_provider');
				if (field) {
					field.focus();
				}
			}, 350);
		} else if (trackClose) {
			setTimeout(() => {
				const open = document.getElementById(
					'dokan-add-tracking-number'
				);
				if (open) {
					open.focus();
				}
			}, 350);
		}
	});

	// Avisos breves al terminar las peticiones AJAX de Dokan (el backend no cambia).
	if ($ && core) {
		$(document).ajaxComplete((event, xhr, settings) => {
			const body = 'string' === typeof settings.data ? settings.data : '';
			if (200 !== xhr.status || !body) {
				return;
			}
			if (-1 !== body.indexOf('action=dokan_change_status')) {
				core.toast(cfg.statusUpdated);
			} else if (-1 !== body.indexOf('action=dokan_add_order_note')) {
				core.toast(cfg.noteAdded);
				document
					.querySelectorAll('.islabeya-ord-notes__none')
					.forEach((item) => item.remove());
			} else if (
				-1 !== body.indexOf('action=dokan_add_shipping_tracking_info')
			) {
				core.toast(cfg.trackingAdded);
				document
					.querySelectorAll('.islabeya-ord-notes__none')
					.forEach((item) => item.remove());
			}
		});
	}

	// ---------- Retiros ----------
	const amount = document.getElementById('withdraw-amount');
	const amountError = document.getElementById('islabeya-withdraw-error');
	const wform = document.getElementById('dokan-handle-withdraw-request');

	function parseAmount(raw) {
		const decimal = (window.dokan && window.dokan.mon_decimal_point) || '.';
		let value = String(raw).replace(/[^\d.,-]/g, '');
		if (',' === decimal) {
			value = value.replace(/\./g, '').replace(',', '.');
		} else {
			value = value.replace(/,/g, '');
		}
		return parseFloat(value);
	}

	// Antes que el clic de Dokan (jQuery en el botón): si no es válido no se envía nada.
	document.addEventListener(
		'click',
		(event) => {
			if (
				!event.target.closest('#dokan-withdraw-request-submit') ||
				!amount ||
				!amountError ||
				!wform
			) {
				return;
			}
			const value = parseAmount(amount.value);
			const balance = parseFloat(wform.getAttribute('data-balance'));
			const min = parseFloat(wform.getAttribute('data-min'));
			let message = '';
			if (!amount.value.trim()) {
				message = cfg.amountEmpty;
			} else if (!(value > 0)) {
				message = cfg.amountInvalid;
			} else if (balance >= 0 && value > balance + 0.000001) {
				message = cfg.amountTooHigh;
			} else if (min > 0 && value < min) {
				message = (cfg.amountMin || '').replace(
					'%s',
					wform.getAttribute('data-min-label') || min
				);
			}
			if (message) {
				event.preventDefault();
				event.stopPropagation();
				event.stopImmediatePropagation();
				showError(amount, amountError, message);
			}
		},
		true
	);
	if (amount && amountError) {
		amount.addEventListener('input', () => clearError(amount, amountError));
	}

	// Dokan calcula la comisión al cambiar el método o escribir el importe: se calcula también al cargar.
	if ($ && wform) {
		$(function () {
			setTimeout(() => $('#withdraw-method').trigger('change'), 300);
		});
	}

	// «Solicitar retiro» lleva al formulario y deja el foco en el importe.
	document.addEventListener('click', (event) => {
		const link = event.target.closest('a[href="#islabeya-withdraw-form"]');
		if (link && amount) {
			setTimeout(() => amount.focus({ preventScroll: true }), 50);
		}
	});
})();
