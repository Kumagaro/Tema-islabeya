/**
 * Panel del vendedor, pantallas de producto (WP-H2): listado, alta y edición de producto de Dokan Lite.
 *
 * - Avisos de éxito de Dokan como aviso breve (toast) del tema.
 * - Listado: confirmación de borrado (un producto o el lote) con el diálogo del tema; sin SweetAlert.
 * - Edición: validación antes de enviar (nombre, categoría, precios, fechas de la oferta, unidades) con errores
 *   asociados a cada campo, resumen, foco al primero y botón de guardar ocupado; fechas de la oferta con
 *   disclosure; imágenes con nombres accesibles y foco que no se pierde; ventana de categorías como diálogo
 *   (foco atrapado, Escape, fondo inactivo, foco devuelto) con listas operables con teclado.
 *
 * El envío del formulario y los hooks siguen siendo los de Dokan (assets/js/dokan.js): aquí solo se valida antes y
 * se mejora la accesibilidad.
 *
 * @see docs/pasos-wph2-productos.md
 */
(function () {
	'use strict';

	const core = window.islabeyaCore;
	const T = window.islabeyaProd || {};
	const $$ = (selector, root) =>
		Array.from((root || document).querySelectorAll(selector));

	// ---------- Avisos de éxito -> toast ----------
	$$('[data-islabeya-saved], [data-islabeya-toast]').forEach((notice) => {
		const text = (
			notice.querySelector('strong') || notice
		).textContent.trim();
		if (core && text) {
			core.toast(text);
			notice.remove();
		}
	});

	// ---------- Botones de Dokan que son enlaces: Espacio también los activa ----------
	document.addEventListener('keydown', (event) => {
		const control = event.target.closest(
			'a[role="button"], [role="button"][tabindex], li[role="option"]'
		);
		if (
			control &&
			(event.key === ' ' ||
				(event.key === 'Enter' && control.tagName !== 'A'))
		) {
			event.preventDefault();
			control.click();
		}
	});

	// ---------- Listado: confirmar el borrado ----------
	const dialog = document.getElementById('islabeya-prod-delete-dialog');
	if (dialog && core) {
		const confirmDelete = (text, opener) => {
			dialog.querySelector('.islabeya-dialog__text').textContent = text;
			return core
				.openDialog(dialog, opener)
				.then((value) => value === 'confirm');
		};

		document.addEventListener('click', (event) => {
			const link = event.target.closest('[data-islabeya-prod-delete]');
			if (!link) {
				return;
			}
			event.preventDefault();
			confirmDelete(
				(T.delName || '%s').replace(
					'%s',
					link.dataset.islabeyaProdDelete
				),
				link
			).then((ok) => {
				if (ok) {
					window.location.href = link.href;
				}
			});
		});

		const bulk = document.getElementById('product-filter');
		const message = document.getElementById('islabeya-prod-bulk-msg');
		if (bulk && message) {
			const select = document.getElementById(
				'bulk-product-action-selector'
			);
			const say = (text) => {
				message.textContent = text;
				message.hidden = !text;
			};
			bulk.addEventListener('change', () => say(''));
			bulk.addEventListener('submit', (event) => {
				const picked = $$('.cb-select-items:checked', bulk).length;
				if (select.value === '-1') {
					event.preventDefault();
					say(T.noAction);
					select.focus();
				} else if (!picked) {
					event.preventDefault();
					say(T.noneSelected);
				} else if (select.value === 'delete') {
					event.preventDefault();
					confirmDelete(
						(T.delBulk || '%d').replace('%d', picked),
						document.getElementById('bulk-product-action')
					).then((ok) => {
						if (ok) {
							bulk.submit();
						}
					});
				}
			});
		}
	}

	// ---------- Edición ----------
	const form = document.querySelector('form.islabeya-prod-form');

	// Ventana de categorías de Dokan como diálogo.
	const modal = document.getElementById('dokan-product-category-modal');
	if (modal && core) {
		document.body.appendChild(modal); // Debe colgar de <body> para dejar inactivo el resto de la página.
		const box = modal.querySelector(
			'.dokan-product-category-modal-content'
		);
		const FOCUSABLE =
			'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';
		let restore = null;
		let opener = null;

		const isOpen = () =>
			modal.style.display && modal.style.display !== 'none';
		const syncOpen = () => {
			if (isOpen() && !restore) {
				opener = document.querySelector(
					'.dokan-select-product-category-container[data-activate="yes"] .dokan-category-open-modal'
				);
				restore = core.inertOutside([
					modal,
					document.getElementById('islabeya-toast-region'),
				]);
				document
					.getElementById('dokan-single-cat-search-input')
					.focus();
			} else if (!isOpen() && restore) {
				restore();
				restore = null;
				if (opener && document.contains(opener)) {
					opener.focus();
				}
			}
		};
		new MutationObserver(syncOpen).observe(modal, {
			attributes: true,
			attributeFilter: ['style'],
		});

		modal.addEventListener('keydown', (event) => {
			if (event.key === 'Escape') {
				event.preventDefault();
				event.stopPropagation();
				document.getElementById('dokan-category-close-modal').click();
			} else if (event.key === 'Tab') {
				const items = $$(FOCUSABLE, box).filter(
					(el) => el.getClientRects().length
				);
				const first = items[0];
				const last = items[items.length - 1];
				if (
					event.shiftKey &&
					box.ownerDocument.activeElement === first
				) {
					event.preventDefault();
					last.focus();
				} else if (
					!event.shiftKey &&
					box.ownerDocument.activeElement === last
				) {
					event.preventDefault();
					first.focus();
				}
			}
		});

		// Listas de categorías y resultados de la búsqueda: opciones con teclado.
		const markList = () => {
			$$('.dokan-product-category-ul').forEach((list, index) => {
				list.setAttribute('role', 'listbox');
				list.setAttribute(
					'aria-label',
					(T.catLevel || 'Nivel %d').replace('%d', index + 1)
				);
			});
			$$('.dokan-product-category-li, .dokan-cat-search-res-li').forEach(
				(item) => {
					item.setAttribute('role', 'option');
					item.tabIndex = 0;
					item.setAttribute(
						'aria-selected',
						String(
							item.classList.contains(
								'dokan-product-category-li-active'
							)
						)
					);
				}
			);
			const results = document.getElementById('dokan-cat-search-res-ul');
			results?.setAttribute('role', 'listbox');
			results?.setAttribute('aria-label', T.catResults || '');
		};
		['dokan-single-categories', 'dokan-cat-search-res-ul'].forEach((id) => {
			const list = document.getElementById(id);
			if (list) {
				new MutationObserver(markList).observe(list, {
					childList: true,
					subtree: true,
					attributes: true,
					attributeFilter: ['class'],
				});
			}
		});
	}

	if (!form) {
		return;
	}

	// Fechas de la oferta: disclosure; al ocultarlas se vacían (como el «Cancelar» de Dokan).
	const toggle = form.querySelector('[data-islabeya-schedule]');
	const dates = document.getElementById('islabeya-prod-sale-dates');
	if (toggle && dates) {
		toggle.addEventListener('click', () => {
			const open = dates.hidden;
			dates.hidden = !open;
			toggle.setAttribute('aria-expanded', String(open));
			toggle.textContent = open ? T.scheduleOff : T.scheduleOn;
			if (open) {
				dates.querySelector('input').focus();
			} else {
				$$('input', dates).forEach((input) => (input.value = ''));
				clearError('_sale_price_dates');
			}
		});
		toggle.textContent =
			toggle.getAttribute('aria-expanded') === 'true'
				? T.scheduleOff
				: T.scheduleOn;
	}

	// Imágenes: nombres accesibles también en lo que añade el JS de Dokan.
	const fixImages = () => {
		$$('#product_images_container li.image').forEach((item, index) => {
			const img = item.querySelector('img');
			if (img && !img.hasAttribute('alt')) {
				img.alt = `${T.galleryImage} ${index + 1}`;
			}
			const del = item.querySelector('.action-delete');
			if (del && !del.hasAttribute('role')) {
				del.setAttribute('role', 'button');
				del.setAttribute('aria-label', T.removeGallery);
				del.innerHTML = '<span aria-hidden="true">&times;</span>';
			}
		});
		$$(
			'.insert-file-row, .upload_file_button, .dokan-product-delete'
		).forEach((link) => link.setAttribute('role', 'button'));
		$$('input[name="_wc_file_names[]"]').forEach((input) =>
			input.setAttribute('aria-label', T.fileName)
		);
		$$('input[name="_wc_file_urls[]"]').forEach((input) =>
			input.setAttribute('aria-label', T.fileUrl)
		);
	};
	fixImages();
	new MutationObserver(fixImages).observe(form, {
		childList: true,
		subtree: true,
	});

	// El foco no se pierde cuando Dokan oculta el botón en el que se estaba.
	// El modal de medios devuelve el foco al botón que lo abrió (ya oculto) al cerrarse: se espera a que se cierre y
	// entonces se mueve el foco al control que sigue visible.
	const focusLater = (selector) => {
		let tries = 0;
		const timer = setInterval(() => {
			const media = document.querySelector('.media-modal');
			if (
				!media ||
				getComputedStyle(media).display === 'none' ||
				++tries > 50
			) {
				clearInterval(timer);
				setTimeout(() => form.querySelector(selector)?.focus(), 200);
			}
		}, 100);
	};
	document.addEventListener('dokanProductFeaturedImageAdded', () => {
		core?.toast(T.coverAdded);
		focusLater('.dokan-remove-feat-image');
	});
	document.addEventListener('dokanProductFeaturedImageRemoved', () =>
		focusLater('.dokan-feat-image-btn')
	);
	form.addEventListener('click', (event) => {
		if (event.target.closest('.action-delete')) {
			focusLater('a.add-product-images');
		}
	});

	// ---------- Validación ----------
	const summary = document.getElementById('islabeya-prod-summary');
	const field = (id) => document.getElementById(id);
	const num = (value) => {
		const text = String(value).trim().replace(/\s/g, '');
		return /^\d+([.,]\d+)?$/.test(text)
			? parseFloat(text.replace(',', '.'))
			: NaN;
	};

	function setError(id, text, target) {
		const error = field(`${id}-error`);
		const input = target || field(id);
		if (error) {
			error.hidden = false;
			if (text) {
				error.textContent = text;
			}
		}
		if (input && input.getAttribute('role') !== 'button') {
			input.setAttribute('aria-invalid', 'true');
		}
		return input;
	}

	function clearError(id) {
		const error = field(`${id}-error`);
		if (error) {
			error.hidden = true;
		}
		$$(`#${id}, #${id}_from, #${id}_to`).forEach((input) =>
			input.removeAttribute('aria-invalid')
		);
	}

	form.addEventListener('input', (event) => {
		const id = event.target.id || '';
		clearError(
			id.startsWith('_sale_price_dates') ? '_sale_price_dates' : id
		);
	});

	// Al elegir categoría en la ventana de Dokan se quita el error.
	window.wp?.hooks?.addAction(
		'dokan_selected_multistep_category',
		'islabeya',
		() => clearError('islabeya-prod-cat')
	);

	function validate() {
		const bad = [];
		const check = (id, text, target) =>
			bad.push(setError(id, text, target));

		if (!field('post_title').value.trim()) {
			check('post_title', T.errTitle);
		}
		if (
			!$$('input[name="chosen_product_cat[]"]', form).some(
				(input) => input.value
			)
		) {
			check(
				'islabeya-prod-cat',
				T.errCategory,
				form.querySelector('.islabeya-prod-catbtn')
			);
		}
		const regular = field('_regular_price');
		const sale = field('_sale_price');
		if (regular.value.trim() && Number.isNaN(num(regular.value))) {
			check('_regular_price', T.errPrice);
		}
		if (sale.value.trim()) {
			if (Number.isNaN(num(sale.value))) {
				check('_sale_price', T.errPrice);
			} else if (
				!Number.isNaN(num(regular.value)) &&
				num(sale.value) >= num(regular.value)
			) {
				check('_sale_price', T.errSale);
			}
		}
		const from = field('_sale_price_dates_from');
		const to = field('_sale_price_dates_to');
		if (
			dates &&
			!dates.hidden &&
			(from.value || to.value) &&
			(!from.value || !to.value || to.value < from.value)
		) {
			from.setAttribute('aria-invalid', 'true');
			to.setAttribute('aria-invalid', 'true');
			check('_sale_price_dates', T.errDates, from);
		}
		const stock = field('_stock');
		const manage = field('_manage_stock');
		if (
			stock &&
			manage &&
			manage.checked &&
			!/^\d+$/.test(stock.value.trim())
		) {
			check('_stock', T.errStock);
		}
		return bad;
	}

	form.addEventListener('submit', (event) => {
		const bad = validate();
		if (!bad.length) {
			summary.hidden = true;
			core?.busy(field('publish'), true);
			return;
		}
		event.preventDefault();
		event.stopPropagation(); // Dokan escucha el envío en <body>: no debe seguir.
		summary.textContent = T.errSummary;
		summary.hidden = false;
		bad[0].focus();
	});

	form.setAttribute('data-ready', 'true'); // Las pruebas esperan a que la validación esté enganchada.
})();
