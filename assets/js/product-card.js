/**
 * Tarjeta de producto (RF-212).
 * - "Carrito" en vez de "Añadir al carrito" en los productos que ya están en el carrito. Los IDs llegan en el
 *   fragmento #islabeya-cart-ids de WooCommerce (el HTML de la página no depende del carrito, RA-16).
 * - Corazón de favoritos con las acciones AJAX de YITH Wishlist (C-4); sin JS, el formulario GET de YITH.
 *
 * @param {Object} $ jQuery (solo para los eventos de WooCommerce, C-4).
 */
(function ($) {
	'use strict';

	function syncCart() {
		const holder = document.getElementById('islabeya-cart-ids');
		let ids = [];
		try {
			ids = JSON.parse(holder ? holder.dataset.ids : '[]');
		} catch {
			ids = [];
		}
		document
			.querySelectorAll('.islabeya-pcard[data-product-id]')
			.forEach((card) => {
				const inCart = ids.includes(Number(card.dataset.productId));
				const add = card.querySelector(
					'.islabeya-pcard__cta:not(.islabeya-pcard__incart)'
				);
				const go = card.querySelector('.islabeya-pcard__incart');
				const del = card.querySelector('.islabeya-pcard__del');
				if (del) {
					del.hidden = !inCart;
				}
				if (add && go) {
					// El foco no se pierde: si estaba en "Añadir", pasa a "Carrito".
					const hadFocus = add.ownerDocument.activeElement === add;
					add.hidden = inCart;
					go.hidden = !inCart;
					if (inCart && hadFocus) {
						go.focus();
					}
				}
			});
		// Ficha: "Añadir al carrito" o "Ir al carrito" + quitar. Hasta que llega el fragmento manda el HTML del
		// servidor (el contenedor sigue `data-pending`).
		if (!holder || 'pending' in holder.dataset) {
			return;
		}
		document.querySelectorAll('form.islabeya-buy').forEach((form) => {
			if (!form.querySelector('[data-islabeya-incart="yes"]')) {
				return;
			}
			// En los variables cuenta la variación elegida (0 sin elegir).
			const idField =
				form.querySelector('input[name="variation_id"]') ||
				form.querySelector('input[name="add-to-cart"]');
			const id = idField ? Number(idField.value) : 0;
			const inCart = ids.includes(id);
			const boxes = [
				form,
				...document.querySelectorAll('[data-islabeya-buybar]'),
			];
			boxes.forEach((box) => {
				const yes = box.querySelector('[data-islabeya-incart="yes"]');
				if (!yes) {
					return;
				}
				yes.hidden = !inCart;
				yes.querySelector(
					'[data-islabeya-cart-remove]'
				).dataset.islabeyaCartRemove = id;
				box.querySelectorAll('[data-islabeya-incart="no"]').forEach(
					(no) => {
						no.hidden = inCart;
					}
				);
			});
		});
	}

	// Al elegir o quitar una variación cambia la línea que se mira.
	$(document).on('found_variation reset_data', 'form.variations_form', () =>
		setTimeout(syncCart, 0)
	);

	$(document.body).on(
		'wc_fragments_loaded wc_fragments_refreshed added_to_cart removed_from_cart',
		// Los fragmentos se sustituyen justo después del evento added_to_cart.
		() => setTimeout(syncCart, 0)
	);
	syncCart();

	// Añadir por AJAX (WooCommerce): botón ocupado y aviso de la REF.
	const texts = window.islabeyaCoreCfg || {};
	$(document.body)
		.on('adding_to_cart', (e, $button) => {
			window.islabeyaCore.busy($button && $button[0], true);
		})
		.on('added_to_cart', (e, fragments, hash, $button) => {
			window.islabeyaCore.busy($button && $button[0], false);
			window.islabeyaCore.toast(texts.added);
		});

	const cfg = window.islabeyaCard;
	if (!cfg) {
		return;
	}

	function updateCounters(delta) {
		document.querySelectorAll('.islabeya-hfav').forEach((link) => {
			const count = Math.max(
				0,
				(parseInt(link.dataset.count, 10) || 0) + delta
			);
			link.dataset.count = String(count);
			link.setAttribute(
				'aria-label',
				(count === 1 ? cfg.favOne : cfg.favMany).replace('%d', count)
			);
			let badge = link.querySelector('.islabeya-hbadge');
			if (!count && badge) {
				badge.remove();
			} else if (count) {
				if (!badge) {
					badge = document.createElement('span');
					badge.className = 'islabeya-hbadge';
					link.appendChild(badge);
				}
				badge.textContent = String(count);
			}
		});
		document
			.querySelectorAll('.islabeya-drawer__count--fav')
			.forEach((el) => {
				const count = Math.max(
					0,
					(parseInt(el.textContent, 10) || 0) + delta
				);
				el.textContent = String(count);
				el.hidden = !count;
			});
	}

	// Página de favoritos (REF, variante `favs`): al quitar un producto desaparece su tarjeta, el número se
	// actualiza y el foco pasa a la tarjeta vecina o, si era la última, al estado vacío.
	function dropFavorite(button) {
		const main = document.querySelector('[data-islabeya-favs-total]');
		const item = main && button.closest('[data-islabeya-favs] > li');
		if (!item) {
			return;
		}
		const next = item.nextElementSibling || item.previousElementSibling;
		const grid = item.parentElement;
		item.remove();
		const total = Math.max(
			0,
			(parseInt(main.dataset.islabeyaFavsTotal, 10) || 0) - 1
		);
		main.dataset.islabeyaFavsTotal = String(total);
		const count = main.querySelector('[data-islabeya-favs-count]');
		if (count) {
			count.textContent = (
				total === 1 ? count.dataset.one : count.dataset.many
			).replace('%s', total.toLocaleString('es'));
		}
		if (next) {
			next.querySelector('.islabeya-pcard__fav').focus();
		} else if (total) {
			window.location.reload(); // Era la última de su página y quedan más: se recarga la página.
		} else {
			grid.remove();
			const empty = main.querySelector('[data-islabeya-favs-empty]');
			empty.hidden = false;
			empty.querySelector('h2').focus();
		}
	}

	document.addEventListener('submit', async (event) => {
		const form = event.target.closest('.islabeya-pcard__fav-form');
		if (!form) {
			return;
		}
		event.preventDefault();
		const button = form.querySelector('.islabeya-pcard__fav');
		if (button.classList.contains('is-busy')) {
			return;
		}
		const on = button.getAttribute('aria-pressed') === 'true';
		// El primer campo oculto lleva el producto: sirve en la tarjeta y en la ficha.
		const id = form.querySelector('input[type="hidden"]').value;
		const body = new URLSearchParams(
			on
				? {
						action: 'remove_from_wishlist',
						remove_from_wishlist: id,
						nonce: button.dataset.removeNonce,
					}
				: {
						action: 'add_to_wishlist',
						add_to_wishlist: id,
						nonce: button.dataset.addNonce,
					}
		);
		window.islabeyaCore.busy(button, true);
		try {
			const res = await fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			});
			const data = res.ok ? await res.json() : null;
			// YITH responde result "true"/"exists" al añadir y un objeto con fragments al quitar.
			const ok =
				data &&
				(on
					? 'fragments' in data
					: ['true', 'exists'].includes(String(data.result)));
			if (!ok) {
				throw new Error('wishlist');
			}
			button.setAttribute('aria-pressed', on ? 'false' : 'true');
			button.setAttribute('aria-label', on ? cfg.add : cfg.remove);
			window.islabeyaCore.toast(on ? texts.favOff : texts.favOn);
			// Si ya estaba, el contador no cambia.
			if (on || data.result !== 'exists') {
				updateCounters(on ? -1 : 1);
			}
			if (on) {
				dropFavorite(button);
			}
		} catch {
			window.islabeyaCore.toast(cfg.error);
		} finally {
			window.islabeyaCore.busy(button, false);
		}
	});
})(window.jQuery);
