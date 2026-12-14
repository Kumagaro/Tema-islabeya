/**
 * Panel del vendedor, domicilio (Entrega v2, paquete E2).
 *
 * - Formulario de producto: muestra el bloque «Domicilio» con el tipo «Recogida en la tienda», activa o desactiva los
 *   campos según lo marcado (lo oculto no se envía), calcula el texto «Hereda de…» y la vista previa y valida antes de
 *   enviar con el error junto al campo (`aria-describedby`).
 * - Ajustes de la tienda: filas de tarifas (añadir y quitar), municipio dependiente de la provincia con el selector del
 *   tema, «Hereda de…», vista previa por lugar y validación antes del envío de Dokan.
 *
 * Los niveles de herencia son los del resolvedor de inc/domicilio.php (producto-municipio, producto-provincia, producto,
 * tienda-municipio, tienda-provincia, tienda, tema). El servidor vuelve a validar todo.
 *
 * @see docs/pasos-entrega-v2-e2.md
 */
(function () {
	'use strict';

	const cfg = window.islabeyaEntrega;
	const core = window.islabeyaCore;
	if (!cfg) {
		return;
	}
	const t = cfg.i18n;
	const $ = (selector, root) => (root || document).querySelector(selector);
	const $$ = (selector, root) =>
		Array.from((root || document).querySelectorAll(selector));

	const provs = new Map(cfg.geo.map((p) => [p.id, p]));
	const names = new Map();
	cfg.geo.forEach((p) =>
		p.municipios.forEach((m) => names.set(m.id, m.nombre))
	);

	// ---------- Utilidades ----------
	const fmt = (text, ...args) =>
		text
			.replace(/%(\d)\$s/g, (all, n) => args[n - 1])
			.replace(/%s/g, () => args.shift());

	function money(n) {
		return (
			n.toLocaleString('es-ES', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2,
			}) +
			' ' +
			cfg.currency
		);
	}
	const plain = (n) => String(n).replace('.', ',');
	const days = (a, b) => fmt(t.days, a, b);

	function num(text) {
		const v = String(text).trim().replace(',', '.');
		if (v === '') {
			return { value: null };
		}
		return /^\d{1,6}(\.\d{1,2})?$/.test(v)
			? { value: parseFloat(v) }
			: { error: true };
	}
	function whole(text) {
		const v = String(text).trim();
		if (v === '') {
			return { value: null };
		}
		return /^\d{1,3}$/.test(v) && Number(v) <= 365
			? { value: Number(v) }
			: { error: true };
	}

	// Tarifa de un grupo de campos: lo vacío o inválido es null (hereda).
	function read(box) {
		if (!box) {
			return { costo: null, min: null, max: null };
		}
		const f = (key) => $('[data-ent-f="' + key + '"]', box).value;
		const min = whole(f('min')).value ?? null;
		const max = whole(f('max')).value ?? null;
		return {
			costo: num(f('costo')).value ?? null,
			min: min !== null && max !== null ? min : null,
			max: min !== null && max !== null ? max : null,
		};
	}
	const saved = (d) =>
		d
			? {
					costo: d.costo ?? null,
					min: d.dias_min ?? null,
					max: d.dias_max ?? null,
				}
			: { costo: null, min: null, max: null };

	// Primer nivel que define el costo y primer nivel que define el plazo (mismo orden que el resolvedor).
	function resolve(chain) {
		const out = {
			costo: 0,
			oc: 'tema',
			min: cfg.tema.min,
			max: cfg.tema.max,
			od: 'tema',
		};
		chain.forEach(([key, level]) => {
			if (out.oc === 'tema' && level.costo !== null) {
				out.costo = level.costo;
				out.oc = key;
			}
			if (out.od === 'tema' && level.min !== null) {
				out.min = level.min;
				out.max = level.max;
				out.od = key;
			}
		});
		return out;
	}

	function inheritText(r) {
		const cost = money(r.costo);
		const term = days(r.min, r.max);
		const from = (key) => t['orig_' + key];
		return r.oc === r.od
			? fmt(t.inherit, from(r.oc), cost + ' · ' + term)
			: fmt(t.inheritSplit, from(r.oc), cost, from(r.od), term);
	}

	function pay(cost) {
		return cost === 0 ? t.payFree : fmt(t.pay, money(cost));
	}

	function setHint(box, r) {
		const hint = $('[data-ent-hint]', box);
		if (hint) {
			hint.textContent = inheritText(r);
		}
		$('[data-ent-f="costo"]', box).placeholder = plain(r.costo);
		$('[data-ent-f="min"]', box).placeholder = String(r.min);
		$('[data-ent-f="max"]', box).placeholder = String(r.max);
	}

	// ---------- Errores ----------
	function errEl(input) {
		return document.getElementById(input.id + '-err');
	}
	function showError(input, message) {
		const box = errEl(input);
		input.setAttribute('aria-invalid', 'true');
		if (box) {
			box.textContent = message;
			box.hidden = false;
		}
	}
	function clearError(input) {
		input.removeAttribute('aria-invalid');
		const box = errEl(input);
		if (box) {
			box.hidden = true;
			box.textContent = '';
		}
	}
	const focusTarget = (el) => {
		const wrap = el.closest('.islabeya-select');
		return (wrap && $('button', wrap)) || el;
	};

	// Valida los tres campos de una tarifa; devuelve los campos con error.
	function checkTarifa(box) {
		const bad = [];
		const f = (key) => $('[data-ent-f="' + key + '"]', box);
		const fail = (key, message) => {
			showError(f(key), message);
			bad.push(f(key));
		};
		if (num(f('costo').value).error) {
			fail('costo', t.errCosto);
		}
		const min = whole(f('min').value);
		const max = whole(f('max').value);
		if (min.error) {
			fail('min', t.errDias);
		}
		if (max.error) {
			fail('max', t.errDias);
		}
		if (!min.error && !max.error) {
			if ((min.value === null) !== (max.value === null)) {
				fail(min.value === null ? 'min' : 'max', t.errPlazo);
			} else if (min.value > max.value) {
				fail('max', t.errPlazoOrd);
			}
		}
		return bad;
	}

	// Un error se quita al corregir el campo.
	document.addEventListener('input', (event) => {
		const input = event.target;
		if (input.matches && input.matches('[data-ent-f]')) {
			clearError(input);
		}
	});

	// ---------- Formulario de producto ----------
	const root = document.getElementById('islabeya-ent');
	if (root) {
		const form = root.closest('form');
		const sw = document.getElementById('islabeya-ent-activo');
		const panel = document.getElementById('islabeya-ent-panel');
		const off = $('[data-ent-off]', root);
		const list = $('[data-ent-preview-list]', root);
		const zones = $$('[data-ent-zone]', root);
		const tienda = cfg.tienda;
		const typeValue = () =>
			(form.querySelector('input[name="shipping_type"]:checked') || {})
				.value;
		const provBox = (id) => $('[data-ent-prov="' + id + '"]', root);
		const level = (key) => $('[data-ent-tarifa="' + key + '"]', root);
		const tl = (kind, id) => saved((tienda[kind] || {})[id]);

		function setVisible(el, visible) {
			el.hidden = !visible;
			$$('input, select, textarea', el).forEach((input) => {
				input.disabled = !visible;
			});
		}

		const modoOf = (zone) => {
			const radio = $('[data-ent-modo]:checked', zone);
			if (radio) {
				return radio.value;
			}
			return $('[data-ent-modo-fixed]', zone) ? 'municipios' : 'cabecera';
		};
		const checkedMunis = (zone) =>
			$$('[data-ent-muni]:checked', zone).map((c) =>
				Number(c.dataset.entMuni)
			);

		function sync() {
			const rec = typeValue() === 'recogida';
			const on = rec && sw.checked;
			root.hidden = !rec;
			sw.disabled = !rec;
			off.hidden = on;
			setVisible(panel, on);
			zones.forEach((zone) => {
				const id = Number(zone.dataset.entZone);
				const active = on && provBox(id).checked;
				setVisible(zone, active);
				const municipal = active && modoOf(zone) === 'municipios';
				setVisible($('[data-ent-munis]', zone), municipal);
				$$('[data-ent-mrow]', zone).forEach((row) => {
					const cb = $(
						'[data-ent-muni="' + row.dataset.entMrow + '"]',
						zone
					);
					setVisible(row, municipal && cb.checked);
				});
			});
			if (rec) {
				hints();
				showPreview();
			}
		}

		function hints() {
			const general = read(level('pg'));
			setHint(level('pg'), resolve([['tg', saved(tienda.general)]]));
			zones.forEach((zone) => {
				if (zone.hidden) {
					return;
				}
				const id = Number(zone.dataset.entZone);
				const p = provs.get(id);
				const zt = read(level('pp:' + id));
				setHint(
					level('pp:' + id),
					resolve([
						['pg', general],
						['tm', tl('municipios', p.cabecera)],
						['tp', tl('provincias', id)],
						['tg', saved(tienda.general)],
					])
				);
				$$('[data-ent-mrow]', zone).forEach((row) => {
					if (row.hidden) {
						return;
					}
					const m = Number(row.dataset.entMrow);
					setHint(
						level('pm:' + id + ':' + m),
						resolve([
							['pp', zt],
							['pg', general],
							['tm', tl('municipios', m)],
							['tp', tl('provincias', id)],
							['tg', saved(tienda.general)],
						])
					);
				});
			});
		}

		function addLine(text, warn) {
			const item = document.createElement('li');
			item.textContent = text;
			if (warn) {
				item.className = 'islabeya-ent-preview__warn';
			}
			list.append(item);
		}

		function showPreview() {
			list.replaceChildren();
			if (!sw.checked) {
				addLine(t.previewOff);
				return;
			}
			const general = read(level('pg'));
			let any = false;
			zones.forEach((zone) => {
				if (zone.hidden) {
					return;
				}
				const id = Number(zone.dataset.entZone);
				const p = provs.get(id);
				const targets = [];
				if (p.cabecera) {
					targets.push(p.cabecera);
				}
				if (modoOf(zone) === 'municipios') {
					targets.push(...checkedMunis(zone));
				}
				if (!targets.length) {
					addLine(p.nombre + ': ' + t.previewNoCab, true);
					return;
				}
				const zt = read(level('pp:' + id));
				targets.forEach((m) => {
					any = true;
					const r = resolve([
						['pm', read(level('pm:' + id + ':' + m))],
						['pp', zt],
						['pg', general],
						['tm', tl('municipios', m)],
						['tp', tl('provincias', id)],
						['tg', saved(tienda.general)],
					]);
					const place =
						m === p.cabecera
							? fmt(t.cabecera, names.get(m)) + ', ' + p.nombre
							: names.get(m) + ', ' + p.nombre;
					addLine(
						fmt(
							t.previewRow,
							place,
							pay(r.costo),
							days(r.min, r.max)
						)
					);
				});
			});
			if (!any && !list.children.length) {
				addLine(t.previewNone);
			}
		}

		root.addEventListener('change', (event) => {
			const el = event.target;
			if (el.matches('[data-ent-prov]')) {
				const box = document.getElementById('ent-zonas-err');
				box.hidden = true;
			}
			const fieldset = el.closest('fieldset');
			if (fieldset && el.matches('[type="checkbox"], [type="radio"]')) {
				$$('.islabeya-field-error', fieldset)
					.filter((box) => box.id.endsWith('-munis-err'))
					.forEach((box) => {
						box.hidden = true;
					});
			}
			sync();
		});
		root.addEventListener('input', sync);
		$$('input[name="shipping_type"]', form).forEach((radio) =>
			radio.addEventListener('change', sync)
		);

		form.addEventListener('submit', (event) => {
			if (typeValue() !== 'recogida' || !sw.checked) {
				return;
			}
			const bad = [];
			const zonesOn = zones.filter((z) => !z.hidden);
			if (!zonesOn.length) {
				const box = document.getElementById('ent-zonas-err');
				box.textContent = t.errZonas;
				box.hidden = false;
				bad.push($('[data-ent-prov]', root));
			}
			zonesOn.forEach((zone) => {
				const p = provs.get(Number(zone.dataset.entZone));
				if (
					modoOf(zone) === 'municipios' &&
					!checkedMunis(zone).length
				) {
					const box = $('[id$="-munis-err"]', zone);
					box.textContent = p.cabecera ? t.errMunis : t.previewNoCab;
					box.hidden = false;
					bad.push($('[data-ent-muni]', zone));
				}
			});
			$$('[data-ent-tarifa]', root).forEach((box) => {
				if (!box.closest('[hidden]')) {
					bad.push(...checkTarifa(box));
				}
			});
			if (!bad.length) {
				return;
			}
			const own = !event.defaultPrevented;
			event.preventDefault();
			event.stopPropagation(); // Dokan escucha el envío en <body>: no debe seguir.
			const summary = document.getElementById('islabeya-prod-summary');
			if (summary && summary.hidden) {
				summary.textContent = t.summary;
				summary.hidden = false;
			}
			if (core) {
				core.busy(document.getElementById('publish'), false);
			}
			if (own) {
				bad[0].focus();
			}
		});

		sync();
	}

	// ---------- Ajustes de la tienda ----------
	const store = $('[data-ent-store]');
	if (store) {
		const list = $('[data-ent-rowlist]', store);
		const tpl = document.getElementById('islabeya-ent-row-tpl');
		const empty = $('[data-ent-empty]', store);
		const add = $('[data-ent-add]', store);
		const pvProv = $('[data-ent-pv-prov]', store);
		const pvMuni = $('[data-ent-pv-muni]', store);
		const out = $('[data-ent-pv-out]', store);
		const general = $('[data-ent-tarifa="tg"]', store);
		const rows = () => $$('[data-ent-row]', list);
		const place = (row) => ({
			prov: Number($('[data-ent-prov-sel]', row).value) || 0,
			muni: Number($('[data-ent-muni-sel]', row).value) || 0,
			box: $('[data-ent-tarifa]', row),
		});

		function fill(select, id, keep, first) {
			const p = provs.get(Number(id));
			const make = (value, text) => {
				const o = document.createElement('option');
				o.value = value;
				o.textContent = text;
				return o;
			};
			select.replaceChildren(
				make('0', first),
				...(p ? p.municipios : []).map((m) => make(m.id, m.nombre))
			);
			select.disabled = !p;
			select.value = keep ? String(keep) : '0';
		}

		// Tarifas vivas de la tienda: la general, las de provincia y las de municipio.
		function live() {
			const map = { prov: {}, muni: {}, general: read(general) };
			rows().forEach((row) => {
				const p = place(row);
				if (p.prov) {
					(p.muni ? map.muni : map.prov)[p.muni || p.prov] = read(
						p.box
					);
				}
			});
			return map;
		}
		const lv = (kind, id, map) =>
			map[kind][id] || { costo: null, min: null, max: null };

		function refresh() {
			empty.hidden = rows().length > 0;
			const map = live();
			setHint(general, resolve([]));
			rows().forEach((row) => {
				const p = place(row);
				const title = $('[data-ent-row-title]', row);
				title.textContent = p.prov
					? provs.get(p.prov).nombre +
						(p.muni ? ', ' + names.get(p.muni) : '')
					: t.newRow;
				setHint(
					p.box,
					resolve([
						...(p.muni ? [['tp', lv('prov', p.prov, map)]] : []),
						['tg', map.general],
					])
				);
			});
			const prov = Number(pvProv.value) || 0;
			const muni = Number(pvMuni.value) || 0;
			if (!prov) {
				out.textContent = '';
				return;
			}
			const r = resolve([
				...(muni ? [['tm', lv('muni', muni, map)]] : []),
				['tp', lv('prov', prov, map)],
				['tg', map.general],
			]);
			out.textContent = fmt(
				t.previewStore,
				provs.get(prov).nombre + (muni ? ', ' + names.get(muni) : ''),
				pay(r.costo),
				days(r.min, r.max)
			);
		}

		store.addEventListener('change', (event) => {
			const el = event.target;
			if (el.matches('[data-ent-prov-sel]')) {
				fill(
					$('[data-ent-muni-sel]', el.closest('[data-ent-row]')),
					el.value,
					0,
					t.wholeProv
				);
			}
			if (el.matches('[data-ent-pv-prov]')) {
				fill(pvMuni, el.value, 0, t.anyMuni);
			}
			if (el.matches('select[aria-invalid]')) {
				clearError(el);
			}
			refresh();
		});
		store.addEventListener('input', refresh);

		add.addEventListener('click', () => {
			const index = Number(tpl.dataset.next);
			tpl.dataset.next = String(index + 1);
			const holder = document.createElement('div');
			holder.innerHTML = tpl.innerHTML.split('__i__').join(String(index));
			const row = $('[data-ent-row]', holder);
			list.append(row);
			if (window.islaSelect) {
				window.islaSelect.init(row);
			}
			refresh();
			const first = $('.islabeya-select button', row);
			if (first) {
				first.focus();
			}
			if (core) {
				core.toast(t.rowAdded);
			}
		});

		list.addEventListener('click', (event) => {
			const button = event.target.closest('[data-ent-remove]');
			if (!button) {
				return;
			}
			const row = button.closest('[data-ent-row]');
			const next = row.nextElementSibling || row.previousElementSibling;
			row.remove();
			refresh();
			const target = next && $('.islabeya-select button', next);
			(target || add).focus();
			if (core) {
				core.toast(t.rowRemoved);
			}
		});

		// Antes del envío de Dokan (y después de la validación del tema): si algo no es válido no se envía nada.
		document.addEventListener(
			'submit',
			(event) => {
				if (
					!event.target.matches ||
					!event.target.matches('#store-form')
				) {
					return;
				}
				const bad = [];
				const seen = new Set();
				$$('.islabeya-ent-store [aria-invalid]').forEach(clearError);
				bad.push(...checkTarifa(general));
				rows().forEach((row) => {
					const p = place(row);
					const f = (key) => $('[data-ent-f="' + key + '"]', p.box);
					const blank =
						!p.prov &&
						!f('costo').value.trim() &&
						!f('min').value.trim() &&
						!f('max').value.trim();
					if (blank) {
						return;
					}
					const sel = $('[data-ent-prov-sel]', row);
					if (!p.prov) {
						showError(sel, t.errLugar);
						bad.push(sel);
						return;
					}
					const key = p.muni ? 'm' + p.muni : 'p' + p.prov;
					if (seen.has(key)) {
						showError(sel, t.errDup);
						bad.push(sel);
					}
					seen.add(key);
					const found = checkTarifa(p.box);
					bad.push(...found);
					if (
						!found.length &&
						!f('costo').value.trim() &&
						!f('min').value.trim() &&
						!f('max').value.trim()
					) {
						showError(f('costo'), t.errVacia);
						bad.push(f('costo'));
					}
				});
				if (!bad.length) {
					return;
				}
				event.preventDefault();
				event.stopImmediatePropagation();
				focusTarget(bad[0]).focus();
			},
			true
		);

		refresh();
	}
})();
