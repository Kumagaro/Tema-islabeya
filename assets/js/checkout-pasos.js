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
			partes =
				modoEntrega() === 'reduced'
					? [T.pickup, valor('shipping_state')]
					: [
							valor('shipping_state'),
							valor('shipping_city'),
							valor('shipping_address_1'),
						];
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
		 * Campo del error; la provincia/municipio no válidos llegan como shipping_state_select.
		 *
		 * @param {string} id Id del campo que da el servidor.
		 * @return {Element|null} Campo.
		 */
		campo(id) {
			return (
				(id &&
					(document.getElementById(id) ||
						(id === 'shipping_state_select' &&
							(document.getElementById('shipping_city') ||
								document.getElementById('shipping_state'))))) ||
				null
			);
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
					'input[name]:not([type="hidden"]), select[name]'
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
					'input[name]:not([type="hidden"]), select[name]'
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
	 * País → provincia → municipio (facturación y envío). Con Cuba: provincia de la lista (la pone WooCommerce) y municipio
	 * en un desplegable que llega con todos los municipios agrupados por provincia (así funciona sin JS) y aquí se deja solo
	 * el de la provincia elegida. Con otro país: el municipio es un campo de texto y el servidor no limita la provincia.
	 * Los dos controles del municipio comparten nombre; solo el activo se envía y lleva el id (el otro, `_alt`).
	 *
	 * @param {HTMLElement} activo   Control que se usa.
	 * @param {HTMLElement} inactivo Control que se oculta y se deshabilita.
	 * @param {string}      id       Id que pasa al activo.
	 */
	function activarControl(activo, inactivo, id) {
		inactivo.id = `${id}_alt`;
		inactivo.hidden = true;
		inactivo.disabled = true;
		activo.id = id;
		activo.hidden = false;
		activo.disabled = false;
		activo
			.closest('.form-row')
			?.querySelector('label')
			?.setAttribute('for', id);
	}

	function filtrarMunicipios() {
		['billing', 'shipping'].forEach((prefijo) => {
			const provincia = document.getElementById(prefijo + '_state');
			const base = prefijo + '_city';
			const ciudad = document.querySelector(
				`select[data-islabeya-municipios][name="${base}"]`
			);
			if (!provincia || !ciudad) {
				return;
			}
			const pais = document.getElementById(prefijo + '_country');
			const texto = document.querySelector(
				`input[name="${base}"]:not([type="hidden"])`
			);
			const cuba = !pais?.value || pais.value === 'CU';
			if (texto) {
				activarControl(
					cuba ? ciudad : texto,
					cuba ? texto : ciudad,
					base
				);
			}
			// El chevron solo acompaña a los desplegables (la provincia de otro país puede ser texto).
			[provincia, ciudad.hidden ? texto : ciudad].forEach((c) => {
				c?.closest('.form-row')?.classList.toggle(
					'islabeya-select-row',
					c.tagName === 'SELECT'
				);
			});
			if (!cuba || ciudad.dataset.provincia === provincia.value) {
				return;
			}
			if (!ciudad.islabeyaGrupos) {
				ciudad.islabeyaGrupos = Array.from(
					ciudad.querySelectorAll('optgroup')
				).map((g) => ({
					label: g.label,
					valores: Array.from(g.children).map((o) => o.value),
				}));
			}
			ciudad.dataset.provincia = provincia.value;
			const elegido = ciudad.value;
			const grupos = provincia.value
				? ciudad.islabeyaGrupos.filter(
						(g) => g.label === provincia.value
					)
				: ciudad.islabeyaGrupos;
			ciudad.replaceChildren(ciudad.options[0]);
			grupos.forEach((g) => {
				let padre = ciudad;
				if (!provincia.value) {
					padre = ciudad.appendChild(
						document.createElement('optgroup')
					);
					padre.label = g.label;
				}
				g.valores.forEach((v) => {
					const o = document.createElement('option');
					o.value = v;
					o.textContent = v;
					o.selected = v === elegido;
					padre.appendChild(o);
				});
			});
		});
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
			.querySelectorAll('.islabeya-checkout-products__eta')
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
	 * Si al quitar productos el paso 2 aparece o desaparece (modo none), la página se recarga conservando lo escrito.
	 */
	const BORRADOR = 'islabeyaCheckoutBorrador';
	function guardarBorrador() {
		const v = {};
		form()
			?.querySelectorAll(
				'input[name]:not([type="hidden"]):not([type="checkbox"]):not(:disabled), select[name]:not(:disabled)'
			)
			.forEach((c) => (v[c.name] = c.value));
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
			.on(
				'change country_to_state_changed',
				'#billing_state, #shipping_state, #billing_country',
				filtrarMunicipios
			)
			.on('country_to_state_changed', filtrarMunicipios)
			.on('checkout_place_order', () => Errores.limpiar())
			.on('checkout_error', () => Envio.errorDelServidor())
			.on('update_checkout', () => {
				Entrega.guardar();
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
				Entrega.restaurar();
				pintarPlazos();
				filtrarMunicipios();
				Pasos.ir(Math.min(Pasos.actual, total()), false);
				setTimeout(forzarEnvioACuba, 200);
			});

		filtrarMunicipios();
		restaurarBorrador();
		filtrarMunicipios();
		pintarPlazos();
		iniciarPedido();
		iniciarCupon();
		forzarEnvioACuba();
		Entrega.guardar();
		Pasos.ir(1, false);
	}

	$(iniciar);
})(jQuery);
