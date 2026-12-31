/**
 * Núcleo del tema: diálogos modales accesibles, avisos breves e inactivación del fondo.
 *
 * - openDialog(el, opener): muestra el diálogo, atrapa el foco, cierra con Escape y
 *   devuelve una promesa con el "value" del botón pulsado ("" si se cancela).
 * - toast(message, kind): aviso breve de 2,4 s en la región role="status" (REF: AVISO). message: texto o nodos.
 *   kind 'aviso' (WooCommerce): en varias líneas, 8 s y con cerrar; 'error': igual, pero se queda hasta cerrarlo.
 * - inertOutside(keep): deja inactivo todo lo que no está en "keep" y devuelve la función
 *   que lo restaura. Usa `inert` o, si el navegador no lo tiene (Safari iOS < 15.5),
 *   aria-hidden y tabindex="-1" (RNF-203). Admite capas apiladas (carrito + diálogo).
 *
 * @see RF-222, DT-03, DT-19, RNF-203
 */
(function () {
	'use strict';

	const FOCUSABLE =
		'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, [contenteditable="true"], [tabindex]:not([tabindex="-1"])';
	const HAS_INERT = 'inert' in HTMLElement.prototype;
	const TOAST_MS = 2400;
	const stack = [];
	let toastTimer = 0;

	const isVisible = (el) =>
		el.getClientRects().length > 0 &&
		getComputedStyle(el).visibility !== 'hidden';
	const focusables = (root) =>
		Array.from(root.querySelectorAll(FOCUSABLE)).filter(isVisible);

	function inertOutside(keep) {
		const undo = [];
		Array.from(document.body.children).forEach((child) => {
			if (
				keep.indexOf(child) !== -1 ||
				/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(child.tagName)
			) {
				return;
			}
			if (HAS_INERT) {
				undo.push([child, 'inert', child.inert]);
				child.inert = true;
				return;
			}
			undo.push([
				child,
				'aria-hidden',
				child.getAttribute('aria-hidden'),
			]);
			child.setAttribute('aria-hidden', 'true');
			child.querySelectorAll(FOCUSABLE).forEach((el) => {
				undo.push([el, 'tabindex', el.getAttribute('tabindex')]);
				// Se guarda el tabindex original para que release() pueda devolverlo a una capa interior.
				if (!el.hasAttribute('data-islabeya-tabindex')) {
					undo.push([el, 'data-islabeya-tabindex', null]);
					el.setAttribute(
						'data-islabeya-tabindex',
						el.getAttribute('tabindex') ?? ''
					);
				}
				el.setAttribute('tabindex', '-1');
			});
		});
		return () => applyUndo(undo);
	}

	function applyUndo(undo) {
		undo.reverse().forEach(([el, name, previous]) => {
			if (name === 'inert') {
				el.inert = previous;
			} else if (previous === null) {
				el.removeAttribute(name);
			} else {
				el.setAttribute(name, previous);
			}
		});
	}

	// Un diálogo que se abre sobre otra capa (p. ej. "Cerrar sesión" sobre el cajón) quedó inactivo
	// con el resto de la página: se libera mientras está abierto y se le devuelve el estado al cerrarlo.
	function release(el) {
		const undo = [];
		if (HAS_INERT) {
			undo.push([el, 'inert', el.inert]);
			el.inert = false;
			return () => applyUndo(undo);
		}
		undo.push([el, 'aria-hidden', el.getAttribute('aria-hidden')]);
		el.removeAttribute('aria-hidden');
		el.querySelectorAll('[data-islabeya-tabindex]').forEach((node) => {
			const original = node.getAttribute('data-islabeya-tabindex');
			undo.push([node, 'tabindex', node.getAttribute('tabindex')]);
			if (original === '') {
				node.removeAttribute('tabindex');
			} else {
				node.setAttribute('tabindex', original);
			}
		});
		return () => applyUndo(undo);
	}

	// Los elementos con data-islabeya-keep (cajón móvil) no usan hidden: su CSS anima data-open.
	function openDialog(el, opener) {
		return new Promise((resolve) => {
			const box =
				el.querySelector(
					'[aria-modal="true"], [data-islabeya-dialog-box]'
				) || el;
			el.hidden = false;
			el.setAttribute('data-open', 'true');
			stack.push({
				el,
				resolve,
				released: release(el),
				opener: opener || el.ownerDocument.activeElement,
				restore: inertOutside([
					el,
					document.getElementById('islabeya-toast-region'),
				]),
			});
			document.body.classList.add('islabeya-has-dialog');
			(focusables(box)[0] || box).focus();
		});
	}

	function closeDialog(value) {
		const layer = stack.pop();
		if (!layer) {
			return;
		}
		layer.el.setAttribute('data-open', 'false');
		if (!layer.el.hasAttribute('data-islabeya-keep')) {
			layer.el.hidden = true;
		}
		layer.restore();
		layer.released();
		if (!stack.length) {
			document.body.classList.remove('islabeya-has-dialog');
		}
		if (layer.opener && document.contains(layer.opener)) {
			layer.opener.focus();
		}
		layer.resolve(value || '');
	}

	function toast(message, kind) {
		const region = document.getElementById('islabeya-toast-region');
		if (!region) {
			return;
		}
		const icon = document.getElementById('islabeya-toast-icon');
		clearTimeout(toastTimer);
		const box = document.createElement('div');
		box.className = 'islabeya-toast';
		if (icon) {
			box.appendChild(icon.content.cloneNode(true));
		}
		const text = document.createElement('span');
		text.className = 'islabeya-toast__text';
		text.append(...[message].flat());
		box.appendChild(text);
		region.replaceChildren(box);
		if (!kind) {
			toastTimer = setTimeout(() => region.replaceChildren(), TOAST_MS);
			return;
		}
		box.classList.add('islabeya-toast--largo');
		if (kind === 'error') {
			box.classList.add('islabeya-toast--error');
		} else {
			toastTimer = setTimeout(() => region.replaceChildren(), 8000);
		}
		const close = document.createElement('button');
		close.type = 'button';
		close.className = 'islabeya-toast__close';
		close.setAttribute('aria-label', 'Cerrar aviso');
		close.textContent = '\u00d7';
		close.addEventListener('click', () => region.replaceChildren());
		box.replaceChildren(text, close);
	}

	// Estado "procesando" de un botón o enlace: spinner (dialogs.css) y sin segundo clic. No usa
	// `disabled`: en el botón que envía un formulario haría perder su name/value.
	function busy(el, on) {
		if (!el) {
			return;
		}
		el.classList.toggle('is-busy', on);
		if (on) {
			el.setAttribute('aria-busy', 'true');
			el.setAttribute('aria-disabled', 'true');
		} else {
			el.removeAttribute('aria-busy');
			el.removeAttribute('aria-disabled');
		}
	}

	// Un clic (o Intro) sobre algo ocupado no llega a ningún manejador. También el añadir por AJAX de
	// WooCommerce, que pone la clase `loading`.
	document.addEventListener(
		'click',
		(event) => {
			if (event.target.closest('.is-busy, .ajax_add_to_cart.loading')) {
				event.preventDefault();
				event.stopImmediatePropagation();
			}
		},
		true
	);

	// Formularios que recargan la página: el botón queda ocupado y no hay segundo envío.
	document.addEventListener('submit', (event) => {
		const form = event.target;
		if (
			(form.target && form.target !== '_self') ||
			form.matches('form.checkout')
		) {
			return;
		}
		if (form.hasAttribute('data-islabeya-submitting')) {
			event.preventDefault();
			return;
		}
		const submitter = event.submitter;
		// Se marca al terminar este turno: los manejadores que interceptan el envío (favoritos, buscador...)
		// corren antes, y si lo cancelan no se marca nada, así que no ven el botón ya ocupado.
		setTimeout(() => {
			if (!event.defaultPrevented) {
				form.setAttribute('data-islabeya-submitting', '');
				busy(submitter, true);
			}
		}, 0);
	});

	// Botones-enlace que cambian de página. En window: corre después de quien cancele el clic. Fuera quedan otra
	// pestaña, descargas, anclas y lo que no es http.
	window.addEventListener('click', (event) => {
		const link = event.target.closest(
			'a.islabeya-btn, a.button, a.islabeya-bn__cta, a.islabeya-logout, a.islabeya-cart__del'
		);
		const href = link?.getAttribute('href');
		if (
			!href ||
			event.defaultPrevented ||
			event.button ||
			event.ctrlKey ||
			event.metaKey ||
			event.shiftKey ||
			event.altKey ||
			link.target === '_blank' ||
			link.hasAttribute('download') ||
			href.startsWith('#') ||
			href.includes('download_file=') ||
			!/^https?:$/.test(link.protocol)
		) {
			return;
		}
		busy(link, true);
		// Si la navegación no llega a ocurrir (parada o fallida), el botón vuelve.
		setTimeout(busy, 20000, link, false);
	});

	// Al volver atrás (bfcache) la página reaparece tal como quedó: se restauran los botones.
	window.addEventListener('pageshow', (event) => {
		if (!event.persisted) {
			return;
		}
		document
			.querySelectorAll('[data-islabeya-submitting]')
			.forEach((form) =>
				form.removeAttribute('data-islabeya-submitting')
			);
		document.querySelectorAll('.is-busy').forEach((el) => busy(el, false));
	});

	// Ninguna caja de WooCommerce a la vista: sus avisos (de PHP o inyectados por WooCommerce o MONEI) salen como
	// aviso del tema. Los errores del checkout por pasos los recoge antes checkout-pasos.js, junto a cada campo.
	const NOTICES = '.woocommerce-error, .islabeya-aviso';
	function noticesToToast() {
		const parts = [];
		document.querySelectorAll('.islabeya-aviso').forEach((box) => {
			parts.push(...(parts.length ? ['\n'] : []), ...box.childNodes);
			box.remove();
		});
		if (parts.length) {
			toast(parts, 'aviso');
		}
		// Van después: un error no lo puede tapar otro aviso.
		const errors = new Set();
		document.querySelectorAll('.woocommerce-error').forEach((box) => {
			const copy = box.cloneNode(true);
			copy.querySelectorAll('.button, .wc-forward').forEach((el) =>
				el.remove()
			);
			const items = copy.querySelectorAll('li');
			(items.length ? [...items] : [copy]).forEach((item) =>
				errors.add(item.textContent.trim())
			);
			box.remove();
		});
		errors.delete('');
		if (errors.size) {
			toast([...errors].join('\n'), 'error');
		}
	}
	if (document.getElementById('islabeya-toast-region')) {
		if (document.querySelector('[data-islabeya-added]')) {
			toast(window.islabeyaCoreCfg?.added || '');
		}
		noticesToToast();
		new MutationObserver((records) => {
			if (
				records.some((r) =>
					[...r.addedNodes].some(
						(n) =>
							n.nodeType === 1 &&
							(n.matches(NOTICES) || n.querySelector(NOTICES))
					)
				)
			) {
				noticesToToast();
			}
		}).observe(document.body, { childList: true, subtree: true });
	}

	document.addEventListener('click', (event) => {
		const top = stack[stack.length - 1];
		const closer =
			top && event.target.closest('[data-islabeya-dialog-close]');
		if (closer && top.el.contains(closer)) {
			event.preventDefault();
			closeDialog(closer.getAttribute('data-islabeya-dialog-close'));
		}
	});

	document.addEventListener('keydown', (event) => {
		const top = stack[stack.length - 1];
		if (!top) {
			return;
		}
		if (event.key === 'Escape') {
			event.preventDefault();
			closeDialog('');
			return;
		}
		if (event.key !== 'Tab') {
			return;
		}
		const items = focusables(top.el);
		const active = top.el.ownerDocument.activeElement;
		if (!items.length) {
			event.preventDefault();
			return;
		}
		const first = items[0];
		const last = items[items.length - 1];
		if (event.shiftKey && (active === first || !top.el.contains(active))) {
			event.preventDefault();
			last.focus();
		} else if (
			!event.shiftKey &&
			(active === last || !top.el.contains(active))
		) {
			event.preventDefault();
			first.focus();
		}
	});

	// Barra de acción fija abajo (ficha y checkout): deja sitio al final de la página y sube la altura del aviso de
	// cookies, también fijo abajo, para que no se tapen.
	function fixBar() {
		document.body.classList.add('islabeya-has-fixbar');
		const watch = () => {
			const cn = document.getElementById('cookie-notice');
			if (cn && window.ResizeObserver) {
				new ResizeObserver(() => {
					document.documentElement.style.setProperty(
						'--islabeya-cn-h',
						cn.offsetHeight + 'px'
					);
				}).observe(cn);
			}
		};
		if (document.readyState === 'complete') {
			watch();
		} else {
			window.addEventListener('load', watch, { once: true });
		}
	}

	window.islabeyaCore = {
		fixBar,
		openDialog,
		closeDialog,
		toast,
		inertOutside,
		busy,
	};
})();
