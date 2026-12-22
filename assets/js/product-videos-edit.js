/**
 * Campo «Vídeos del producto» (editor de WooCommerce y formulario de Dokan): elige archivos MP4/WebM con el selector
 * de medios de WordPress y avisa de los límites (el servidor vuelve a validar todo al guardar).
 */
(function () {
	'use strict';

	const t = window.islabeyaVidEdit || {};

	document.querySelectorAll('[data-islabeya-vid-edit]').forEach((box) => {
		const idsInput = box.querySelector('[data-vid-ids]');
		const list = box.querySelector('[data-vid-files]');
		const add = box.querySelector('[data-vid-add]');
		const msg = box.querySelector('[data-vid-msg]');
		const max = Number(box.dataset.max) || 3;
		const ids = () => idsInput.value.split(',').filter(Boolean);
		const urls = () =>
			[...box.querySelectorAll('[data-vid-url]')].filter((i) =>
				i.value.trim()
			).length;
		const say = (text) => {
			msg.textContent = text || '';
		};

		const row = (id, name) => {
			const li = document.createElement('li');
			li.dataset.id = id;
			const span = document.createElement('span');
			span.textContent = name;
			const rm = document.createElement('button');
			rm.type = 'button';
			rm.className = 'islabeya-vid-edit__rm';
			rm.dataset.vidRemove = '';
			rm.textContent = t.remove;
			rm.setAttribute(
				'aria-label',
				(t.removeLabel || '%s').replace('%s', name)
			);
			li.append(span, rm);
			list.append(li);
		};

		list.addEventListener('click', (e) => {
			const rm = e.target.closest('[data-vid-remove]');
			if (!rm) {
				return;
			}
			const li = rm.closest('li');
			idsInput.value = ids()
				.filter((i) => i !== li.dataset.id)
				.join(',');
			li.remove();
			say('');
			add.focus();
		});

		let frame;
		add.addEventListener('click', () => {
			if (!window.wp || !window.wp.media) {
				return;
			}
			if (ids().length + urls() >= max) {
				say(t.maxMsg);
				return;
			}
			frame =
				frame ||
				window.wp.media({
					title: t.title,
					button: { text: t.button },
					library: { type: 'video' },
					multiple: false,
				});
			frame.off('select').on('select', () => {
				const a = frame.state().get('selection').first().toJSON();
				if (a.mime !== 'video/mp4' && a.mime !== 'video/webm') {
					say(t.typeMsg);
					return;
				}
				if (a.filesizeInBytes && a.filesizeInBytes > t.maxBytes) {
					say(t.sizeMsg);
					return;
				}
				if (ids().includes(String(a.id))) {
					return;
				}
				idsInput.value = ids().concat(String(a.id)).join(',');
				row(String(a.id), a.filename || a.title);
				say('');
			});
			frame.open();
		});

		box.addEventListener('input', () => {
			if (ids().length + urls() > max) {
				say(t.maxMsg);
			} else {
				say('');
			}
		});
	});
})();
