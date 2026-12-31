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
	// Las miniaturas de vídeo no tienen foto grande: la ampliación solo recorre las fotos.
	const basePhotos = () => {
		const full = thumbs.map((t) => t.dataset.full).filter(Boolean);
		return full.length ? full : [original && original.full].filter(Boolean);
	};
	let photos = basePhotos();
	let current = 0;

	// ---------- Vídeos (archivos con preload="none"; YouTube/Vimeo con fachada: nada de terceros hasta pulsar) ----------
	const panels = gallery
		? [...gallery.querySelectorAll('[data-islabeya-video]')]
		: [];
	const stage = gallery && gallery.querySelector('.islabeya-gallery__main');
	const stop = (panel) => {
		const v = panel.querySelector('video');
		if (v) {
			v.pause();
		}
		const f = panel.querySelector('iframe');
		if (f && panel._facade) {
			f.replaceWith(panel._facade); // Quitar el iframe corta el sonido y deja de hablar con el tercero.
		}
	};
	const leaveVideo = () => {
		if (!stage || !stage.classList.contains('is-video')) {
			return;
		}
		stage.classList.remove('is-video');
		panels.forEach((p) => {
			stop(p);
			p.hidden = true;
		});
	};
	const showVideo = (i) => {
		leaveVideo();
		stage.classList.add('is-video');
		panels.forEach((p) => {
			p.hidden = Number(p.dataset.islabeyaVideo) !== i;
		});
	};
	panels.forEach((p) => {
		const face = p.querySelector('.islabeya-vfacade');
		if (!face) {
			return;
		}
		face.addEventListener('click', () => {
			const f = document.createElement('iframe');
			f.src = face.dataset.embed;
			f.title = face.dataset.title;
			f.allow =
				'autoplay; fullscreen; picture-in-picture; encrypted-media';
			f.allowFullscreen = true;
			f.referrerPolicy = 'strict-origin-when-cross-origin';
			p._facade = face;
			face.replaceWith(f);
			f.focus();
		});
	});

	const show = (src, srcset, full) => {
		leaveVideo();
		main.src = src;
		if (srcset) {
			main.srcset = srcset;
		} else {
			main.removeAttribute('srcset');
		}
		zoomLink.href = full;
	};

	const pick = (t, i) => {
		thumbs.forEach((o) =>
			o.setAttribute('aria-pressed', o === t ? 'true' : 'false')
		);
		if (t.dataset.video !== undefined) {
			showVideo(Number(t.dataset.video));
			return;
		}
		current = i;
		if (main) {
			show(t.dataset.src, t.dataset.srcset, t.dataset.full);
		}
	};
	thumbs.forEach((t, i) => {
		t.addEventListener('click', (e) => {
			e.preventDefault();
			pick(t, i);
		});
		// Flechas, Inicio y Fin mueven el foco entre miniaturas; Intro o Espacio eligen (CA4).
		t.addEventListener('keydown', (e) => {
			const to = {
				ArrowRight: i + 1,
				ArrowDown: i + 1,
				ArrowLeft: i - 1,
				ArrowUp: i - 1,
				Home: 0,
				End: thumbs.length - 1,
			}[e.key];
			if (to !== undefined) {
				e.preventDefault();
				thumbs[(to + thumbs.length) % thumbs.length].focus();
			} else if (e.key === ' ') {
				e.preventDefault();
				t.click();
			}
		});
	});
	if (!main && thumbs.length) {
		pick(thumbs[0], 0); // Producto sin fotos: se abre el primer vídeo.
	}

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

	// Altura real de la barra de migas (también pegajosa): la tarjeta del vendedor se pega justo debajo de ella.
	const pbar = document.querySelector('.islabeya-pbar');
	if (pbar) {
		const setBar = () =>
			document.documentElement.style.setProperty(
				'--islabeya-pbar-h',
				pbar.offsetHeight + 'px'
			);
		setBar();
		window.addEventListener('resize', setBar);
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

	// ---------- Barra de compra fija ----------
	const bar = document.querySelector('[data-islabeya-buybar]');
	const anchor = document.querySelector(
		'.islabeya-pbuy .islabeya-buy__now, .islabeya-pbuy .islabeya-pbuy__wa'
	);
	if (bar && anchor) {
		if (window.matchMedia('(max-width: 699px)').matches) {
			window.islabeyaCore.fixBar();
		}
		// Sale solo al bajar, cuando el botón de la ficha ya quedó arriba.
		// El margen alarga la vista hacia abajo: «fuera» es solo «arriba», también si se salta de un golpe.
		new IntersectionObserver(
			([e]) => {
				bar.hidden = e.isIntersecting;
			},
			{ rootMargin: '0px 0px 100000px 0px' }
			// El contenedor, no el botón: «Comprar ahora» se oculta si el producto ya está en el carrito.
		).observe(anchor.closest('.islabeya-buy__actions') || anchor);
		const buy = bar.querySelector('[data-islabeya-buybar-buy]');
		if (buy) {
			buy.addEventListener('click', () => {
				// Sin opciones elegidas, se enseña la que falta; el aviso y la validación son los del botón real.
				if (anchor.classList.contains('disabled')) {
					const pending = [
						...document.querySelectorAll('[data-islabeya-opts]'),
					].find(
						(g) =>
							!document.querySelector(
								'select[name="' + g.dataset.islabeyaOpts + '"]'
							).value
					);
					(pending || anchor.closest('form')).scrollIntoView({
						block: 'center',
					});
				}
				anchor.click();
			});
		}
	}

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
	const prices = [...document.querySelectorAll('[data-islabeya-price]')];
	const priceInitial = prices.length ? prices[0].innerHTML : '';
	const setPrice = (html) =>
		prices.forEach((p) => {
			p.innerHTML = html;
		});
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

	// Los colores van bajo la foto; el `select` de Woo sigue en el formulario y es la fuente.
	const colors = form.querySelector('.islabeya-opts--color');
	if (colors && gallery) {
		colors.closest('.islabeya-variation').hidden = true;
		gallery.append(colors);
	}
	const barImg = document.querySelector('.islabeya-buybar__img');
	const barOriginal = barImg && barImg.src;
	const setBarImg = (src) => {
		if (barImg && src) {
			barImg.removeAttribute('srcset');
			barImg.src = src;
		}
	};
	const showColor = () => {
		const b =
			colors &&
			colors.querySelector(
				'[data-value="' +
					CSS.escape(selectOf(colors.dataset.islabeyaOpts).value) +
					'"]'
			);
		setBarImg(
			b && b.dataset.src ? b.querySelector('img').src : barOriginal
		);
		if (!b || !b.dataset.src || !main) {
			return false;
		}
		show(b.dataset.src, b.dataset.srcset, b.dataset.full);
		thumbs.forEach((t) => t.setAttribute('aria-pressed', 'false'));
		return true;
	};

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
			if (g === colors) {
				showColor();
			}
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
			if (v.price_html) {
				setPrice(v.price_html);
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
			setBarImg(v.image && v.image.gallery_thumbnail_src);
			if (reset) {
				reset.hidden = false;
			}
			refresh();
		})
		.on('reset_data', () => {
			setPrice(priceInitial);
			if (!showColor() && main && original) {
				show(original.src, original.srcset, original.full);
				photos = basePhotos();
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
