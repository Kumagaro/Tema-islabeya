/**
 * Panel del vendedor (WP-H1): menú de usuario, cajón del menú en móvil y confirmación antes de cerrar sesión.
 * Sin JS los enlaces siguen funcionando (el cajón se abre con :target). Usa los diálogos de core.js: foco
 * atrapado, resto de la página inactivo, Escape y retorno del foco.
 *
 * @see docs/pasos-wph1-panel.md
 */
(function () {
	'use strict';

	const root = document.documentElement;
	const core = window.islabeyaCore;

	// ---------- Menú de usuario (patrón de divulgación) ----------
	const toggle = document.querySelector('.islabeya-dsh-user__toggle');
	const menu =
		toggle && document.getElementById(toggle.getAttribute('aria-controls'));

	function closeMenu(returnFocus) {
		if (!menu || menu.hidden) {
			return;
		}
		menu.hidden = true;
		toggle.setAttribute('aria-expanded', 'false');
		if (returnFocus) {
			toggle.focus();
		}
	}

	if (toggle && menu) {
		toggle.addEventListener('click', () => {
			const open = menu.hidden;
			menu.hidden = !open;
			toggle.setAttribute('aria-expanded', String(open));
		});
		document.addEventListener('click', (event) => {
			if (
				!menu.hidden &&
				!toggle.contains(event.target) &&
				!menu.contains(event.target)
			) {
				closeMenu(false);
			}
		});
		document.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && !menu.hidden) {
				closeMenu(true);
			}
		});
		menu.addEventListener('focusout', (event) => {
			if (
				event.relatedTarget &&
				!menu.contains(event.relatedTarget) &&
				event.relatedTarget !== toggle
			) {
				closeMenu(false);
			}
		});
	}

	if (!core) {
		return;
	}

	// ---------- Cajón del menú (móvil) ----------
	const drawer = document.getElementById('islabeya-dsh-drawer');
	const opener = document.querySelector('.islabeya-dsh-top__menu');

	if (drawer && opener) {
		opener.addEventListener('click', (event) => {
			event.preventDefault();
			opener.setAttribute('aria-expanded', 'true');
			root.classList.add('islabeya-scroll-lock');
			core.openDialog(drawer, opener).then(() => {
				opener.setAttribute('aria-expanded', 'false');
				root.classList.remove('islabeya-scroll-lock');
			});
		});

		// Al elegir una opción se cierra el cajón; el enlace sigue su curso.
		drawer.addEventListener('click', (event) => {
			const link = event.target.closest(
				'a[href]:not([data-islabeya-dialog-close]):not(.islabeya-logout)'
			);
			if (link && drawer.getAttribute('data-open') === 'true') {
				core.closeDialog('');
			}
		});

		// Si la ventana se ensancha con el cajón abierto, la barra lateral lo sustituye.
		const wide = window.matchMedia('(min-width: 1024px)');
		const onWide = () => {
			if (wide.matches && drawer.getAttribute('data-open') === 'true') {
				core.closeDialog('');
			}
		};
		if (wide.addEventListener) {
			wide.addEventListener('change', onWide);
		}
	}

	// ---------- Cerrar sesión con confirmación (como en el resto del sitio) ----------
	const logoutDialog = document.getElementById('islabeya-logout-dialog');
	document.addEventListener('click', (event) => {
		const link = event.target.closest('a.islabeya-logout');
		if (!link || !logoutDialog) {
			return;
		}
		event.preventDefault();
		const returnTo = menu && menu.contains(link) ? toggle : link;
		closeMenu(false);
		core.openDialog(logoutDialog, returnTo).then((value) => {
			if (value === 'confirm') {
				window.location.href = link.href;
			}
		});
	});
})();
