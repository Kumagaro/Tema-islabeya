/**
 * Núcleo del tema: diálogos modales accesibles, avisos breves e inactivación del fondo.
 *
 * - openDialog(el, opener): muestra el diálogo, atrapa el foco, cierra con Escape y
 *   devuelve una promesa con el "value" del botón pulsado ("" si se cancela).
 * - toast(message): aviso breve de 2,4 s en la región role="status" (REF: AVISO).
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

	function toast(message) {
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
		box.appendChild(document.createTextNode(message));
		region.replaceChildren(box);
		toastTimer = setTimeout(() => region.replaceChildren(), TOAST_MS);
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

	window.islabeyaCore = { openDialog, closeDialog, toast, inertOutside };
})();
