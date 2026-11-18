/**
 * Cabecera: desplegables (categorías, tiendas y cuenta), buscador móvil, cajón móvil
 * y confirmación antes de cerrar sesión. Sin JS todo son enlaces normales (Art. VII).
 *
 * @see RF-201, RF-202, RF-222
 */
(function () {
	'use strict';

	const header = document.getElementById('islabeya-header');
	if (!header) {
		return;
	}
	const root = document.documentElement;
	const row = header.querySelector('.islabeya-header__row');

	// Altura de la cabecera para colocar el aviso para visitantes (RF-203).
	const setHeight = () =>
		root.style.setProperty(
			'--islabeya-header-h',
			header.offsetHeight + 'px'
		);
	setHeight();
	if ('ResizeObserver' in window) {
		new ResizeObserver(setHeight).observe(header);
	}

	// ---------- Desplegables (patrón de divulgación) ----------
	const toggles = Array.from(
		document.querySelectorAll(
			'[data-islabeya-menu], .islabeya-account__toggle'
		)
	);
	let openToggle = null;

	const panelOf = (toggle) =>
		document.getElementById(toggle.getAttribute('aria-controls'));

	function closeMenu(returnFocus) {
		if (!openToggle) {
			return;
		}
		panelOf(openToggle).hidden = true;
		openToggle.setAttribute('aria-expanded', 'false');
		if (returnFocus) {
			openToggle.focus();
		}
		openToggle = null;
	}

	toggles.forEach((toggle) => {
		toggle.setAttribute('role', 'button');
		toggle.addEventListener('click', (event) => {
			event.preventDefault();
			const wasOpen = openToggle === toggle;
			closeMenu(false);
			if (!wasOpen) {
				panelOf(toggle).hidden = false;
				toggle.setAttribute('aria-expanded', 'true');
				openToggle = toggle;
			}
		});
	});

	document.addEventListener('click', (event) => {
		if (
			openToggle &&
			!openToggle.contains(event.target) &&
			!panelOf(openToggle).contains(event.target)
		) {
			closeMenu(false);
		}
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && openToggle) {
			closeMenu(true);
		}
	});

	header.addEventListener('focusout', (event) => {
		if (
			openToggle &&
			event.relatedTarget &&
			!header.contains(event.relatedTarget)
		) {
			closeMenu(false);
		}
	});

	// ---------- Buscador móvil ----------
	const search = document.getElementById('islabeya-search');
	const searchToggle = header.querySelector(
		'.islabeya-header__search-toggle'
	);

	function setSearch(open) {
		search.setAttribute('data-open', String(open));
		row.setAttribute('data-search-open', String(open));
		searchToggle.setAttribute('aria-expanded', String(open));
		searchToggle.setAttribute(
			'aria-label',
			open
				? searchToggle.dataset.labelClose
				: searchToggle.dataset.labelOpen
		);
		document.dispatchEvent(
			new CustomEvent('islabeya:search', { detail: { open } })
		);
		if (open) {
			search.querySelector('input[type="search"]').focus();
		}
	}

	if (search && searchToggle) {
		searchToggle.dataset.labelOpen =
			searchToggle.getAttribute('aria-label');
		searchToggle.addEventListener('click', () =>
			setSearch(search.getAttribute('data-open') !== 'true')
		);
		search.addEventListener('keydown', (event) => {
			if (
				event.key === 'Escape' &&
				search.getAttribute('data-open') === 'true'
			) {
				setSearch(false);
				searchToggle.focus();
			}
		});
	}

	// ---------- Cajón móvil ----------
	const drawer = document.getElementById('islabeya-drawer');
	const drawerToggle = header.querySelector('.islabeya-header__menu-toggle');

	if (drawer && drawerToggle && window.islabeyaCore) {
		drawerToggle.addEventListener('click', (event) => {
			event.preventDefault();
			drawerToggle.setAttribute('aria-expanded', 'true');
			root.classList.add('islabeya-scroll-lock');
			document.dispatchEvent(
				new CustomEvent('islabeya:drawer', { detail: { open: true } })
			);
			window.islabeyaCore.openDialog(drawer, drawerToggle).then(() => {
				drawerToggle.setAttribute('aria-expanded', 'false');
				root.classList.remove('islabeya-scroll-lock');
				document.dispatchEvent(
					new CustomEvent('islabeya:drawer', {
						detail: { open: false },
					})
				);
			});
		});

		drawer
			.querySelectorAll('.islabeya-drawer__toggle')
			.forEach((toggle) => {
				toggle.addEventListener('click', () => {
					const open =
						toggle.getAttribute('aria-expanded') !== 'true';
					toggle.setAttribute('aria-expanded', String(open));
					document
						.getElementById(toggle.getAttribute('aria-controls'))
						.setAttribute('data-open', String(open));
				});
			});

		// Al elegir una opción se cierra el cajón (RF-202.CA1); el enlace sigue su curso.
		drawer.addEventListener('click', (event) => {
			const link = event.target.closest(
				'a[href]:not([data-islabeya-dialog-close]):not(.islabeya-logout)'
			);
			if (link && drawer.getAttribute('data-open') === 'true') {
				window.islabeyaCore.closeDialog('');
			}
		});
	}

	// ---------- Cerrar sesión con confirmación (RF-222) ----------
	const logoutDialog = document.getElementById('islabeya-logout-dialog');
	document.addEventListener('click', (event) => {
		const link = event.target.closest('a.islabeya-logout');
		if (!link || !logoutDialog || !window.islabeyaCore) {
			return;
		}
		event.preventDefault();
		closeMenu(false);
		window.islabeyaCore.openDialog(logoutDialog, link).then((value) => {
			if (value === 'confirm') {
				window.location.href = link.href;
			}
		});
	});
})();
