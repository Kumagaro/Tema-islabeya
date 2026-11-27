/**
 * Carrito lateral (RF-215): lo abren los enlaces al carrito marcados con data-islabeya-cart-open (cabecera,
 * menú móvil, tarjeta y ficha); − / + y "Eliminar" (con el diálogo de RF-222) usan el contrato
 * islabeya_cart_update, y la papelera de la tarjeta y de la ficha quita la línea directamente, como la REF.
 * Sin JS, esos enlaces llevan a la página del carrito (T043).
 *
 * @param {Object} $ jQuery, por los fragmentos y eventos de WooCommerce (C-4).
 * @see RF-215, RF-222, DT-08, ACLARAR-123, T042
 */
(function ($) {
	'use strict';

	const cfg = window.islabeyaCart;
	const core = window.islabeyaCore;
	const drawer = document.getElementById('islabeya-cart');
	if (!cfg || !core || !drawer) {
		return;
	}
	const confirmDialog = document.getElementById(
		'islabeya-cart-remove-dialog'
	);

	// ---------- Abrir ----------
	document.addEventListener('click', (e) => {
		const link = e.target.closest(
			'[data-islabeya-cart-open], a.islabeya-hcart'
		);
		if (!link || e.ctrlKey || e.metaKey || e.shiftKey) {
			return;
		}
		e.preventDefault();
		// Desde el menú móvil: primero se cierra el menú.
		const menu = document.getElementById('islabeya-drawer');
		if (menu && menu.getAttribute('data-open') === 'true') {
			core.closeDialog('');
		}
		core.openDialog(drawer, link);
	});

	// ---------- Contrato islabeya_cart_update ----------
	const applyFragments = (fragments) => {
		Object.keys(fragments || {}).forEach((sel) =>
			$(sel).replaceWith(fragments[sel])
		);
		$(document.body).trigger('wc_fragments_refreshed');
	};

	const nonce = () => {
		const body = drawer.querySelector('.islabeya-cart__body');
		return body ? body.dataset.nonce : '';
	};

	// "trigger" es el botón pulsado (spinner); "line" es la línea del cajón, si la hay.
	const update = async (key, quantity, trigger, line) => {
		core.busy(trigger, true);
		if (line) {
			line.setAttribute('aria-busy', 'true');
		}
		try {
			const res = await fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: new URLSearchParams({
					action: 'islabeya_cart_update',
					nonce: nonce(),
					cart_item_key: key,
					quantity: String(quantity),
				}),
			});
			const data = await res.json().catch(() => null);
			if (!data || !data.success) {
				throw new Error(
					(data && data.data && data.data.message) || cfg.error
				);
			}
			applyFragments(data.data.fragments);
			return true;
		} catch (err) {
			core.toast(err.message || cfg.error);
			return false;
		} finally {
			core.busy(trigger, false);
			if (line) {
				line.removeAttribute('aria-busy');
			}
		}
	};

	// Clave de la línea de un producto (fragmento #islabeya-cart-ids).
	const keyOf = (productId) => {
		const holder = document.getElementById('islabeya-cart-ids');
		try {
			return JSON.parse(holder ? holder.dataset.keys : '{}')[productId];
		} catch {
			return undefined;
		}
	};

	// ---------- Cajón: − / + y "Eliminar" ----------
	drawer.addEventListener('click', (e) => {
		const item = e.target.closest('.islabeya-cart__item');
		if (!item) {
			return;
		}
		if (item.hasAttribute('aria-busy')) {
			return; // Ya hay una petición de esta línea en curso.
		}
		const step = e.target.closest('.islabeya-cart__step');
		if (step && !step.disabled) {
			update(
				item.dataset.key,
				Number(item.dataset.qty) + Number(step.dataset.step),
				step,
				item
			);
			return;
		}
		const del = e.target.closest('.islabeya-cart__del');
		if (del && confirmDialog) {
			const name = confirmDialog.querySelector(
				'[data-islabeya-cart-remove-name]'
			);
			if (name) {
				name.textContent = item.dataset.name;
			}
			core.openDialog(confirmDialog, del).then(async (value) => {
				if (value !== 'confirm') {
					return;
				}
				if (await update(item.dataset.key, 0, del, item)) {
					core.toast(cfg.deleted);
					// El foco vuelve al cajón (la línea ya no existe).
					drawer.querySelector('[data-islabeya-dialog-box]').focus();
				}
			});
		}
	});

	// ---------- Papelera de la tarjeta y de la ficha ----------
	document.addEventListener('click', async (e) => {
		const btn = e.target.closest('[data-islabeya-cart-remove]');
		if (!btn) {
			return;
		}
		const key = keyOf(btn.dataset.islabeyaCartRemove);
		const scope = btn.closest('.islabeya-pcard, form.islabeya-buy');
		if (key && (await update(key, 0, btn))) {
			core.toast(cfg.removed);
			// El botón se oculta: el foco pasa a "Añadir al carrito".
			setTimeout(() => {
				const add =
					scope &&
					scope.querySelector(
						'[data-islabeya-incart="no"], .islabeya-pcard__cta:not(.islabeya-pcard__incart)'
					);
				if (add) {
					add.focus();
				}
			}, 50);
		}
	});
})(window.jQuery);
