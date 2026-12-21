/*
 * Armador de kits solares: lógica pura (sin DOM). Dimensiona de forma ORIENTATIVA con las piezas que hay en ese momento
 * y dice qué falta. Se usa en el navegador (window.IslabeyaArmador) y en las pruebas de Node (module.exports).
 * La matemática y la lista de equipos vienen del demo 05-solar-luz-propia; las piezas, de la meta `_islabeya_kit` del catálogo.
 */
(function (root) {
	'use strict';

	// Supuestos propios (no son datos del catálogo): se muestran al cliente y los revisa el dueño.
	const CFG = { margen: 1.25, util: 0.9, maxBat: 4, maxQty: 9 };

	// Equipos típicos: vatios en marcha, fracción del tiempo que consume, horas al día y pico de arranque.
	const EQUIPOS = [
		{ id: 'refri', n: 'Refrigerador', w: 150, d: 0.4, h: 24, s: 600 },
		{ id: 'cong', n: 'Congelador', w: 120, d: 0.45, h: 24, s: 500 },
		{ id: 'vent', n: 'Ventilador', w: 60, d: 1, h: 10 },
		{ id: 'luz', n: 'Bombillo LED', w: 10, d: 1, h: 6 },
		{ id: 'tv', n: 'Televisor', w: 60, d: 1, h: 4 },
		{ id: 'router', n: 'Router wifi', w: 10, d: 1, h: 24 },
		{ id: 'movil', n: 'Cargador de móvil', w: 10, d: 1, h: 3 },
		{ id: 'laptop', n: 'Laptop', w: 60, d: 1, h: 4 },
		{ id: 'arroz', n: 'Olla arrocera', w: 700, d: 1, h: 0.5 },
		{
			id: 'presion',
			n: 'Olla de presión eléctrica',
			w: 900,
			d: 1,
			h: 0.75,
		},
		{ id: 'hornilla', n: 'Hornilla eléctrica', w: 1200, d: 1, h: 1 },
		{ id: 'lavadora', n: 'Lavadora', w: 500, d: 1, h: 1, s: 1200 },
		{
			id: 'split',
			n: 'Aire acondicionado (split de 1 tonelada)',
			w: 1100,
			d: 0.7,
			h: 8,
			s: 2500,
		},
		{ id: 'motor', n: 'Motor del agua', w: 750, d: 1, h: 0.5, s: 2200 },
		{ id: 'otro', n: 'Otro equipo', w: 100, d: 1, h: 4 },
	];
	const TIPICA = {
		refri: 1,
		vent: 2,
		luz: 4,
		tv: 1,
		router: 1,
		movil: 3,
		arroz: 1,
	};
	// Equipos que se pueden dejar para cuando haya corriente (consejo si no alcanza el inversor).
	const APLAZABLES = [
		'arroz',
		'presion',
		'hornilla',
		'lavadora',
		'motor',
		'split',
		'tv',
		'laptop',
	];

	const num = (v, min, max, def) => {
		const n = Number(v);
		return Number.isFinite(n) && n >= min && n <= max ? n : def;
	};
	const find = (id) => EQUIPOS.find((e) => e.id === id);
	const propio = (o, k) => Object.prototype.hasOwnProperty.call(o, k);

	/*
	 * Estado inicial: todo a cero salvo la casa típica si se pide.
	 */
	function estadoInicial(tipica) {
		const eq = {};
		EQUIPOS.forEach((e) => {
			eq[e.id] = { q: tipica ? TIPICA[e.id] || 0 : 0, h: e.h, w: e.w };
		});
		return { eq, horas: 6, panel: 'no', opt: '', acc: {} };
	}

	/*
	 * Consumo: Wh al día, potencia a la vez y arranque (solo cuenta el mayor motor).
	 */
	function consumo(state, horas) {
		let dia = 0;
		let apagon = 0;
		let pico = 0;
		let extra = 0;
		EQUIPOS.forEach((e) => {
			const it = state.eq[e.id];
			if (!it || !it.q) {
				return;
			}
			dia += it.w * e.d * it.h * it.q;
			apagon += it.w * e.d * Math.min(it.h, horas) * it.q;
			pico += it.w * it.q;
			extra = Math.max(extra, (e.s || it.w) - it.w);
		});
		return {
			diaWh: dia,
			apagonWh: apagon,
			picoW: pico,
			arranqueW: pico + extra,
		};
	}

	const barata = (a, b) => a.e - b.e || a.w - b.w || a.wh - b.wh;
	const nuevo = (texto, tipo, extra) => Object.assign({ tipo, texto }, extra);

	/*
	 * ¿Entran el voltaje del inversor y el de la batería? Solo con datos declarados; si no, «por confirmar».
	 */
	function compatibilidad(inv, bat) {
		if (!inv || !bat) {
			return null;
		}
		if (!inv.v || !bat.v) {
			return {
				ok: false,
				texto: 'Compatibilidad inversor y batería: por confirmar (el catálogo no declara el voltaje de batería de este inversor).',
			};
		}
		const dentro = Math.abs(bat.v - inv.v) / inv.v <= 0.1;
		return dentro
			? {
					ok: true,
					texto:
						'Coinciden en el voltaje (' +
						inv.v +
						' V de batería), pero confirma por WhatsApp la combinación exacta.',
				}
			: {
					ok: false,
					texto:
						'El voltaje de batería del inversor (' +
						inv.v +
						' V) no coincide con el de la batería (' +
						bat.v +
						' V): consúltanos antes de elegir.',
				};
	}

	/*
	 * ¿Aplica un accesorio al inversor? 'si' (potencia declarada), 'confirmar' (muy cerca), 'no', 'libre' (sin restricción declarada).
	 */
	function aplica(acc, watts) {
		if (!acc.c || !acc.c.length) {
			return 'libre';
		}
		if (acc.c.includes(watts)) {
			return 'si';
		}
		return acc.c.some((c) => Math.abs(c - watts) <= c * 0.05)
			? 'confirmar'
			: 'no';
	}

	/*
	 * Horas de apagón que cubre una capacidad (en Wh) con el consumo actual.
	 */
	function horasQueCubre(state, capWh) {
		for (let h = 24; h >= 0.5; h -= 0.5) {
			if (consumo(state, h).apagonWh <= capWh * CFG.util) {
				return h;
			}
		}
		return 0;
	}

	/*
	 * Combinación de baterías más barata que cubre `wh` (n unidades iguales); si ninguna, la mayor.
	 */
	function elegirBateria(bats, wh) {
		let mejor = null;
		bats.forEach((b) => {
			const n = Math.ceil(wh / (b.wh * CFG.util));
			if (
				n >= 1 &&
				n <= CFG.maxBat &&
				(!mejor ||
					b.e * n < mejor.p.e * mejor.n ||
					(b.e * n === mejor.p.e * mejor.n && n < mejor.n))
			) {
				mejor = { p: b, n };
			}
		});
		if (mejor) {
			return Object.assign(mejor, { cubre: true });
		}
		const grande = bats.slice().sort((a, b) => b.wh - a.wh)[0];
		return grande ? { p: grande, n: CFG.maxBat, cubre: false } : null;
	}

	const cents = (n) => Math.round(n * 100) / 100;

	/*
	 * Consejo «deja esto para cuando haya corriente»: el equipo aplazable más potente que, quitado, ya cabe.
	 */
	function consejoTurnos(state, necesarioW, maxW) {
		const cand = APLAZABLES.filter(
			(id) => state.eq[id] && state.eq[id].q
		).sort(
			(a, b) =>
				state.eq[b].w * state.eq[b].q - state.eq[a].w * state.eq[a].q
		);
		for (const id of cand) {
			const t = JSON.parse(JSON.stringify(state));
			t.eq[id].q = 0;
			const c = consumo(t, t.horas);
			if (Math.max(c.picoW * CFG.margen, c.arranqueW / 2) <= maxW) {
				return { id, nombre: find(id).n };
			}
		}
		return null;
	}

	/**
	 * Arma el kit con las piezas disponibles. Devuelve opciones (inversor + batería, o todo en uno), avisos con acciones,
	 * líneas con cantidades, total de las piezas (sin paneles) y el envío declarado aparte.
	 *
	 * @param {Object} state Estado (equipos, horas, paneles, opción y accesorios).
	 * @param {Array}  parts Piezas {id,n,r,w,wh,v,f,p,c,e,s,u}.
	 */
	function armar(state, parts) {
		const c = consumo(state, state.horas);
		const out = {
			consumo: c,
			vacio: !c.picoW,
			avisos: [],
			opciones: [],
			elegida: null,
			lineas: [],
			total: 0,
			envio: 0,
			sinEnvio: [],
			necesarioW: 0,
			necesarioWh: 0,
			accesorios: [],
		};
		out.avisos.push(
			nuevo(
				state.panel === 'ya'
					? 'Paneles: no los vendemos. Dinos la potencia total de los tuyos al consultar para revisar el conjunto.'
					: 'Paneles: no los vendemos y este kit no los incluye. Sin paneles, la batería solo se recarga cuando hay corriente de la red.',
				'falta',
				{ k: 'paneles' }
			)
		);
		if (out.vacio) {
			return out;
		}
		out.necesarioW = Math.max(c.picoW * CFG.margen, c.arranqueW / 2);
		out.necesarioWh = c.apagonWh / CFG.util;
		const rol = (r) => parts.filter((p) => p.r === r);
		const invs = rol('inv');
		const esss = rol('ess');
		if (!invs.length && !esss.length) {
			out.avisos.push(
				nuevo(
					'Ahora mismo no hay inversores ni equipos todo en uno en el catálogo. Consúltanos por WhatsApp.',
					'falta',
					{ k: 'sin-inv' }
				)
			);
			return out;
		}

		// Opción A: inversor + batería.
		const monos = invs
			.filter((p) => p.f !== 'trifasica' && p.w >= out.necesarioW)
			.sort(barata);
		const tris = invs
			.filter((p) => p.f === 'trifasica' && p.w >= out.necesarioW)
			.sort(barata);
		const inv =
			monos[0] || tris[0] || invs.slice().sort((a, b) => b.w - a.w)[0];
		const bat = elegirBateria(rol('bat'), out.necesarioWh);
		if (inv) {
			out.opciones.push({
				key: 'sep',
				nombre: 'Inversor y batería por separado',
				cubre: inv.w >= out.necesarioW && !!(bat && bat.cubre),
				items: [{ p: inv, q: 1 }].concat(
					bat ? [{ p: bat.p, q: bat.n }] : []
				),
				inv,
				bat,
			});
		}
		// Opción B: todo en uno (solo si cubre potencia y energía).
		const ess = esss
			.filter(
				(p) => p.w >= out.necesarioW && p.wh * CFG.util >= c.apagonWh
			)
			.sort(barata)[0];
		if (ess) {
			out.opciones.push({
				key: 'ess',
				nombre: 'Todo en uno (inversor y batería juntos)',
				cubre: true,
				items: [{ p: ess, q: 1 }],
				ess,
			});
		}
		const precio = (o) => o.items.reduce((s, i) => s + i.p.e * i.q, 0);
		const buenas = out.opciones
			.filter((o) => o.cubre)
			.sort((a, b) => precio(a) - precio(b));
		const defecto = buenas[0] || out.opciones[0];
		out.elegida = out.opciones.find((o) => o.key === state.opt) || defecto;
		const o = out.elegida;

		// Avisos de lo que no cubre o no se puede afirmar.
		if (o.key === 'sep') {
			if (o.inv.w < out.necesarioW) {
				const turno = consejoTurnos(state, out.necesarioW, o.inv.w);
				out.avisos.push(
					nuevo(
						'Tu consumo a la vez necesita unos ' +
							kw(out.necesarioW) +
							' y el inversor más grande disponible da ' +
							kw(o.inv.w) +
							'. Te mostramos el más cercano; consúltanos o reparte los equipos en turnos.',
						'falta',
						turno
							? {
									k: 'inversor',
									accion: {
										tipo: 'quitar',
										id: turno.id,
										texto:
											'Dejar «' +
											turno.nombre +
											'» para cuando haya corriente y recalcular',
									},
								}
							: { k: 'inversor' }
					)
				);
			} else if (o.inv.f === 'trifasica') {
				out.avisos.push(
					nuevo(
						'Este inversor es trifásico (380 V): requiere instalación trifásica. Por confirmar.',
						'confirmar',
						{ k: 'trifasico' }
					)
				);
			}
			if (!bat) {
				out.avisos.push(
					nuevo(
						'Ahora mismo no hay baterías en el catálogo. Consúltanos por WhatsApp.',
						'falta',
						{ k: 'sin-bat' }
					)
				);
			} else if (!bat.cubre) {
				const h = horasQueCubre(state, bat.p.wh * bat.n);
				out.avisos.push(
					nuevo(
						'Ninguna batería del catálogo cubre ' +
							state.horas +
							' h con tu consumo. Te mostramos la mayor (' +
							bat.n +
							' × ' +
							kwh(bat.p.wh) +
							'), que cubre unas ' +
							h +
							' h.',
						'falta',
						h
							? {
									k: 'bateria',
									accion: {
										tipo: 'horas',
										valor: h,
										texto: 'Calcular para ' + h + ' h',
									},
								}
							: { k: 'bateria' }
					)
				);
			} else if (bat.n > 1) {
				out.avisos.push(
					nuevo(
						'Hacen falta ' +
							bat.n +
							' baterías de ' +
							kwh(bat.p.wh) +
							' juntas. El catálogo no declara si se pueden conectar entre sí: por confirmar.',
						'confirmar',
						{ k: 'varias' }
					)
				);
			}
			const comp = compatibilidad(o.inv, bat && bat.p);
			if (comp) {
				out.avisos.push(
					nuevo(comp.texto, 'confirmar', { k: 'compat' })
				);
			}
		} else {
			out.avisos.push(
				nuevo(
					'El catálogo no declara con qué accesorios se combina el equipo todo en uno: por confirmar.',
					'confirmar',
					{ k: 'ess' }
				)
			);
		}
		if (!o.cubre && o.key === 'ess') {
			out.avisos.push(
				nuevo(
					'Este equipo todo en uno no cubre tu necesidad.',
					'falta',
					{ k: 'ess-no' }
				)
			);
		}

		// Accesorios elegidos por el cliente (solo con aplicabilidad declarada o libre).
		const watts = o.key === 'ess' ? o.ess.w : o.inv.w;
		rol('acc').forEach((a) => {
			const ap = aplica(a, watts);
			const q =
				ap === 'no'
					? 0
					: Math.round(num(state.acc[a.id], 0, CFG.maxQty, 0));
			out.accesorios.push({ p: a, aplica: ap, q });
			if (q) {
				o.items.push({ p: a, q });
				if (ap === 'confirmar') {
					out.avisos.push(
						nuevo(
							'El catálogo dice que «' +
								a.n +
								'» es para otra potencia de inversor: confirma si sirve con el tuyo.',
							'confirmar',
							{ k: 'acc-' + a.id }
						)
					);
				}
			}
		});

		out.lineas = o.items.map((i) => ({
			p: i.p,
			q: i.q,
			sub: cents(i.p.e * i.q),
		}));
		out.total = cents(out.lineas.reduce((s, l) => s + l.sub, 0));
		out.lineas.forEach((l) => {
			if (l.p.s > 0) {
				out.envio = cents(out.envio + l.p.s * l.q);
			} else {
				out.sinEnvio.push(l.p.n);
			}
		});
		if (out.sinEnvio.length) {
			out.avisos.push(
				nuevo(
					'Envío por confirmar en ' +
						out.sinEnvio.length +
						(out.sinEnvio.length === 1 ? ' pieza' : ' piezas') +
						' (el catálogo no indica su flete).',
					'confirmar',
					{ k: 'envio' }
				)
			);
		}
		return out;
	}

	// ---------- Formato ----------
	function coma(n, d) {
		return (Math.round(n * Math.pow(10, d)) / Math.pow(10, d))
			.toString()
			.replace('.', ',');
	}
	function kw(w) {
		return coma(w / 1000, 1) + ' kW';
	}
	function kwh(wh) {
		return coma(wh / 1000, 2) + ' kWh';
	}
	// Formato de precio del sitio (WooCommerce); por defecto el español clásico. Lo fija armador.js con setFormat().
	let fmt = { dec: ',', mil: '', n: 2, sim: '€', pos: 'right_space' };
	function setFormat(f) {
		fmt = Object.assign({}, fmt, f);
	}
	function eur(n) {
		const p = (Math.round(n * Math.pow(10, fmt.n)) / Math.pow(10, fmt.n)).toFixed(fmt.n).split('.');
		const num = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, fmt.mil) + (p[1] ? fmt.dec + p[1] : '');
		return { left: fmt.sim + num, right: num + fmt.sim, left_space: fmt.sim + ' ' + num, right_space: num + ' ' + fmt.sim }[fmt.pos] || num;
	}

	// ---------- Enlace compartible: #e=refri.1.24.150,...&h=6&p=no&o=sep&a=mc4.4 ----------
	function aHash(state) {
		const e = EQUIPOS.filter((q) => state.eq[q.id].q).map((q) =>
			[q.id, state.eq[q.id].q, state.eq[q.id].h, state.eq[q.id].w].join(
				'.'
			)
		);
		const a = Object.keys(state.acc)
			.filter((id) => state.acc[id] > 0)
			.map((id) => id + '.' + state.acc[id]);
		return (
			'e=' +
			e.join(',') +
			'&h=' +
			state.horas +
			'&p=' +
			state.panel +
			(state.opt ? '&o=' + state.opt : '') +
			(a.length ? '&a=' + a.join(',') : '')
		);
	}

	/*
	 * Lee un hash sin fiarse de él: lo desconocido o fuera de rango se ignora (nunca lanza).
	 */
	function desdeHash(hash, accIds) {
		const p = new URLSearchParams(String(hash || '').replace(/^#/, ''));
		if (!p.has('e')) {
			return null;
		}
		const s = estadoInicial(false);
		String(p.get('e'))
			.split(',')
			.slice(0, 40)
			.forEach((t) => {
				const [id, q, h, w] = t.split('.');
				if (propio(s.eq, id)) {
					s.eq[id] = {
						q: Math.round(num(q, 0, CFG.maxQty, 0)),
						h: num(h, 0.5, 24, find(id).h),
						w: num(w, 1, 20000, find(id).w),
					};
				}
			});
		s.horas = num(p.get('h'), 0.5, 24, 6);
		s.panel = p.get('p') === 'ya' ? 'ya' : 'no';
		s.opt = ['sep', 'ess'].includes(p.get('o')) ? p.get('o') : '';
		String(p.get('a') || '')
			.split(',')
			.slice(0, 20)
			.forEach((t) => {
				const [id, q] = t.split('.');
				if ((accIds || []).includes(id)) {
					s.acc[id] = Math.round(num(q, 0, CFG.maxQty, 0));
				}
			});
		return s;
	}

	/*
	 * Resumen en texto: lista de piezas, total de referencia, envío aparte y avisos. Sin datos personales.
	 */
	function resumen(state, kit, enlace, max) {
		const L = [];
		kit.lineas.forEach((l) =>
			L.push('- ' + l.q + ' × ' + l.p.n + ' — ' + eur(l.p.e) + ' c/u')
		);
		const cab = ['Kit de piezas (cálculo orientativo, sin paneles):'];
		const pie = [
			'Precio de referencia de las piezas, sin paneles; envío aparte: ' +
				eur(kit.total),
			kit.envio
				? 'Envío aparte según catálogo: ' +
					eur(kit.envio) +
					(kit.sinEnvio.length
						? ' (más ' +
							kit.sinEnvio.length +
							' sin envío indicado)'
						: '')
				: 'Envío: por confirmar',
			'Consumo estimado: ' +
				coma(kit.consumo.diaWh / 1000, 1) +
				' kWh/día; apagón a cubrir: ' +
				coma(state.horas, 1) +
				' h.',
			'Paneles: ' +
				(state.panel === 'ya' ? 'los pondré aparte' : 'no incluidos') +
				'.',
		];
		const fin = [
			enlace ? 'Enlace: ' + enlace : '',
			'¿Hay disponibilidad y cuánto sería el envío a Cuba?',
		].filter(Boolean);
		const build = (ls) => cab.concat(ls, pie, fin).join('\n');
		let n = L.length;
		let t = build(L);
		while (max && t.length > max && n > 1) {
			n--;
			t = build(
				L.slice(0, n).concat('- (y otras piezas: mira el enlace)')
			);
		}
		return t;
	}

	const api = {
		CFG,
		EQUIPOS,
		TIPICA,
		estadoInicial,
		consumo,
		armar,
		compatibilidad,
		aplica,
		aHash,
		desdeHash,
		resumen,
		horasQueCubre,
		kw,
		kwh,
		eur,
		setFormat,
		coma,
	};
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	}
	root.IslabeyaArmador = api;
})(typeof window !== 'undefined' ? window : globalThis);
