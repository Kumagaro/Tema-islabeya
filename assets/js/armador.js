/**
 * Armador de kits solares: interfaz. Lee las piezas del JSON incrustado, pinta equipos, kit sugerido, avisos y resumen,
 * y guarda el estado en el hash de la URL (enlace compartible). La lógica está en armador-core.js.
 */
(function () {
	'use strict';

	const A = window.IslabeyaArmador;
	const root = document.querySelector('[data-armador-app]');
	const dataEl = document.getElementById('islabeya-armador-data');
	if (!A || !root || !dataEl) {
		return;
	}
	let data;
	try {
		data = JSON.parse(dataEl.textContent);
	} catch {
		return;
	}
	const piezas = Array.isArray(data.piezas) ? data.piezas : [];
	const accIds = piezas.filter((p) => p.r === 'acc').map((p) => p.id);
	const q = (s) => root.querySelector(s);
	const esc = (t) =>
		String(t).replace(
			/[&<>"']/g,
			(c) =>
				({
					'&': '&amp;',
					'<': '&lt;',
					'>': '&gt;',
					'"': '&quot;',
					"'": '&#39;',
				})[c]
		);
	const ETIQUETA = {
		falta: 'Falta',
		confirmar: 'Por confirmar',
		atencion: 'Atención',
		info: 'Aviso',
	};

	let state =
		A.desdeHash(window.location.hash, accIds) || A.estadoInicial(true);
	let kit = null;
	let timer = 0;

	function lista() {
		q('[data-armador-eq]').innerHTML = A.EQUIPOS.map((e) => {
			const it = state.eq[e.id];
			const off = it.q ? '' : ' disabled';
			return (
				'<li class="islabeya-armador__item' +
				(it.q ? '' : ' is-off') +
				'" data-id="' +
				e.id +
				'">' +
				'<p class="islabeya-armador__name">' +
				esc(e.n) +
				'</p>' +
				'<div class="islabeya-armador__ctl"><label for="ab-q-' +
				e.id +
				'">Cantidad<span class="islabeya-sr-only"> de ' +
				esc(e.n) +
				'</span></label>' +
				'<span class="islabeya-armador__step"><button type="button" data-menos aria-label="Quitar uno: ' +
				esc(e.n) +
				'">−</button>' +
				'<input id="ab-q-' +
				e.id +
				'" data-campo="q" type="number" inputmode="numeric" min="0" max="9" step="1" value="' +
				it.q +
				'">' +
				'<button type="button" data-mas aria-label="Añadir uno: ' +
				esc(e.n) +
				'">+</button></span></div>' +
				'<div class="islabeya-armador__ctl"><label for="ab-h-' +
				e.id +
				'">Horas al día<span class="islabeya-sr-only"> de ' +
				esc(e.n) +
				'</span></label>' +
				'<input id="ab-h-' +
				e.id +
				'" data-campo="h" type="number" inputmode="decimal" min="0.5" max="24" step="0.5" value="' +
				it.h +
				'"' +
				off +
				'></div>' +
				'<div class="islabeya-armador__ctl"><label for="ab-w-' +
				e.id +
				'">Vatios (W)<span class="islabeya-sr-only"> de ' +
				esc(e.n) +
				'</span></label>' +
				'<input id="ab-w-' +
				e.id +
				'" data-campo="w" type="number" inputmode="numeric" min="1" max="20000" step="1" value="' +
				it.w +
				'"' +
				off +
				'></div></li>'
			);
		}).join('');
	}

	function stepper(id, valor, nombre, extra) {
		return (
			'<span class="islabeya-armador__step"><button type="button" data-acc-menos="' +
			id +
			'" data-fid="am-' +
			id +
			'" aria-label="Quitar uno: ' +
			esc(nombre) +
			'"' +
			extra +
			'>−</button>' +
			'<input type="number" min="0" max="9" step="1" value="' +
			valor +
			'" data-acc="' +
			id +
			'" data-fid="a-' +
			id +
			'" aria-label="Cantidad de ' +
			esc(nombre) +
			'"' +
			extra +
			'>' +
			'<button type="button" data-acc-mas="' +
			id +
			'" data-fid="ap-' +
			id +
			'" aria-label="Añadir uno: ' +
			esc(nombre) +
			'"' +
			extra +
			'>+</button></span>'
		);
	}

	function pintarKit() {
		const box = q('[data-armador-kit]');
		if (kit.vacio) {
			box.innerHTML =
				'<p class="islabeya-armador__empty">Aún no has elegido equipos. Sube la cantidad de alguno de la lista para empezar.</p>';
			return;
		}
		let h = '';
		if (kit.opciones.length > 1) {
			h +=
				'<fieldset class="islabeya-armador__opts"><legend>Elige cómo armarlo</legend>' +
				kit.opciones
					.map((o) => {
						const total = o.items.reduce(
							(s, i) => s + i.p.e * i.q,
							0
						);
						return (
							'<label class="islabeya-armador__opt"><input type="radio" name="ab-opt" value="' +
							o.key +
							'" data-fid="o-' +
							o.key +
							'"' +
							(o === kit.elegida ? ' checked' : '') +
							'> <span>' +
							esc(o.nombre) +
							' <small>(desde ' +
							A.eur(total) +
							')</small></span></label>'
						);
					})
					.join('') +
				'</fieldset>';
		}
		if (kit.elegida) {
			h +=
				'<table class="islabeya-armador__table islabeya-armador__table--kit"><caption>Piezas de tu kit</caption><thead><tr><th scope="col">Pieza</th><th scope="col">Cantidad</th><th scope="col">Precio de referencia</th></tr></thead><tbody>' +
				kit.lineas
					.map(
						(l) =>
							'<tr><th scope="row" data-label="Pieza"><a href="' +
							esc(l.p.u) +
							'">' +
							esc(l.p.n) +
							'</a></th><td data-label="Cantidad">' +
							l.q +
							'</td><td data-label="Precio de referencia">' +
							A.eur(l.sub) +
							'</td></tr>'
					)
					.join('') +
				'</tbody></table>';
		}
		h +=
			'<h3 class="islabeya-armador__sub">Avisos sobre tu kit</h3><ul class="islabeya-armador__avisos">' +
			kit.avisos
				.map(
					(a, i) =>
						'<li class="is-' +
						a.tipo +
						'"><strong>' +
						ETIQUETA[a.tipo] +
						':</strong> ' +
						esc(a.texto) +
						(a.accion
							? ' <button type="button" class="islabeya-btn islabeya-btn--light islabeya-armador__do" data-accion="' +
								i +
								'" data-fid="x-' +
								i +
								'">' +
								esc(a.accion.texto) +
								'</button>'
							: '') +
						'</li>'
				)
				.join('') +
			'</ul>';
		if (kit.accesorios.length) {
			h +=
				'<h3 class="islabeya-armador__sub">Accesorios (opcionales)</h3><p class="islabeya-armador__help">La cantidad depende de tu instalación y de tus paneles; si dudas, consúltanos.</p><ul class="islabeya-armador__accs">' +
				kit.accesorios
					.map((a) => {
						const nota = {
							si: 'Sugerido para tu inversor.',
							confirmar:
								'El catálogo lo indica para otra potencia: por confirmar.',
							no: 'No aplica a tu inversor.',
							libre: '',
						}[a.aplica];
						return (
							'<li><div><a href="' +
							esc(a.p.u) +
							'">' +
							esc(a.p.n) +
							'</a> <span class="islabeya-armador__price">' +
							A.eur(a.p.e) +
							'</span>' +
							(nota ? '<br><small>' + nota + '</small>' : '') +
							'</div>' +
							stepper(
								a.p.id,
								a.q,
								a.p.n,
								a.aplica === 'no' ? ' disabled' : ''
							) +
							'</li>'
						);
					})
					.join('') +
				'</ul>';
		}
		box.innerHTML = h;
	}

	function pintarResumen() {
		const c = kit.consumo;
		const o = kit.elegida;
		const fila = (k, v) =>
			'<div><dt>' + k + '</dt><dd>' + v + '</dd></div>';
		let s =
			fila('Energía al día', A.kwh(c.diaWh)) +
			fila('Potencia a la vez', A.kw(c.picoW));
		if (!kit.vacio) {
			s +=
				fila('Energía en el apagón', A.kwh(c.apagonWh)) +
				fila('Inversor necesario', 'al menos ' + A.kw(kit.necesarioW)) +
				fila('Batería necesaria', 'unos ' + A.kwh(kit.necesarioWh));
		}
		q('[data-armador-stats]').innerHTML = s;
		const res = q('[data-armador-resumen]');
		const wa = q('[data-armador-wa]');
		const botones = root.querySelectorAll('[data-armador-copiar]');
		const bar = q('[data-armador-bar]');
		if (bar) {
			bar.hidden = !o || kit.vacio;
		}
		if (!o || kit.vacio) {
			res.innerHTML = '';
			botones.forEach((b) => {
				b.disabled = true;
			});
			if (wa) {
				wa.hidden = true;
			}
			return;
		}
		botones.forEach((b) => {
			b.disabled = false;
		});
		res.innerHTML =
			'<p class="islabeya-armador__total"><span>Precio de referencia de las piezas, sin paneles; envío aparte</span><strong>' +
			A.eur(kit.total) +
			'</strong></p>' +
			'<p class="islabeya-armador__envio">' +
			(kit.envio
				? 'Envío aparte según catálogo: <strong>' +
					A.eur(kit.envio) +
					'</strong>' +
					(kit.sinEnvio.length
						? ' (y ' + kit.sinEnvio.length + ' sin envío indicado)'
						: '')
				: 'Envío aparte: por confirmar') +
			'</p>' +
			'<p class="islabeya-armador__help">Orientativo. Precio y disponibilidad se confirman por WhatsApp.</p>';
		if (wa) {
			wa.hidden = false;
			wa.href =
				data.wa +
				'?text=' +
				encodeURIComponent(A.resumen(state, kit, enlace(), 1000));
			if (bar) {
				q('[data-armador-bar-total]').textContent =
					'Total ≈ ' + A.eur(kit.total);
				q('[data-armador-wa-bar]').href = wa.href;
			}
		}
	}

	const enlace = () =>
		window.location.origin +
		window.location.pathname +
		'#' +
		A.aHash(state);

	function anunciar() {
		window.clearTimeout(timer);
		timer = window.setTimeout(() => {
			const el = q('[data-armador-status]');
			if (kit.vacio) {
				el.textContent = 'Aún no has elegido equipos.';
				return;
			}
			const n = kit.avisos.length;
			el.textContent =
				'Necesitas un inversor de al menos ' +
				A.kw(kit.necesarioW) +
				' y unos ' +
				A.kwh(kit.necesarioWh) +
				' de batería. Precio de referencia de las piezas: ' +
				A.eur(kit.total) +
				', sin paneles; envío aparte. ' +
				n +
				(n === 1 ? ' aviso.' : ' avisos.');
		}, 400);
	}

	function actualizar() {
		const foco =
			root.ownerDocument.activeElement &&
			root.ownerDocument.activeElement.dataset
				? root.ownerDocument.activeElement.dataset.fid
				: '';
		kit = A.armar(state, piezas);
		pintarKit();
		pintarResumen();
		anunciar();
		if (foco) {
			const el = q('[data-fid="' + foco + '"]');
			if (el) {
				el.focus();
			}
		}
		try {
			window.history.replaceState(null, '', '#' + A.aHash(state));
		} catch {
			// Sin historial (sandbox): el enlace se genera igual al copiarlo.
		}
	}

	const limita = (v, min, max, def) =>
		Number.isFinite(Number(v)) && v !== ''
			? Math.min(max, Math.max(min, Number(v)))
			: def;

	root.addEventListener('input', (ev) => {
		const t = ev.target;
		if (t.dataset.campo) {
			const id = t.closest('[data-id]').dataset.id;
			const it = state.eq[id];
			const antes = it.q;
			it[t.dataset.campo] =
				t.dataset.campo === 'q'
					? Math.round(limita(t.value, 0, 9, 0))
					: limita(
							t.value,
							t.dataset.campo === 'h' ? 0.5 : 1,
							t.dataset.campo === 'h' ? 24 : 20000,
							it[t.dataset.campo]
						);
			if ((antes === 0) !== (it.q === 0)) {
				filaEstado(t.closest('li'), it.q);
			}
		} else if (t.matches('[data-armador-horas]')) {
			state.horas = limita(t.value, 0.5, 24, state.horas);
		} else if (t.dataset.acc) {
			state.acc[t.dataset.acc] = Math.round(limita(t.value, 0, 9, 0));
		} else {
			return;
		}
		actualizar();
	});

	root.addEventListener('change', (ev) => {
		const t = ev.target;
		if (t.matches('[data-armador-panel]')) {
			state.panel = t.value === 'ya' ? 'ya' : 'no';
		} else if (t.name === 'ab-opt') {
			state.opt = t.value;
		} else {
			// Al salir del campo se deja el valor ya corregido a la vista.
			if (t.dataset.campo) {
				t.value =
					state.eq[t.closest('[data-id]').dataset.id][
						t.dataset.campo
					];
			} else if (t.matches('[data-armador-horas]')) {
				t.value = state.horas;
			}
			return;
		}
		actualizar();
	});

	function filaEstado(li, cantidad) {
		li.classList.toggle('is-off', !cantidad);
		li.querySelectorAll('[data-campo="h"],[data-campo="w"]').forEach(
			(i) => {
				i.disabled = !cantidad;
			}
		);
	}

	function mueve(id, d) {
		const it = state.eq[id];
		it.q = Math.min(9, Math.max(0, it.q + d));
		const li = q('[data-id="' + id + '"]');
		li.querySelector('[data-campo="q"]').value = it.q;
		filaEstado(li, it.q);
		actualizar();
	}

	root.addEventListener('click', (ev) => {
		const b = ev.target.closest('button');
		if (!b) {
			return;
		}
		if (b.hasAttribute('data-menos') || b.hasAttribute('data-mas')) {
			mueve(
				b.closest('[data-id]').dataset.id,
				b.hasAttribute('data-mas') ? 1 : -1
			);
		} else if (b.dataset.accMas || b.dataset.accMenos) {
			const id = b.dataset.accMas || b.dataset.accMenos;
			state.acc[id] = Math.min(
				9,
				Math.max(0, (state.acc[id] || 0) + (b.dataset.accMas ? 1 : -1))
			);
			actualizar();
		} else if (b.dataset.accion) {
			const a = kit.avisos[Number(b.dataset.accion)].accion;
			if (a.tipo === 'quitar') {
				state.eq[a.id].q = 0;
				lista();
			} else if (a.tipo === 'horas') {
				state.horas = a.valor;
				q('[data-armador-horas]').value = a.valor;
			}
			actualizar();
		} else if (
			b.hasAttribute('data-armador-tipica') ||
			b.hasAttribute('data-armador-vaciar')
		) {
			const h = state.horas;
			const p = state.panel;
			state = A.estadoInicial(b.hasAttribute('data-armador-tipica'));
			state.horas = h;
			state.panel = p;
			lista();
			actualizar();
		} else if (b.dataset.armadorCopiar) {
			copiar(
				b.dataset.armadorCopiar === 'enlace'
					? enlace()
					: A.resumen(state, kit, enlace(), 1000),
				b.dataset.armadorCopiar
			);
		}
	});

	function copiar(texto, que) {
		const ok = () => {
			q('[data-armador-copied]').textContent =
				que === 'enlace' ? 'Enlace copiado.' : 'Resumen copiado.';
		};
		const respaldo = () => {
			const ta = document.createElement('textarea');
			ta.value = texto;
			ta.setAttribute('readonly', '');
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild(ta);
			ta.select();
			try {
				document.execCommand('copy');
				ok();
			} catch {
				q('[data-armador-copied]').textContent =
					'No se pudo copiar: selecciona el texto y cópialo a mano.';
			}
			document.body.removeChild(ta);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(texto).then(ok, respaldo);
		} else {
			respaldo();
		}
	}

	function sincronizar() {
		q('[data-armador-horas]').value = state.horas;
		q('[data-armador-panel]').value = state.panel;
		lista();
	}

	// Pegar otro enlace del armador en la misma pestaña solo cambia el hash: se vuelve a leer.
	window.addEventListener('hashchange', () => {
		const s = A.desdeHash(window.location.hash, accIds);
		if (s && window.location.hash.slice(1) !== A.aHash(state)) {
			state = s;
			sincronizar();
			actualizar();
		}
	});

	sincronizar();
	root.hidden = false;
	kit = A.armar(state, piezas);
	pintarKit();
	pintarResumen();
	anunciar();
})();
