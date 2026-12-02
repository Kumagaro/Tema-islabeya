/**
 * Pantallas de acceso (T051): mejoras sobre formularios que ya funcionan sin JS.
 * - Ojo de mostrar u ocultar la contraseña (botón con aria-pressed y nombre).
 * - «Ingresar» desactivado hasta rellenar correo y contraseña (REF: loginDisabled).
 * - La lista de requisitos de la contraseña aparece al escribir (REF: pwTyping).
 * - El foco va a la alerta de errores del servidor.
 */
(function () {
	'use strict';

	function eye(button) {
		const input = document.getElementById(
			button.getAttribute('aria-controls')
		);
		if (!input) {
			return;
		}
		button.hidden = false;
		button.addEventListener('click', function () {
			const show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			button.setAttribute('aria-pressed', show ? 'true' : 'false');
			button.setAttribute(
				'aria-label',
				button.getAttribute(
					show ? 'data-hide-label' : 'data-show-label'
				)
			);
		});
	}

	function login(form) {
		const submit = form.querySelector('[data-auth-submit]');
		const email = form.elements.username;
		const pass = form.elements.password;
		if (!submit || !email || !pass) {
			return;
		}
		function sync() {
			const empty = email.value.trim() === '' || pass.value === '';
			submit.disabled = empty;
			submit.setAttribute('aria-disabled', empty ? 'true' : 'false');
		}
		['input', 'change'].forEach(function (name) {
			form.addEventListener(name, sync);
		});
		window.addEventListener('pageshow', sync);
		sync();
	}

	function rules(input) {
		const form = input.closest('form');
		const list = form && form.querySelector('.islabeya-auth__rules');
		if (!list) {
			return;
		}
		function sync() {
			list.hidden = input.value === '';
		}
		input.addEventListener('input', sync);
		sync();
	}

	// Vista previa del logo al elegirlo (el servidor lo valida y recorta al guardar).
	function logo(input) {
		const box = document.querySelector('[data-logo-preview]');
		const img = box && box.querySelector('img');
		if (!img) {
			return;
		}
		input.addEventListener('change', function () {
			const file = input.files && input.files[0];
			const name = document.querySelector('[data-upl-name]');
			if (name && file) {
				name.textContent = file.name;
			}
			if (img.src.indexOf('blob:') === 0) {
				URL.revokeObjectURL(img.src);
			}
			box.hidden = !(file && file.type.indexOf('image/') === 0);
			if (!box.hidden) {
				img.src = URL.createObjectURL(file);
			}
		});
	}

	function init() {
		document.querySelectorAll('[data-logo-file]').forEach(logo);
		document.querySelectorAll('.islabeya-auth__eye').forEach(eye);
		document.querySelectorAll('[data-auth-login]').forEach(login);
		document.querySelectorAll('[data-password-policy]').forEach(rules);
		const alert = document.querySelector('[data-auth-alert]');
		if (alert) {
			alert.focus();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
