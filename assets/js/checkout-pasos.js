/**
 * CHECKOUT IslaBeya: tres pasos (T045). Dependencias: jQuery, wc-checkout, islabeyaCore.
 *
 * Sin JS los pasos se ven abiertos y el formulario se envía entero (Art. VII). Con JS:
 * - Pasos: uno activo; los hechos se pliegan a una línea de resumen con «Editar»; los pendientes, solo el título.
 * - «Continuar» valida el paso en el servidor (islabeya_checkout_validate_step, Art. III) y avanza o muestra la
 *   alerta agrupada con enlaces a los campos y el mensaje junto a cada uno.
 * - «Confirmar pedido» solo se activa en el último paso; Intro en un campo equivale a «Continuar».
 * - Si el envío final falla (checkout_error), se vuelve al paso del primer error (RF-040.CA1).
 * - Cupón del resumen por AJAX, «Ver tu pedido» plegado en móvil, municipios según la provincia.
 */

/* global islabeyaCheckoutPasos */

(function ($) {
	'use strict';

	const cfg = islabeyaCheckoutPasos;
	const T = cfg.i18n;
	const STEP = '.islabeya-checkout-step';
	const ENTREGA_BODY =
		'.islabeya-checkout-step--shipping .islabeya-checkout-step__body';

	const form = () => document.querySelector('form.checkout');
	const pasos = () => Array.from(document.querySelectorAll(STEP));
	const total = () => pasos().length;
	const valor = (id) => (document.getElementById(id)?.value || '').trim();
	const sinMovimiento = () =>
		window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const modoEntrega = () =>
		form()?.querySelector('input[name="islabeya_step2_mode"]')?.value ||
		'none';

	/* ---------- Resumen de un paso hecho ---------- */
	function telefono() {
		const prefijo = document.getElementById('billing_phone_country');
		const numero = valor('billing_phone');
		const dial =
			prefijo?.selectedOptions[0]?.textContent.match(/\+\d+/)?.[0] || '';
		return numero.startsWith('+') ? numero : `${dial} ${numero}`.trim();
	}

	function textoResumen(paso) {
		let partes = [];
		if (paso.classList.contains('islabeya-checkout-step--billing')) {
			partes = [
				`${valor('billing_first_name')} ${valor('billing_last_name')}`,
				valor('billing_email'),
				telefono(),
			];
		} else if (
			paso.classList.contains('islabeya-checkout-step--shipping')
		) {
			const modo = modoEntrega();
			if (modo === 'reduced' || modo === 'optional') {
				partes = [T.pickup, valor('shipping_state')];
			} else if (modo === 'cabecera') {
				partes = [T.cabecera.replace('%s', valor('shipping_state'))];
			} else {
				partes = [
					valor('shipping_state'),
					valor('shipping_city'),
					valor('shipping_address_1'),
				];
			}
		}
		return partes.filter((p) => p.trim()).join(' · ');
	}

	function pintarResumen(paso, hecho) {
		if (paso.classList.contains('islabeya-checkout-step--payment')) {
			return;
		}
		const n = paso.dataset.step;
		let resumen = paso.querySelector('.islabeya-checkout-step__summary');
		if (!resumen) {
			resumen = document.createElement('div');
			resumen.className = 'islabeya-checkout-step__summary';
			resumen.append(document.createElement('p'));
			const editar = document.createElement('button');
			editar.type = 'button';
			editar.className =
				'islabeya-link-button islabeya-checkout-step__edit';
			editar.textContent = 'Editar';
			resumen.append(editar);
			paso.querySelector('.islabeya-checkout-step__body').before(resumen);
		}
		const editar = resumen.querySelector('button');
		const titulo = paso
			.querySelector('.islabeya-checkout-step__title')
			.textContent.trim();
		resumen.hidden = !hecho;
		resumen.firstChild.textContent = textoResumen(paso);
		editar.dataset.step = n;
		editar.setAttribute('aria-expanded', 'false');
		editar.setAttribute('aria-controls', `islabeya-step-${n}-body`);
		editar.setAttribute(
			'aria-label',
			T.edit.replace(
				'%s',
				titulo.charAt(0).toLowerCase() + titulo.slice(1)
			)
		);
	}

	/* ---------- Estado de los pasos ---------- */
	const Pasos = {
		actual: 1,

		pintar() {
			pasos().forEach((paso) => {
				const n = Number(paso.dataset.step);
				const hecho = n < this.actual;
				paso.classList.toggle('is-active', n === this.actual);
				paso.classList.toggle('is-completed', hecho);
				paso.classList.toggle('is-pending', n > this.actual);
				paso.querySelector('.islabeya-checkout-step__body').id =
					`islabeya-step-${n}-body`;
				pintarResumen(paso, hecho);
			});
			// Barra de pasos: el actual con aria-current; los completados son enlaces; los pendientes, no.
			document
				.querySelectorAll('.islabeya-checkout-stepper__link')
				.forEach((enlace) => {
					const n = Number(enlace.dataset.step);
					const item = enlace.closest('li');
					item.classList.toggle('is-current', n === this.actual);
					item.classList.toggle('is-done', n < this.actual);
					if (n === this.actual) {
						enlace.setAttribute('aria-current', 'step');
					} else {
						enlace.removeAttribute('aria-current');
					}
					if (n < this.actual) {
						enlace.removeAttribute('aria-disabled');
						enlace.setAttribute(
							'aria-label',
							// El nombre incluye el número visible (WCAG 2.5.3, axe label-content-name-mismatch).
							T.goStep.replace(
								'%s',
								`${n} ${enlace
									.querySelector(
										'.islabeya-checkout-stepper__text'
									)
									.textContent.trim()}`
							)
						);
					} else {
						enlace.setAttribute('aria-disabled', 'true');
						enlace.removeAttribute('aria-label');
					}
				});
			Envio.pintarBoton();
		},

		/**
		 * @param {number}  n     Paso al que ir.
		 * @param {boolean} mover Anunciar el paso, llevar el foco y la vista a su encabezado.
		 */
		ir(n, mover) {
			this.actual = Math.min(Math.max(n, 1), total());
			this.pintar();
			if (!mover) {
				return;
			}
			const paso = document.querySelector(`${STEP}.is-active`);
			const titulo = paso.querySelector('.islabeya-checkout-step__title');
			titulo.tabIndex = -1;
			titulo.focus({ preventScroll: true });
			paso.scrollIntoView({
				behavior: sinMovimiento() ? 'auto' : 'smooth',
				block: 'start',
			});
			const anuncio = document.getElementById(
				'islabeya-checkout-anuncio'
			);
			anuncio.textContent = '';
			setTimeout(() => {
				anuncio.textContent = T.step
					.replace('%1$s', this.actual)
					.replace('%2$s', total())
					.replace('%3$s', titulo.textContent.trim());
			}, 50);
		},

		botonContinuar() {
			return document.querySelector(
				`${STEP}.is-active .islabeya-checkout-btn--next`
			);
		},
	};

	/* ---------- Alerta agrupada y mensajes junto a cada campo ---------- */
	const Errores = {
		alerta: () => document.getElementById('islabeya-checkout-alert'),

		/**
		 * Campo del error por su id (el que da el servidor).
		 *
		 * @param {string} id Id del campo.
		 * @return {Element|null} Campo.
		 */
		campo(id) {
			return (id && document.getElementById(id)) || null;
		},

		limpiar() {
			const alerta = this.alerta();
			alerta.hidden = true;
			alerta.querySelector('ul').replaceChildren();
			document
				.querySelectorAll('.islabeya-field-error')
				.forEach((mensaje) => mensaje.remove());
			document
				.querySelectorAll('form.checkout [aria-invalid="true"]')
				.forEach((campo) => this.quitarMarca(campo));
		},

		quitarMarca(campo) {
			campo.removeAttribute('aria-invalid');
			const id = `${campo.id}-error`;
			const ids = (campo.getAttribute('aria-describedby') || '')
				.split(' ')
				.filter((d) => d && d !== id);
			if (ids.length) {
				campo.setAttribute('aria-describedby', ids.join(' '));
			} else {
				campo.removeAttribute('aria-describedby');
			}
			campo.closest('.form-row')?.classList.remove('woocommerce-invalid');
		},

		/**
		 * Quita el error de un campo en cuanto se corrige (mensaje, marca y entrada de la alerta).
		 *
		 * @param {Element} campo Campo corregido.
		 */
		corregir(campo) {
			document.getElementById(`${campo.id}-error`)?.remove();
			this.quitarMarca(campo);
			const alerta = this.alerta();
			alerta
				.querySelector(`a[href="#${campo.id}"]`)
				?.closest('li')
				.remove();
			alerta.hidden = !alerta.querySelector('li');
		},

		/**
		 * @param {Array} errores Lista de { field, message }.
		 * @return {Element[]} Campos con error en el orden del documento.
		 */
		mostrar(errores) {
			this.limpiar();
			const lista = this.alerta().querySelector('ul');
			const campos = [];
			errores.forEach((e) => {
				const campo = this.campo(e.field);
				const li = document.createElement('li');
				if (campo) {
					const enlace = document.createElement('a');
					enlace.href = `#${campo.id}`;
					enlace.textContent = e.message;
					li.append(enlace);
					this.marcar(campo, e.message);
					campos.push(campo);
				} else {
					li.textContent = e.message;
				}
				lista.append(li);
			});
			this.alerta().hidden = false;
			return campos.sort((a, b) =>
				a.compareDocumentPosition(b) ===
				Node.DOCUMENT_POSITION_FOLLOWING
					? -1
					: 1
			);
		},

		marcar(campo, texto) {
			const fila = campo.closest('.form-row');
			if (!fila || document.getElementById(`${campo.id}-error`)) {
				return;
			}
			const mensaje = document
				.getElementById('islabeya-field-error-tpl')
				.content.firstElementChild.cloneNode(true);
			mensaje.id = `${campo.id}-error`;
			mensaje.lastElementChild.textContent = texto;
			fila.append(mensaje);
			fila.classList.add('woocommerce-invalid');
			campo.setAttribute('aria-invalid', 'true');
			campo.setAttribute(
				'aria-describedby',
				`${campo.getAttribute('aria-describedby') || ''} ${mensaje.id}`.trim()
			);
		},

		/**
		 * Foco al primer campo con error (o a la alerta si no hay campo) con la vista centrada.
		 *
		 * @param {Element[]} campos Campos con error.
		 */
		enfocar(campos) {
			const destino = campos[0] || this.alerta();
			if (destino === this.alerta()) {
				destino.tabIndex = -1;
			}
			destino.focus({ preventScroll: true });
			destino.scrollIntoView({
				behavior: sinMovimiento() ? 'auto' : 'smooth',
				block: 'center',
			});
		},
	};

	/* ---------- Validación en vivo al salir de un campo ---------- */
	/**
	 * Obligatorio, correo y carnet al salir del campo (el servidor sigue siendo la fuente al «Continuar»).
	 * Mensajes específicos para país, provincia y municipio; el error queda asociado con aria-describedby.
	 *
	 * @param {Element} campo Campo que pierde el foco.
	 */
	function validarCampo(campo) {
		const fila = campo.closest?.('.form-row');
		if (
			!fila ||
			!campo.name ||
			campo.disabled ||
			campo.hidden ||
			fila.hidden ||
			!fila.closest(STEP) ||
			!fila.offsetParent ||
			campo.matches('[type="hidden"], [type="checkbox"], [type="radio"]')
		) {
			return;
		}
		const texto = campo.value.trim();
		const parte = campo.name.replace(/^(billing|shipping)_/, '');
		const etiqueta = fila.querySelector('label');
		const nombre = etiqueta
			? Array.from(etiqueta.childNodes)
					.filter((n) => n.nodeType === 3)
					.map((n) => n.textContent)
					.join('')
					.replace(/\u00a0/g, ' ')
					.trim()
			: campo.name;
		let mensaje = '';
		if (!texto && fila.classList.contains('validate-required')) {
			if (parte === 'city' && campo.tagName === 'INPUT') {
				mensaje = T.req.cityText;
			} else if (['country', 'state', 'city'].includes(parte)) {
				mensaje = T.req[parte];
			} else {
				mensaje = (
					campo.tagName === 'SELECT' ? T.req.select : T.req.generic
				).replace('%s', nombre);
			}
		} else if (
			texto &&
			fila.classList.contains('validate-email') &&
			!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(texto)
		) {
			mensaje = T.invalidEmail;
		} else if (
			texto &&
			/identity_card$/.test(campo.name) &&
			!/^\d{11}$/.test(texto)
		) {
			mensaje = T.identity;
		}
		if (mensaje) {
			Errores.marcar(campo, mensaje);
		} else if (document.getElementById(`${campo.id}-error`)) {
			Errores.corregir(campo);
		}
	}

	/* ---------- Validación del paso en el servidor ---------- */
	async function validarEnServidor(paso) {
		const datos = new FormData(form());
		datos.set('action', 'islabeya_checkout_validate_step');
		datos.set('nonce', cfg.stepNonce);
		datos.set('step', String(paso));
		const respuesta = await fetch(cfg.ajaxUrl, {
			method: 'POST',
			body: datos,
			credentials: 'same-origin',
		});
		const json = await respuesta.json().catch(() => null);
		if (!json || (!json.ok && !json.errors?.length)) {
			throw new Error(json?.message || T.netError);
		}
		return json;
	}

	async function continuar(reintento) {
		const boton = Pasos.botonContinuar();
		const n = Pasos.actual;
		if (!boton || n >= total()) {
			return;
		}
		window.islabeyaCore.busy(boton, true);
		try {
			const res = await validarEnServidor(n);
			if (!res.ok) {
				Errores.enfocar(Errores.mostrar(res.errors));
				return;
			}
			// La provincia cambió el modo y el paso Entrega aún no se ha rehecho: se pide y se vuelve a intentar.
			if (
				!reintento &&
				modoEntrega() !== 'none' &&
				res.mode !== 'none' &&
				res.mode !== modoEntrega()
			) {
				$(document.body).one('updated_checkout', () => continuar(true));
				$(document.body).trigger('update_checkout');
				return;
			}
			Errores.limpiar();
			Pasos.ir(n + 1, true);
		} catch (error) {
			Errores.enfocar(
				Errores.mostrar([
					{ field: '', message: error.message || T.netError },
				])
			);
		} finally {
			window.islabeyaCore.busy(boton, false);
		}
	}

	/* ---------- Envío final ---------- */
	const Envio = {
		/** «Confirmar pedido» solo en el último paso (el botón se rehace con cada recálculo). */
		pintarBoton() {
			const boton = document.getElementById('place_order');
			if (!boton) {
				return;
			}
			const activo = Pasos.actual === total();
			boton.disabled = !activo;
			if (activo) {
				boton.removeAttribute('aria-disabled');
			} else {
				boton.setAttribute('aria-disabled', 'true');
			}
		},

		/** WooCommerce devolvió errores: se recogen en la alerta y se vuelve al paso del primero. */
		errorDelServidor() {
			const grupo = $('.woocommerce-NoticeGroup-checkout');
			let errores = grupo
				.find('li')
				.map((i, li) => ({
					field: li.dataset.id || '',
					message: li.textContent.trim(),
				}))
				.get();
			if (!errores.length) {
				errores = [
					{ field: '', message: grupo.text().trim() || T.payError },
				];
			}
			grupo.remove();
			const campos = Errores.mostrar(errores);
			const paso = campos.length
				? campos[0].closest(STEP)
				: pasos()[total() - 1];
			Pasos.ir(Number(paso.dataset.step), false);
			Errores.enfocar(campos);
		},
	};

	/* ---------- Entrega: se rehace si la provincia cambia el modo; los valores escritos se conservan ---------- */
	const Entrega = {
		cuerpo: null,
		valores: {},

		guardar() {
			this.cuerpo = document.querySelector(ENTREGA_BODY);
			this.valores = {};
			this.cuerpo
				?.querySelectorAll(
					'input[name]:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]), select[name]'
				)
				.forEach((c) => (this.valores[c.name] = c.value));
		},

		restaurar() {
			const cuerpo = document.querySelector(ENTREGA_BODY);
			if (!cuerpo || cuerpo === this.cuerpo) {
				return;
			}
			cuerpo
				.querySelectorAll(
					'input[name]:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]), select[name]'
				)
				.forEach((c) => {
					const carnet = /identity_card$/.test(c.name);
					const v =
						this.valores[c.name] ??
						(carnet
							? (this.valores.shipping_identity_card ??
								this.valores.billing_identity_card)
							: undefined);
					if (v !== undefined) {
						c.value = v;
					}
				});
		},
	};

	/**
	 * País → provincia → municipio (facturación y entrega), con los datos del tema (JSON #islabeya-geo) y el
	 * selector único (isla-select.js): no depende de WooCommerce ni de su caché.
	 * - Cuba: provincias de la taxonomía; el municipio es un select hijo de la provincia (bloqueado hasta elegirla).
	 * - Otro país (solo facturación): provincias = estados de WooCommerce; sin estados el campo no aplica y se oculta.
	 *   La ciudad pasa a ser texto (no hay municipios fuera de Cuba). Los dos controles de la ciudad comparten
	 *   nombre; solo el activo se envía y lleva el id (el otro, `_alt`).
	 */
	const geo = JSON.parse(
		document.getElementById('islabeya-geo')?.textContent ||
			'{"cuba":[],"states":{}}'
	);

	function cambiarOpciones(select, pares) {
		const elegido = select.value;
		const vacio = select.options[0]?.textContent || '';
		select.replaceChildren(
			new Option(vacio, ''),
			...pares.map(([v, texto]) => new Option(texto, v))
		);
		select.value = pares.some(([v]) => v === elegido) ? elegido : '';
	}

	function activarControl(activo, inactivo, id) {
		inactivo.id = `${id}_alt`;
		activo.id = id;
		activo.disabled = false;
		inactivo.disabled = true;
	}

	function aplicarPais(prefijo) {
		const pais = document.getElementById(`${prefijo}_country`);
		const estado = document.getElementById(`${prefijo}_state`);
		if (!pais || !estado) {
			return;
		}
		const codigo = pais.value || 'CU';
		const cuba = codigo === 'CU';
		const lista = cuba
			? geo.cuba.map((n) => [n, n])
			: geo.states[codigo] || [];
		if (estado.dataset.pais !== codigo) {
			estado.dataset.pais = codigo;
			cambiarOpciones(estado, lista);
		}
		estado.disabled = !lista.length;
		estado.closest('.form-row').hidden = !lista.length;

		const base = `${prefijo}_city`;
		const select = document.querySelector(
			`select[data-isla-geo="city"][name="${base}"]`
		);
		const texto = document.querySelector(
			`input[data-isla-geo="city-text"][name="${base}"]`
		);
		if (!select || !texto) {
			return;
		}
		const caja = select.closest('.islabeya-select');
		activarControl(cuba ? select : texto, cuba ? texto : select, base);
		caja.hidden = !cuba;
		texto.hidden = cuba;
		if (cuba) {
			select.islaSelect?.sync();
		}
		const fila = select.closest('.form-row');
		const etiqueta = fila.querySelector('label');
		etiqueta.htmlFor = cuba
			? select.islaSelect?.button.id || select.id
			: texto.id;
		const nodo = Array.from(etiqueta.childNodes).find(
			(n) => n.nodeType === 3
		);
		if (nodo) {
			nodo.textContent = nodo.textContent.replace(
				/Municipio|Ciudad/,
				cuba ? T.municipality : T.town
			);
		}
	}

	function aplicarGeo() {
		window.islaSelect.init();
		['billing', 'shipping'].forEach(aplicarPais);
	}
	/** «Ver tu pedido»: en móvil la lista empieza plegada; en escritorio siempre abierta (sin JS, abierta). */
	function iniciarPedido() {
		const $details = $('.islabeya-checkout-products__details');
		const media = window.matchMedia('(max-width: 699px)');
		const ajustar = () => $details.prop('open', !media.matches);
		ajustar();
		media.addEventListener('change', ajustar);
	}

	/**
	 * Plazo de entrega con el reloj del navegador (RF-021.CA3): el servidor pinta una primera versión con sus días
	 * (data-min / data-max) y aquí se rehace con la fecha de hoy de la persona.
	 */
	function pintarPlazos() {
		const formato = window.islabeyaCheckoutPasos?.i18n?.eta;
		const fecha = new Intl.DateTimeFormat(
			document.documentElement.lang || 'es',
			{ day: 'numeric', month: 'short' }
		);
		document
			.querySelectorAll(
				'.islabeya-checkout-products__eta, .islabeya-entrega__eta[data-min]'
			)
			.forEach((el) => {
				const dia = (n) => {
					const d = new Date();
					d.setDate(d.getDate() + Number(n));
					return fecha.format(d).replace(/\./g, '');
				};
				if (formato && el.dataset.min) {
					el.querySelector('span').textContent = formato
						.replace('%1$s', dia(el.dataset.min))
						.replace('%2$s', dia(el.dataset.max));
				}
			});
	}

	/**
	 * Elección por producto (radios dentro del fragmento de entrega): el recálculo rehace el bloque entero, así que el
	 * foco vuelve al mismo radio y, si cambió cómo se recibe el pedido, se anuncia a lectores de pantalla.
	 */
	const Formas = {
		foco: null,
		resumen: '',

		guardar() {
			const activo = form()?.ownerDocument.activeElement;
			this.foco = activo?.matches?.('.islabeya-entrega-eleccion input')
				? { nombre: activo.name, valor: activo.value }
				: null;
			this.resumen =
				document.querySelector('.islabeya-entrega-paso')?.dataset
					.resumen || '';
		},

		restaurar() {
			if (this.foco) {
				const radios = document.getElementsByName(this.foco.nombre);
				Array.from(radios)
					.find((r) => r.value === this.foco.valor)
					?.focus({ preventScroll: true });
				this.foco = null;
			}
			const ahora =
				document.querySelector('.islabeya-entrega-paso')?.dataset
					.resumen || '';
			if (ahora && ahora !== this.resumen) {
				const anuncio = document.getElementById(
					'islabeya-checkout-anuncio'
				);
				anuncio.textContent = '';
				setTimeout(() => (anuncio.textContent = ahora), 50);
			}
		},
	};

	/**
	 * Si al quitar productos el paso 2 aparece o desaparece (modo none), la página se recarga conservando lo escrito.
	 */
	const BORRADOR = 'islabeyaCheckoutBorrador';
	function guardarBorrador() {
		const v = {};
		form()
			?.querySelectorAll(
				'input[name]:not([type="hidden"]):not([type="checkbox"]):not(:disabled), select[name]:not(:disabled)'
			)
			.forEach((c) => {
				// El carnet es un dato personal sensible: nunca se guarda en el navegador (se vuelve a escribir).
				if (!/identity_card$/.test(c.name)) {
					v[c.name] = c.value;
				}
			});
		try {
			sessionStorage.setItem(BORRADOR, JSON.stringify(v));
		} catch {
			/* sin almacenamiento: se pierde lo escrito, pero el pedido sigue bien */
		}
	}

	function restaurarBorrador() {
		try {
			const v = JSON.parse(sessionStorage.getItem(BORRADOR) || 'null');
			sessionStorage.removeItem(BORRADOR);
			// El país va primero: cambia las provincias y la ciudad antes de devolver el resto.
			Object.entries(v || {}).forEach(([nombre, texto]) => {
				const pais = /_country$/.test(nombre)
					? form().querySelector(`[name="${nombre}"]:not(:disabled)`)
					: null;
				if (pais) {
					pais.value = texto;
					aplicarGeo();
				}
			});
			Object.entries(v || {}).forEach(([nombre, texto]) => {
				// El carnet pasa del paso 2 al 1 (o al revés) con el modo.
				const c =
					form().querySelector(`[name="${nombre}"]:not(:disabled)`) ||
					(/identity_card$/.test(nombre)
						? form().elements.billing_identity_card
						: null);
				if (c && !c.value) {
					c.value = texto;
				}
			});
		} catch {
			/* sin borrador */
		}
	}

	function modoCambiado() {
		const modo = document.querySelector('.islabeya-checkout-products__list')
			?.dataset.mode;
		return (
			modo !== undefined &&
			!!document.querySelector('.islabeya-checkout-step--shipping') !==
				(modo !== 'none')
		);
	}

	/** Cupón en la columna derecha (AJAX). */
	function iniciarCupon() {
		$(document).on('click', '.islabeya-coupon-btn', function (e) {
			e.preventDefault();
			const $btn = $(this);
			const $caja = $btn.closest('.islabeya-checkout-coupon');
			const $input = $caja.find('.islabeya-coupon-input');
			const $msg = $caja.find('.islabeya-checkout-coupon__mensaje');
			const codigo = $input.val().trim();

			if (!codigo) {
				$msg.text('Introduce un código de cupón.')
					.removeClass('is-success')
					.addClass('is-error');
				return;
			}

			window.islabeyaCore.busy($btn[0], true);

			$.ajax({
				type: 'POST',
				url: window.wc_checkout_params.wc_ajax_url
					.toString()
					.replace('%%endpoint%%', 'apply_coupon'),
				data: {
					coupon_code: codigo,
					security: cfg.applyCouponNonce,
				},
				success(response) {
					if (
						response &&
						response.indexOf('woocommerce-error') === -1
					) {
						$msg.text('¡Cupón aplicado!')
							.removeClass('is-error')
							.addClass('is-success');
						$input.val('');
					} else {
						let errorMsg = 'El cupón no es válido.';
						const match = response.match(
							/<li[^>]*>([\s\S]*?)<\/li>/
						);
						if (match) {
							errorMsg = $(match[0]).text();
						}
						$msg.text(errorMsg)
							.removeClass('is-success')
							.addClass('is-error');
					}
					$(document.body).trigger('update_checkout');
				},
				error() {
					$msg.text('Error de conexión. Intenta de nuevo.')
						.removeClass('is-success')
						.addClass('is-error');
				},
				complete() {
					window.islabeyaCore.busy($btn[0], false);
				},
			});
		});

		// Cupones aplicados: la × lo quita por AJAX con el nonce de WooCommerce y se recalcula el pedido.
		$(document).on(
			'click',
			'.islabeya-checkout-coupon__remove',
			function (e) {
				e.preventDefault();
				const $enlace = $(this);
				const anuncio = document.getElementById(
					'islabeya-checkout-anuncio'
				);
				window.islabeyaCore.busy($enlace[0], true);
				$.ajax({
					type: 'POST',
					url: window.wc_checkout_params.wc_ajax_url
						.toString()
						.replace('%%endpoint%%', 'remove_coupon'),
					data: {
						coupon: $enlace.data('coupon'),
						security: cfg.removeCouponNonce,
					},
					success() {
						$(document.body).trigger('update_checkout');
						$(document.body).one('updated_checkout', () => {
							anuncio.textContent = T.couponRemoved;
						});
					},
					error() {
						window.islabeyaCore.busy($enlace[0], false);
						anuncio.textContent = T.couponRemoveError;
					},
				});
			}
		);

		$(document).on('keydown', '.islabeya-coupon-input', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				$(this)
					.closest('.islabeya-checkout-coupon')
					.find('.islabeya-coupon-btn')
					.trigger('click');
			}
		});
	}

	/**
	 * WooCommerce solo usa #shipping_* en update_checkout si #ship-to-different-address está marcado; sin eso
	 * s_country toma el valor de billing_country y falla la zona de envío.
	 */
	function forzarEnvioACuba() {
		if (
			!$('#shipping_country').length &&
			!$('.woocommerce-shipping-fields__field-wrapper').length
		) {
			return;
		}
		const $form = $('form.checkout');
		let $wrap = $('#ship-to-different-address');
		if (!$wrap.length) {
			$wrap = $(
				'<div id="ship-to-different-address" class="islabeya-ship-to-different" aria-hidden="true"></div>'
			);
			$form.prepend($wrap);
		}
		let $checkbox = $wrap.find('input[name="ship_to_different_address"]');
		if (!$checkbox.length) {
			$checkbox = $(
				'<input type="checkbox" name="ship_to_different_address" value="1" id="ship-to-different-address-checkbox" />'
			);
			$wrap.append($checkbox);
		}
		$checkbox.prop('checked', true).attr('checked', 'checked');
		const $pais = $('#shipping_country');
		if ($pais.length && $pais.val() !== 'CU') {
			$pais.val('CU');
		}
	}

	/* ---------- Pago (T046) ---------- */
	/**
	 * Estilos del Card Input de MONEI (V-201): su iframe no hereda el CSS, así que el plugin lee
	 * `wc_monei_params.cardInputStyle` cada vez que monta el componente. Se rellena con los tokens del tema
	 * (fuente, tamaño, color, borde, radio y alto de los campos) sin tocar el plugin. Sin MONEI no hace nada.
	 * El tema no ve nunca los datos de tarjeta: viven en el iframe de MONEI (DV-02).
	 */
	function estilosMonei() {
		const params = window.wc_monei_params;
		if (!params) {
			return;
		}
		const css = getComputedStyle(document.documentElement);
		const t = (nombre) =>
			css.getPropertyValue('--islabeya-' + nombre).trim();
		const fuente = t('font-body');
		params.cardInputStyle = {
			...params.cardInputStyle,
			base: {
				height: t('control-height'),
				padding: '0 14px',
				fontFamily: fuente,
				fontSize: '15px',
				color: t('color-text'),
				border: '1.5px solid ' + t('color-field-border'),
				borderRadius: t('radius-md'),
			},
			input: {
				background: 'none',
				fontFamily: fuente,
				fontSize: '15px',
				color: t('color-text'),
			},
			invalid: {
				color: t('color-error'),
				border: '1.5px solid ' + t('color-error'),
			},
		};
	}

	/** «Confirmar pedido» ocupado mientras viaja el pedido; si el servidor no lo acepta se libera (con éxito se redirige). */
	function ocuparAlConfirmar() {
		const esPedido = (opciones) =>
			/wc-ajax=checkout/.test(opciones.url || '');
		$(document)
			.on('ajaxSend', (e, xhr, opciones) => {
				if (esPedido(opciones)) {
					window.islabeyaCore.busy(
						document.getElementById('place_order'),
						true
					);
				}
			})
			.on('ajaxComplete', (e, xhr, opciones) => {
				if (
					esPedido(opciones) &&
					xhr.responseJSON?.result !== 'success'
				) {
					window.islabeyaCore.busy(
						document.getElementById('place_order'),
						false
					);
				}
			});
	}

	/* ---------- Arranque ---------- */
	function iniciar() {
		const formulario = form();
		if (!formulario) {
			return;
		}
		// El servidor es la fuente de la validación (Art. III): required y type=email quedan como ayuda del navegador.
		formulario.noValidate = true;
		estilosMonei();
		ocuparAlConfirmar();

		formulario.addEventListener('click', (e) => {
			// Barra de pasos: solo se vuelve a pasos ya completados (nunca se salta hacia delante).
			const enlace = e.target.closest('.islabeya-checkout-stepper__link');
			if (enlace) {
				e.preventDefault();
				const n = Number(enlace.dataset.step);
				if (n < Pasos.actual) {
					Errores.limpiar();
					Pasos.ir(n, true);
				}
				return;
			}
			const boton = e.target.closest('button');
			if (!boton) {
				return;
			}
			if (boton.matches('.islabeya-checkout-btn--next')) {
				e.preventDefault();
				continuar(false);
			} else if (boton.matches('.islabeya-checkout-btn--back')) {
				e.preventDefault();
				Errores.limpiar();
				Pasos.ir(Pasos.actual - 1, true);
			} else if (boton.matches('.islabeya-checkout-step__edit')) {
				e.preventDefault();
				Errores.limpiar();
				Pasos.ir(Number(boton.dataset.step), true);
			}
		});

		// Intro en un campo de los pasos anteriores equivale a «Continuar».
		formulario.addEventListener('keydown', (e) => {
			if (
				e.key === 'Enter' &&
				!e.isComposing &&
				e.target.form === formulario &&
				e.target.matches(
					'input:not([type="submit"], [type="button"], [type="checkbox"], [type="radio"]), select'
				) &&
				Pasos.actual < total()
			) {
				e.preventDefault();
				continuar(false);
			}
		});

		// Sin llegar al último paso no se envía el pedido (antes que los manejadores de WooCommerce).
		document.addEventListener(
			'submit',
			(e) => {
				if (e.target === formulario && Pasos.actual < total()) {
					e.preventDefault();
					e.stopImmediatePropagation();
				}
			},
			true
		);

		const corregir = (e) => {
			if (document.getElementById(`${e.target.id}-error`)) {
				Errores.corregir(e.target);
			}
		};
		formulario.addEventListener('input', corregir);
		formulario.addEventListener('change', corregir);

		// País → provincia → municipio: se escucha el cambio del propio selector, no eventos de WooCommerce.
		formulario.addEventListener('change', (e) => {
			if (e.target.matches('select[data-isla-geo="country"]')) {
				aplicarGeo();
			}
		});

		// Con el puntero pulsado el mensaje de error no se inserta hasta soltarlo: si el blur lo pintara en mitad de
		// un clic, el diseño se desplazaría y el botón pulsado (p. ej. «Continuar») dejaría de estar bajo el puntero.
		let pulsando = false;
		const pendientes = new Set();
		document.addEventListener('mousedown', () => (pulsando = true), true);
		document.addEventListener(
			'mouseup',
			() =>
				// El clic se despacha justo tras mouseup: el temporizador corre ya con el clic atendido.
				setTimeout(() => {
					pulsando = false;
					pendientes.forEach(validarCampo);
					pendientes.clear();
				}),
			true
		);

		// Validación en vivo al salir del campo, con el mensaje asociado al campo.
		formulario.addEventListener('focusout', (e) => {
			const caja = e.target.closest('.islabeya-select');
			if (
				caja &&
				(caja.classList.contains('is-open') ||
					(e.relatedTarget && caja.contains(e.relatedTarget)))
			) {
				return; // el foco sigue dentro del selector (disparador, cuadro de búsqueda o lista)
			}
			const campo = caja ? caja.querySelector('select') : e.target;
			if (pulsando) {
				pendientes.add(campo);
			} else {
				validarCampo(campo);
			}
		});

		Errores.alerta().addEventListener('click', (e) => {
			const enlace = e.target.closest('a[href^="#"]');
			if (!enlace) {
				return;
			}
			e.preventDefault();
			const campo = document.getElementById(enlace.hash.slice(1));
			if (campo) {
				Errores.enfocar([campo]);
			}
		});

		$(document.body)
			.on('checkout_place_order', () => {
				Errores.limpiar();
				try {
					sessionStorage.removeItem(BORRADOR);
				} catch {
					/* sin almacenamiento */
				}
			})
			.on('checkout_error', () => Envio.errorDelServidor())
			.on('update_checkout', () => {
				Entrega.guardar();
				Formas.guardar();
				// El cupón se vuelve a pintar con cada recálculo: se recuerda si estaba abierto y lo escrito.
				const $c = $('.islabeya-checkout-coupon');
				Entrega.cupon = {
					abierto: $c.find('details').prop('open'),
					codigo: $c.find('.islabeya-coupon-input').val(),
				};
				forzarEnvioACuba();
			})
			.on('updated_checkout', () => {
				if (Entrega.cupon) {
					const $c = $('.islabeya-checkout-coupon');
					$c.find('details').prop('open', Entrega.cupon.abierto);
					$c.find('.islabeya-coupon-input').val(Entrega.cupon.codigo);
				}
				if (modoCambiado()) {
					guardarBorrador();
					window.location.reload();
					return;
				}
				window.islaSelect.init();
				Entrega.restaurar();
				Formas.restaurar();
				pintarPlazos();
				aplicarGeo();
				Pasos.ir(Math.min(Pasos.actual, total()), false);
				setTimeout(forzarEnvioACuba, 200);
			});

		aplicarGeo();
		restaurarBorrador();
		aplicarGeo();
		pintarPlazos();
		iniciarPedido();
		iniciarCupon();
		forzarEnvioACuba();
		Entrega.guardar();
		Formas.guardar();
		Pasos.ir(1, false);
	}

	$(iniciar);
})(jQuery);
