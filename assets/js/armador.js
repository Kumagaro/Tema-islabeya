/**
 * Armador de kits solares: interfaz. Lee las piezas del JSON incrustado, pinta equipos, kit recomendado, avisos y resumen
 * (columna fija en escritorio, hoja inferior en móvil) y guarda el estado en el hash de la URL (enlace compartible).
 * La lógica está en armador-core.js.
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
	if (data.fmt) {
		A.setFormat(data.fmt);
	}
	const piezas = Array.isArray(data.piezas) ? data.piezas : [];
	const accIds = piezas.filter((p) => p.r === 'acc').map((p) => p.id);
	const q = (s, r = root) => r.querySelector(s);
	const qa = (s, r = root) => Array.from(r.querySelectorAll(s));
	const esc = (t) =>
		String(t).replace(
			/[&<>"']/g,
			(c) =>
				({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]
		);
	const ETIQUETA = { falta: 'Falta', confirmar: 'Por confirmar', atencion: 'Atención', info: 'Aviso' };
	const TIPO = {
		inv: 'inversor',
		bat: 'batería de litio',
		ess: 'batería todo en uno con inversor',
		acc: 'accesorio de instalación',
	};
	// Iconos de línea, 24 × 24, uno por equipo.
	const ICONO = {
		refri: 'M7 2h10v20H7zM7 9h10M10 5v2M10 12v3',
		cong: 'M12 3v18M4.500 7.500l15 9M19.500 7.500l-15 9',
		vent: 'M12 12c0-5 1-8 4-8 0 3-1 6-4 8zM12 12c5 0 8 1 8 4-3 0-6-1-8-4zM12 12c0 5-1 8-4 8 0-3 1-6 4-8zM12 12c-5 0-8-1-8-4 3 0 6 1 8 4z',
		luz: 'M9 18h6M10 21h4M12 3a6 6 0 0 0-3.500 10.900V16h7v-2.100A6 6 0 0 0 12 3z',
		tv: 'M3 5h18v12H3zM8 21h8M12 17v4',
		router: 'M4 14h16v6H4zM8 17h.01M12 17h.01M8 14l-2-6M16 14l2-6',
		movil: 'M8 2h8v20H8zM11 19h2',
		laptop: 'M5 5h14v10H5zM2 19h20',
		arroz: 'M5 11h14v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2zM4 11a8 6 0 0 1 16 0M12 3v2',
		presion: 'M5 9h14v10H5zM7 9V7h10v2M3 12h2M19 12h2M10 5h4',
		hornilla: 'M3 15h18v5H3zM7 11c0-2 2-2 2-5M12 11c0-2 2-2 2-5M17 11c0-2 2-2 2-5',
		lavadora: 'M5 3h14v18H5zM5 7h14M12 17a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7zM8 5h.01',
		split: 'M3 5h18v7H3zM7 9h10M6 15c0 3-1 4-1 5M12 15v5M18 15c0 3 1 4 1 5',
		motor: 'M12 3s6 6.500 6 11a6 6 0 0 1-12 0c0-4.500 6-11 6-11z',
		otro: 'M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4',
	};
	const ico = (id) =>
		'<svg class="islabeya-armador__ico" viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' +
		(ICONO[id] || ICONO.otro) +
		'"/></svg>';

	let state = A.desdeHash(window.location.hash, accIds) || A.estadoInicial(true);
	let kit = null;
	let timer = 0;
	const sheet = q('[data-armador-sheet]');
	const wide = window.matchMedia('(min-width: 1024px)');
	let opener = null;

	const meta = (it) => '≈ ' + it.w + ' W · ' + it.h + ' h al día';

	// Control − / cantidad / + (la cantidad se ve siempre; avisa a lectores con <output>).
	function step(k, id, val, nombre, extra) {
		const b = (d, t, lab) =>
			'<button type="button" data-k="' + k + '" data-id="' + id + '" data-d="' + d +
			'" data-fid="' + k + id + d + '" aria-label="' + lab + ': ' + esc(nombre) + '"' + (extra || '') + '>' + t + '</button>';
		return (
			'<span class="islabeya-armador__step" role="group" aria-label="Cantidad: ' + esc(nombre) + '">' +
			b(-1, '−', 'Quitar uno') +
			'<output>' + val + '</output>' +
			b(1, '+', 'Añadir uno') +
			'</span>'
		);
	}

	function pintaStep(li, cant) {
		li.querySelector('output').textContent = cant;
		const [menos, mas] = li.querySelectorAll('.islabeya-armador__step button');
		menos.setAttribute('aria-disabled', String(cant <= 0));
		mas.setAttribute('aria-disabled', String(cant >= 9));
	}

	function lista() {
		q('[data-armador-eq]').innerHTML = A.EQUIPOS.map((e) => {
			const it = state.eq[e.id];
			const n = esc(e.n);
			return (
				'<li class="islabeya-armador__item' + (it.q ? ' is-on' : '') + '" data-id="' + e.id + '">' +
				'<div class="islabeya-armador__who">' + ico(e.id) +
				'<div><p class="islabeya-armador__name">' + n + '</p><p class="islabeya-armador__meta" data-meta>' + meta(it) + '</p></div></div>' +
				step('eq', e.id, it.q, e.n) +
				'<details class="islabeya-armador__adj"' + (it.q ? '' : ' hidden') + '><summary>Ajustar vatios y horas</summary><div class="islabeya-armador__adjf">' +
				'<div class="islabeya-armador__field"><label for="ab-w-' + e.id + '">Vatios (W)<span class="islabeya-sr-only"> de ' + n + '</span></label>' +
				'<input id="ab-w-' + e.id + '" data-campo="w" type="number" inputmode="numeric" min="1" max="20000" step="1" value="' + it.w + '"></div>' +
				'<div class="islabeya-armador__field"><label for="ab-h-' + e.id + '">Horas al día<span class="islabeya-sr-only"> de ' + n + '</span></label>' +
				'<input id="ab-h-' + e.id + '" data-campo="h" type="number" inputmode="decimal" min="0.5" max="24" step="0.5" value="' + it.h + '"></div>' +
				'</div></details></li>'
			);
		}).join('');
		qa('[data-armador-eq] li').forEach((li) => pintaStep(li, state.eq[li.dataset.id].q));
	}

	function foto(p) {
		return p.i
			? '<img src="' + esc(data.ub + p.i) + '" alt="' + esc(TIPO[p.r] + ' ' + p.n) + '" width="' + p.iw + '" height="' + p.ih + '" loading="lazy" decoding="async">'
			: '';
	}

	function datos(p) {
		const f = (k, v) => '<div><dt>' + k + '</dt><dd>' + v + '</dd></div>';
		return (
			'<dl class="islabeya-armador__datos">' +
			(p.w ? f('Potencia', A.kw(p.w)) : '') +
			(p.wh ? f('Capacidad', A.kwh(p.wh)) : '') +
			(p.v ? f('Batería', p.v + ' V') : '') +
			'</dl>'
		);
	}

	function porque(l) {
		const p = l.p;
		const o = kit.elegida;
		if (p.r === 'inv' || (p.r === 'ess' && o.key === 'ess')) {
			return 'Aguanta ' + A.kw(p.w) + ' a la vez; tus equipos piden al menos ' + A.kw(kit.necesarioW) + '.' +
				(p.r === 'ess' ? ' Guarda ' + A.kwh(p.wh) + ' (necesitas unos ' + A.kwh(kit.necesarioWh) + ').' : '');
		}
		if (p.r === 'bat') {
			return 'Guarda ' + A.kwh(p.wh * l.q) + ' en total; para ' + state.horas + ' h necesitas unos ' + A.kwh(kit.necesarioWh) + '.';
		}
		const a = kit.accesorios.find((x) => x.p === p);
		return a && a.aplica === 'si' ? 'Sugerido para tu inversor.' : 'Lo elegiste tú: la cantidad depende de tu instalación.';
	}

	function pieza(p, cuerpo, der) {
		return (
			'<li class="islabeya-armador__pieza"><span class="islabeya-armador__foto">' + foto(p) + '</span>' +
			'<div class="islabeya-armador__txt"><a href="' + esc(p.u) + '">' + esc(p.n) + '</a>' + datos(p) + cuerpo + '</div>' +
			'<div class="islabeya-armador__der">' + der + '</div></li>'
		);
	}

	const avisosHtml = () =>
		'<ul class="islabeya-armador__avisos">' +
		kit.avisos
			.map(
				(a, i) =>
					'<li class="is-' + a.tipo + '"><strong>' + ETIQUETA[a.tipo] + ':</strong> ' + esc(a.texto) +
					(a.accion
						? ' <button type="button" class="islabeya-btn islabeya-btn--light islabeya-armador__do" data-accion="' + i + '" data-fid="x' + i + '">' + esc(a.accion.texto) + '</button>'
						: '') +
					'</li>'
			)
			.join('') +
		'</ul>';

	function pintarKit() {
		const box = q('[data-armador-kit]');
		if (kit.vacio) {
			box.innerHTML = '<p class="islabeya-armador__empty">Aún no has elegido equipos. Toca + en alguno de la lista de arriba o usa una casa típica.</p>';
			return;
		}
		let h = '';
		if (kit.opciones.length > 1) {
			h +=
				'<fieldset class="islabeya-armador__opts"><legend>Elige cómo armarlo</legend>' +
				kit.opciones
					.map((o) => {
						const total = o.items.reduce((s, i) => s + i.p.e * i.q, 0);
						return (
							'<label class="islabeya-armador__opt"><input type="radio" name="ab-opt" value="' + o.key + '" data-fid="o' + o.key + '"' + (o === kit.elegida ? ' checked' : '') + '>' +
							'<span>' + esc(o.nombre) + '<small>desde ' + A.eur(total) + '</small></span></label>'
						);
					})
					.join('') +
				'</fieldset>';
		}
		if (kit.elegida) {
			h +=
				'<h3 class="islabeya-armador__sub">Piezas recomendadas</h3><ul class="islabeya-armador__piezas">' +
				kit.lineas
					.map((l) =>
						pieza(
							l.p,
							'<p class="islabeya-armador__why">' + esc(porque(l)) + '</p>',
							'<p class="islabeya-armador__cant">' + l.q + ' ×</p><p class="islabeya-armador__price">' + A.eur(l.sub) + '</p>'
						)
					)
					.join('') +
				'</ul>';
		}
		h += '<div class="islabeya-armador__avisos-main"><h3 class="islabeya-armador__sub">Avisos sobre tu kit</h3>' + avisosHtml() + '</div>';
		if (kit.accesorios.length) {
			const nota = { si: 'Sugerido para tu inversor.', confirmar: 'El catálogo lo indica para otra potencia: por confirmar.', no: 'No aplica a tu inversor.', libre: '' };
			h +=
				'<h3 class="islabeya-armador__sub">Accesorios opcionales</h3><p class="islabeya-armador__help">La cantidad depende de tu instalación y de tus paneles; si dudas, consúltanos.</p><ul class="islabeya-armador__piezas">' +
				kit.accesorios
					.map((a) =>
						pieza(
							a.p,
							nota[a.aplica] ? '<p class="islabeya-armador__why">' + nota[a.aplica] + '</p>' : '',
							'<p class="islabeya-armador__price">' + A.eur(a.p.e) + '</p>' + step('acc', a.p.id, a.q, a.p.n, a.aplica === 'no' ? ' disabled' : '')
						)
					)
					.join('') +
				'</ul>';
		}
		box.innerHTML = h;
		qa('[data-armador-kit] .islabeya-armador__pieza').forEach((li) => {
			const b = li.querySelector('.islabeya-armador__step');
			if (b) {
				pintaStep(li, Number(b.querySelector('output').textContent));
			}
		});
	}

	const enlace = () => window.location.origin + window.location.pathname + '#' + A.aHash(state);

	function resumenHtml() {
		const c = kit.consumo;
		if (kit.vacio || !kit.elegida) {
			return '<p class="islabeya-armador__empty">Aún no hay piezas. Elige tus equipos y aquí verás el total y el envío.</p>' + (kit.vacio ? '' : avisosHtml());
		}
		const fila = (k, v) => '<div><dt>' + k + '</dt><dd>' + v + '</dd></div>';
		return (
			'<ul class="islabeya-armador__lineas">' +
			kit.lineas.map((l) => '<li><span>' + l.q + ' × ' + esc(l.p.n) + '</span><span>' + A.eur(l.sub) + '</span></li>').join('') +
			'</ul>' +
			'<p class="islabeya-armador__total"><span>Total ≈ (piezas, sin paneles)</span><strong>' + A.eur(kit.total) + '</strong></p>' +
			'<p class="islabeya-armador__envio"><span>+ Envío aparte, no incluido</span><strong>' +
			(kit.envio ? A.eur(kit.envio) : 'por confirmar') + '</strong>' +
			(kit.envio && kit.sinEnvio.length ? '<small>y ' + kit.sinEnvio.length + ' pieza(s) sin envío indicado</small>' : '') + '</p>' +
			'<dl class="islabeya-armador__stats">' +
			fila('Potencia a la vez', A.kw(c.picoW)) +
			fila('Inversor necesario', 'al menos ' + A.kw(kit.necesarioW)) +
			fila('Batería necesaria', 'unos ' + A.kwh(kit.necesarioWh)) +
			'</dl>' +
			'<h3 class="islabeya-armador__sub">Avisos</h3>' + avisosHtml() +
			'<p class="islabeya-armador__help">Orientativo. Precio y disponibilidad se confirman por WhatsApp.</p>'
		);
	}

	// El resumen no tiene scroll: si no cabe en la pantalla, primero se compacta (los avisos pasan al paso 3, donde ya están)
	// y, si aun así no cabe en escritorio, deja de ser fijo y baja con la página.
	function ajustarLateral() {
		const side = q('.islabeya-armador__side');
		if (!side) {
			return;
		}
		const lim = () => window.innerHeight - (parseFloat(window.getComputedStyle(side).top) || 0) - 16;
		side.classList.remove('is-compacto', 'is-alto');
		root.classList.remove('is-compacto');
		if (side.offsetHeight > lim()) {
			side.classList.add('is-compacto');
			root.classList.add('is-compacto');
			side.classList.toggle('is-alto', side.offsetHeight > lim());
		}
	}
	// Hoja móvil: misma idea; solo si de verdad no cabe en la pantalla (el desplazamiento queda como red de seguridad).
	function ajustarHoja() {
		sheet.classList.remove('is-compacto');
		if (sheet.open && sheet.scrollHeight > sheet.clientHeight) {
			sheet.classList.add('is-compacto');
		}
	}
	window.addEventListener('resize', () => {
		ajustarLateral();
		ajustarHoja();
	});

	function pintarResumen() {
		const ok = !kit.vacio && !!kit.elegida;
		qa('[data-armador-res]').forEach((el) => {
			el.innerHTML = resumenHtml();
		});
		qa('[data-armador-copiar]').forEach((b) => {
			b.disabled = !ok;
		});
		ajustarLateral();
		ajustarHoja();
		const bar = q('[data-armador-bar]');
		if (bar) {
			bar.hidden = !ok;
			q('[data-armador-bar-total]').textContent = ok ? 'Total ≈ ' + A.eur(kit.total) : '';
		}
		qa('[data-armador-wa]').forEach((a) => {
			a.hidden = !ok;
			if (ok) {
				a.href = data.wa + '?text=' + encodeURIComponent(A.resumen(state, kit, enlace(), 1000));
			}
		});
	}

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
				'Necesitas un inversor de al menos ' + A.kw(kit.necesarioW) + ' y unos ' + A.kwh(kit.necesarioWh) +
				' de batería. Precio de referencia de las piezas: ' + A.eur(kit.total) + ', sin paneles; envío aparte. ' +
				n + (n === 1 ? ' aviso.' : ' avisos.');
		}, 400);
	}

	function actualizar() {
		const a = document.activeElement;
		const foco = a && a.dataset && root.contains(a) ? a.dataset.fid : '';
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

	const limita = (v, min, max, def) => (Number.isFinite(Number(v)) && v !== '' ? Math.min(max, Math.max(min, Number(v))) : def);

	function horasUi() {
		q('[data-armador-horas]').value = state.horas;
		qa('[name="ab-hr"]').forEach((r) => {
			r.checked = Number(r.value) === state.horas;
		});
	}

	root.addEventListener('input', (ev) => {
		const t = ev.target;
		if (t.dataset.campo) {
			const li = t.closest('[data-id]');
			const it = state.eq[li.dataset.id];
			const h = t.dataset.campo === 'h';
			it[t.dataset.campo] = limita(t.value, h ? 0.5 : 1, h ? 24 : 20000, it[t.dataset.campo]);
			li.querySelector('[data-meta]').textContent = meta(it);
		} else if (t.matches('[data-armador-horas]')) {
			state.horas = limita(t.value, 0.5, 24, state.horas);
			qa('[name="ab-hr"]').forEach((r) => {
				r.checked = Number(r.value) === state.horas;
			});
		} else {
			return;
		}
		actualizar();
	});

	root.addEventListener('change', (ev) => {
		const t = ev.target;
		if (t.name === 'ab-panel') {
			state.panel = t.value === 'ya' ? 'ya' : 'no';
		} else if (t.name === 'ab-hr') {
			state.horas = Number(t.value);
			horasUi();
		} else if (t.name === 'ab-opt') {
			state.opt = t.value;
		} else {
			// Al salir del campo se deja el valor ya corregido a la vista.
			if (t.dataset.campo) {
				t.value = state.eq[t.closest('[data-id]').dataset.id][t.dataset.campo];
			} else if (t.matches('[data-armador-horas]')) {
				t.value = state.horas;
			}
			return;
		}
		actualizar();
	});

	function mueve(b) {
		if (b.getAttribute('aria-disabled') === 'true') {
			return;
		}
		const d = Number(b.dataset.d);
		if (b.dataset.k === 'eq') {
			const li = b.closest('li');
			const it = state.eq[b.dataset.id];
			it.q = Math.min(9, Math.max(0, it.q + d));
			li.classList.toggle('is-on', it.q > 0);
			li.querySelector('.islabeya-armador__adj').hidden = !it.q;
			pintaStep(li, it.q);
		} else {
			state.acc[b.dataset.id] = Math.min(9, Math.max(0, (state.acc[b.dataset.id] || 0) + d));
		}
		actualizar();
	}

	function cerrar() {
		if (sheet.open) {
			sheet.close();
		}
	}

	root.addEventListener('click', (ev) => {
		const b = ev.target.closest('button');
		if (ev.target === sheet) {
			cerrar(); // clic en el fondo
			return;
		}
		if (!b) {
			return;
		}
		if (b.dataset.k) {
			mueve(b);
		} else if (b.dataset.accion) {
			const a = kit.avisos[Number(b.dataset.accion)].accion;
			if (a.tipo === 'quitar') {
				state.eq[a.id].q = 0;
				lista();
			} else if (a.tipo === 'horas') {
				state.horas = a.valor;
				horasUi();
			}
			actualizar();
		} else if (b.hasAttribute('data-armador-tipica') || b.hasAttribute('data-armador-vaciar')) {
			const { horas, panel } = state;
			state = A.estadoInicial(b.hasAttribute('data-armador-tipica'));
			state.horas = horas;
			state.panel = panel;
			lista();
			actualizar();
		} else if (b.dataset.armadorCopiar) {
			copiar(b.dataset.armadorCopiar === 'enlace' ? enlace() : A.resumen(state, kit, enlace(), 1000), b);
		} else if (b.hasAttribute('data-armador-abrir')) {
			opener = b;
			sheet.showModal();
			document.documentElement.style.overflow = 'hidden';
			ajustarHoja();
		} else if (b.hasAttribute('data-armador-cerrar')) {
			cerrar();
		}
	});

	sheet.addEventListener('close', () => {
		document.documentElement.style.overflow = '';
		if (opener) {
			opener.focus();
		}
	});
	wide.addEventListener('change', (e) => {
		if (e.matches) {
			cerrar();
		}
	});

	// Copiar con aviso: sale como toast (región aria-live del tema); sin portapapeles se prueba
	// execCommand y, si tampoco, se deja el texto seleccionado para copiarlo a mano.
	function copiar(texto, b) {
		const box = b.closest('[data-armador-acts]');
		const msg = q('[data-armador-copied]', box);
		const aviso = b.dataset.armadorCopiar === 'enlace' ? '¡Enlace copiado!' : '¡Resumen copiado!';
		const ok = () => {
			msg.textContent = '';
			if (window.islabeyaCore) {
				window.islabeyaCore.toast(aviso);
			} else {
				msg.textContent = aviso; // sin el componente de toasts, el aviso queda en la región aria-live
			}
		};
		const manual = () => {
			msg.textContent = 'No se pudo copiar solo. Selecciona este texto y cópialo (mantén pulsado o Ctrl+C):';
			const ta = document.createElement('textarea');
			ta.value = texto;
			ta.readOnly = true;
			ta.rows = 3;
			ta.setAttribute('aria-label', 'Texto para copiar');
			ta.className = 'islabeya-armador__manual';
			msg.appendChild(ta);
			ta.select();
		};
		const respaldo = () => {
			const ta = document.createElement('textarea');
			ta.value = texto;
			ta.readOnly = true;
			ta.className = 'islabeya-sr-only';
			box.appendChild(ta);
			ta.select();
			let hecho = false;
			try {
				hecho = document.execCommand('copy');
			} catch {
				hecho = false;
			}
			box.removeChild(ta);
			return hecho ? ok() : manual();
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(texto).then(ok, respaldo);
		} else {
			respaldo();
		}
	}

	function sincronizar() {
		const r = q('[name="ab-panel"][value="' + state.panel + '"]');
		if (r) {
			r.checked = true;
		}
		horasUi();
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
	// La barra fija sube la altura del aviso de cookies (fijo abajo) para no taparlo ni quedar tapada.
	const cn = document.getElementById('cookie-notice');
	if (cn && window.ResizeObserver) {
		new ResizeObserver(() => {
			document.documentElement.style.setProperty('--islabeya-cn-h', cn.offsetHeight + 'px');
		}).observe(cn);
	}

	kit = A.armar(state, piezas);
	pintarKit();
	pintarResumen();
	anunciar();
})();
