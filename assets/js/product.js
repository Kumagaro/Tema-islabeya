/**
 * Ficha de producto: galería con miniaturas y ampliación (DV-14), botones de cantidad y opciones de las
 * variaciones sincronizadas con el formulario nativo de WooCommerce (DV-13). Sin JS: enlaces a las fotos,
 * campo de cantidad y `select` nativos (Art. VII).
 *
 * @param {Object} $ jQuery, por los eventos del formulario de variaciones de WooCommerce (C-4).
 * @see RF-214.CA3 a CA5, DT-11, T039
 */
(function ($) {
	'use strict';

	const cfg = window.islabeyaProduct || {};

	// ---------- Galería ----------
	const gallery = document.querySelector('[data-islabeya-gallery]');
	const main = gallery && gallery.querySelector('.islabeya-gallery__img');
	const zoomLink = gallery && gallery.querySelector('[data-islabeya-zoom]');
	const thumbs = gallery
		? [...gallery.querySelectorAll('.islabeya-gallery__thumb')]
		: [];
	const original = main && {
		src: main.src,
		srcset: main.srcset,
		full: zoomLink.href,
	};
	let photos = thumbs.length
		? thumbs.map((t) => t.dataset.full)
		: [zoomLink && zoomLink.href].filter(Boolean);
	let current = 0;

	const show = (src, srcset, full) => {
		main.src = src;
		if (srcset) {
			main.srcset = srcset;
		} else {
			main.removeAttribute('srcset');
		}
		zoomLink.href = full;
	};

	thumbs.forEach((t, i) =>
		t.addEventListener('click', (e) => {
			e.preventDefault();
			current = i;
			thumbs.forEach((o) =>
				o.setAttribute('aria-pressed', o === t ? 'true' : 'false')
			);
			show(t.dataset.src, t.dataset.srcset, t.dataset.full);
		})
	);

	// ---------- Ampliación (diálogo de core.js) ----------
	const zoom = document.getElementById('islabeya-zoom');
	const zoomImg = zoom && zoom.querySelector('.islabeya-zoom__img');
	const count = zoom && zoom.querySelector('.islabeya-zoom__count');
	const showZoom = () => {
		zoomImg.src = photos[current];
		if (count) {
			count.textContent = (cfg.photo || '%1$d / %2$d')
				.replace('%1$d', current + 1)
				.replace('%2$d', photos.length);
		}
	};
	const step = (d) => {
		current = (current + d + photos.length) % photos.length;
		showZoom();
	};
	if (zoom && zoomLink && window.islabeyaCore) {
		// core.js deja inerte todo lo que no es hijo directo de <body> salvo el diálogo: tiene que colgar de <body>.
		document.body.append(zoom);
		zoomLink.addEventListener('click', (e) => {
			e.preventDefault();
			current = Math.max(0, photos.indexOf(zoomLink.href));
			showZoom();
			window.islabeyaCore.openDialog(zoom, zoomLink);
		});
		zoom.querySelectorAll('[data-islabeya-zoom-step]').forEach((b) =>
			b.addEventListener('click', () =>
				step(Number(b.dataset.islabeyaZoomStep))
			)
		);
		// Las flechas pasan de foto solo con el foco dentro del visor (CA4).
		zoom.addEventListener('keydown', (e) => {
			if (
				photos.length > 1 &&
				(e.key === 'ArrowLeft' || e.key === 'ArrowRight')
			) {
				e.preventDefault();
				step(e.key === 'ArrowLeft' ? -1 : 1);
			}
		});
	}

	// ---------- Cantidad ----------
	document.querySelectorAll('[data-islabeya-qty]').forEach((box) => {
		const input = box.querySelector('input.qty');
		if (!input) {
			return;
		}
		const [less, more] = box.querySelectorAll('.islabeya-qty__btn');
		const sync = () => {
			const v = Number(input.value) || 0;
			less.disabled = v <= (Number(input.min) || 1);
			more.disabled = input.max !== '' && v >= Number(input.max);
		};
		[less, more].forEach((b) =>
			b.addEventListener('click', () => {
				if (b.dataset.step === '1') {
					input.stepUp();
				} else {
					input.stepDown();
				}
				input.dispatchEvent(new Event('change', { bubbles: true }));
				sync();
			})
		);
		input.addEventListener('input', sync);
		sync();
	});

	// ---------- Variaciones (DV-13) ----------
	const form = document.querySelector('form.variations_form');
	if (!form || !$) {
		return;
	}
	const variations = (() => {
		try {
			return (
				JSON.parse(form.dataset.product_variations || 'false') || null
			);
		} catch {
			return null;
		}
	})();
	const groups = [...form.querySelectorAll('[data-islabeya-opts]')];
	const price = document.querySelector('[data-islabeya-price]');
	const priceInitial = price ? price.innerHTML : '';
	const stock = form.querySelector('[data-islabeya-stock]');
	const selectOf = (name) =>
		form.querySelector('select[name="' + name + '"]');

	// Una opción está disponible si hay alguna variación con stock que la lleve y encaje con lo ya elegido.
	const available = (name, value) => {
		if (!variations) {
			const opt = [...selectOf(name).options].find(
				(o) => o.value === value
			);
			return !!opt && !opt.disabled;
		}
		return variations.some((v) => {
			if (!v.is_in_stock || !v.variation_is_active) {
				return false;
			}
			return groups.every((g) => {
				const n = g.dataset.islabeyaOpts;
				const want = n === name ? value : selectOf(n).value;
				const has = v.attributes[n];
				return !want || !has || has === want;
			});
		});
	};

	const refresh = () =>
		groups.forEach((g) => {
			const name = g.dataset.islabeyaOpts;
			const chosen = selectOf(name).value;
			g.querySelectorAll('.islabeya-opt').forEach((b) => {
				b.setAttribute(
					'aria-pressed',
					b.dataset.value === chosen ? 'true' : 'false'
				);
				b.disabled = !available(name, b.dataset.value);
			});
		});

	groups.forEach((g) =>
		g.addEventListener('click', (e) => {
			const b = e.target.closest('.islabeya-opt');
			if (!b || b.disabled) {
				return;
			}
			const sel = selectOf(g.dataset.islabeyaOpts);
			$(sel)
				.val(
					b.getAttribute('aria-pressed') === 'true'
						? ''
						: b.dataset.value
				)
				.trigger('change');
		})
	);

	// WooCommerce desactiva los botones con una clase: se anuncia también como aria-disabled.
	form.querySelectorAll('.single_add_to_cart_button').forEach((b) => {
		const mark = () =>
			b.setAttribute(
				'aria-disabled',
				b.classList.contains('disabled') ? 'true' : 'false'
			);
		new MutationObserver(mark).observe(b, {
			attributes: true,
			attributeFilter: ['class'],
		});
		mark();
	});

	const reset = form.querySelector('.reset_variations');
	$(form)
		.on('woocommerce_update_variation_values', refresh)
		.on('found_variation', (e, v) => {
			// price_html lo genera WooCommerce en el servidor; su propio JS de variaciones lo inserta igual.
			if (price && v.price_html) {
				price.innerHTML = v.price_html;
			}
			if (stock) {
				stock.textContent = v.is_in_stock ? cfg.inStock : cfg.outStock;
			}
			if (main && v.image && v.image.src) {
				show(
					v.image.src,
					v.image.srcset,
					v.image.full_src || v.image.src
				);
				thumbs.forEach((t) => t.setAttribute('aria-pressed', 'false'));
				photos = [
					v.image.full_src || v.image.src,
					...photos.filter(
						(p) => p !== (v.image.full_src || v.image.src)
					),
				];
			}
			if (reset) {
				reset.hidden = false;
			}
			refresh();
		})
		.on('reset_data', () => {
			if (price) {
				price.innerHTML = priceInitial;
			}
			if (main && original) {
				show(original.src, original.srcset, original.full);
				photos = thumbs.length
					? thumbs.map((t) => t.dataset.full)
					: [original.full];
				thumbs.forEach((t, i) =>
					t.setAttribute('aria-pressed', i === 0 ? 'true' : 'false')
				);
			}
			if (reset) {
				reset.hidden = true;
			}
			refresh();
		});
	refresh();
})(window.jQuery);
