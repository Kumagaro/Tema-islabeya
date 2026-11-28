/**
 * CHECKOUT IslaBeya — 3 pasos
 *
 * Dependencias: jQuery, WooCommerce checkout
 *
 * Funcionalidades (la reescritura con validación por paso en el servidor es T045 entrega 2):
 * - Navegación entre pasos: un paso abierto a la vez (clases is-active / is-completed; el CSS solo oculta con JS)
 * - Validación de campos obligatorios antes de avanzar
 * - Cupón del resumen vía AJAX
 * - «Ver tu pedido» plegado en móvil
 * - Auto-navegar al paso con error tras validación
 * - Re-inicialización tras fragment refresh de WooCommerce
 */

/* global islabeyaCheckoutPasos */

(function ($) {
	'use strict';

	const CHECKOUT = {
		// Configuración
		currentStep: 1,
		stepSelector: '.islabeya-checkout-step',
		formSelector: 'form.checkout',

		/**
		 * Obtener número de pasos dinámicamente
		 */
		getSteps() {
			return $(this.stepSelector).length || 3;
		},

		/**
		 * Inicializar módulo
		 */
		init() {
			this.determinarPasoInicial();
			this.actualizarUI();
			this.bindNavegacion();
			this.bindCoupon();
			this.bindCheckoutEvents();
			this.bindPedido();
			this.bindMunicipios();
		},

		/**
		 * Si hay error en algún paso, ir a ese paso. Si no, empezar en paso 1.
		 */
		determinarPasoInicial() {
			const self = this;
			// Buscar el primer paso con errores
			$(this.stepSelector).each(function () {
				const $step = $(this);
				if (
					$step.find('.woocommerce-error, .woocommerce-invalid')
						.length > 0
				) {
					const stepNum = parseInt($step.data('step'));
					if (stepNum) {
						self.currentStep = stepNum;
						return false;
					}
				}
			});
		},

		/**
		 * Actualizar la UI: visibilidad de pasos, estado del progreso, botones
		 */
		actualizarUI() {
			const self = this;
			const steps = this.getSteps();

			// 1. Visibilidad de pasos
			$(this.stepSelector).each(function () {
				const $step = $(this);
				const stepNum = parseInt($step.data('step'));

				if (stepNum === self.currentStep) {
					$step.addClass('is-active').removeClass('is-completed');
				} else if (stepNum < self.currentStep) {
					$step.removeClass('is-active').addClass('is-completed');
				} else {
					$step.removeClass('is-active is-completed');
				}
			});

			// 2. Botón Volver: mostrar solo cuando NO estamos en el paso actual
			$('.islabeya-checkout-btn--back').each(function () {
				const $btn = $(this);
				const stepNum = parseInt($btn.data('step'));
				// Mostrar el botón de volver solo si pertenece al paso actual Y no es paso 1
				if (stepNum === self.currentStep && stepNum > 1) {
					$btn.show();
				} else {
					$btn.hide();
				}
			});

			// 3. Botón Continuar: mostrar solo en el paso actual, ocultar en el último paso
			$('.islabeya-checkout-btn--next').each(function () {
				const $btn = $(this);
				const stepNum = parseInt($btn.data('step'));
				if (stepNum === self.currentStep && stepNum < steps) {
					$btn.show();
				} else {
					$btn.hide();
				}
			});
		},

		/**
		 * Ir a un paso específico
		 * @param {number} step
		 */
		irAlPaso(step) {
			const steps = this.getSteps();
			if (step < 1 || step > steps) {
				return;
			}
			this.currentStep = step;
			this.actualizarUI();
			// Scroll al inicio del formulario
			$('html, body').animate(
				{
					scrollTop: $(this.formSelector).offset().top - 60,
				},
				300
			);
		},

		/**
		 * Validar que los campos de Provincia y Municipio/Población del paso
		 * actual no estén vacíos. Se aplica a facturación (paso 1) y envío (paso 2).
		 * @param {jQuery} $step El paso activo
		 * @return {boolean} true si ambas selecciones son válidas
		 */
		validarProvinciaMunicipio($step) {
			let valido = true;
			const stepNum = parseInt($step.data('step'));

			// Determinar prefijo según el paso (facturación o envío)
			const prefijo = stepNum === 1 ? 'billing' : 'shipping';

			const campos = [
				{ id: prefijo + '_state', tipo: 'provincia' },
				{ id: prefijo + '_city', tipo: 'municipio' },
			];

			$.each(campos, function (i, campo) {
				const $select = $('#' + campo.id);
				// Buscar también el select reemplazado por searchable (si existe)
				const $searchable = $('#' + campo.id + '_select');

				// Elegir qué elemento validar
				let $target = null;
				if ($searchable.length && $searchable.is('select')) {
					$target = $searchable;
				} else if ($select.length) {
					$target = $select;
				}

				if (!$target) {
					return;
				} // El campo no existe

				const valor = $target.val();
				const vacio =
					!valor ||
					(typeof valor === 'string' && valor.trim() === '');

				// Limpiar/marcar el trigger del searchable
				const $trigger = $target
					.closest('.searchable-select-wrapper')
					.find('.searchable-select-trigger');
				const $row = $target.closest('.form-row');

				if (vacio) {
					valido = false;
					if ($trigger.length) {
						$trigger.addClass('isla-invalid');
						$trigger.css('border-color', '#e74c3c');
					} else {
						$target.addClass('isla-invalid');
						$row.addClass(
							'woocommerce-invalid woocommerce-invalid-required-field'
						);
					}
					// Mensaje simple
					if ($row.length && !$row.find('.isla-error-msg').length) {
						const msg =
							campo.tipo === 'provincia'
								? 'Selecciona la provincia'
								: 'Selecciona el municipio';
						const $msg = $(
							'<div class="isla-error-msg">' + msg + '</div>'
						);
						if (
							$trigger.closest('.searchable-select-wrapper')
								.length
						) {
							$msg.insertAfter(
								$trigger.closest('.searchable-select-wrapper')
							);
						} else {
							$msg.insertAfter($target);
						}
					}
				} else {
					// Limpiar error
					if ($trigger.length) {
						$trigger
							.removeClass('isla-invalid')
							.css('border-color', '');
					} else {
						$target.removeClass('isla-invalid');
						$row.removeClass(
							'woocommerce-invalid woocommerce-invalid-required-field'
						);
					}
					if ($row.length) {
						$row.find('.isla-error-msg').remove();
					}
				}
			});

			return valido;
		},

		validarPasoActual() {
			const self = this;
			const $step = $(this.stepSelector + '.is-active');
			const stepNum = parseInt($step.data('step'));

			// 1. Primero validar Provincia y Municipio (siempre, en pasos 1 y 2)
			if (stepNum === 1 || stepNum === 2) {
				if (!self.validarProvinciaMunicipio($step)) {
					// Cancelar la validación global si provincia/municipio están vacíos
					const $primerError = $step.find('.isla-invalid').first();
					if ($primerError.length) {
						$('html', 'body').animate(
							{
								scrollTop: $primerError.offset().top - 120,
							},
							300
						);
					}
					return false;
				}
			}

			// 2. Delegar el resto de la validación al sistema global IslaValidate
			if (
				typeof window.IslaValidate !== 'undefined' &&
				typeof window.IslaValidate.validarPaso === 'function'
			) {
				return window.IslaValidate.validarPaso(stepNum);
			}

			// ===== Fallback si IslaValidate no está disponible =====
			let valido = true;

			// Encontrar todos los campos requeridos en el paso actual
			$step
				.find(
					'.form-row.validate-required input, .form-row.validate-required select, .form-row.validate-required textarea'
				)
				.each(function () {
					const $input = $(this);

					// Si el campo está oculto (ej: select reemplazado por searchable), omitir
					if (!$input.is(':visible') && !$input.is('select')) {
						return;
					}
					const $row = $input.closest('.form-row');
					const valor = $input.val();

					// Quitar clases de error previas
					$row.removeClass(
						'woocommerce-invalid woocommerce-invalid-required-field'
					);

					if (
						!valor ||
						(typeof valor === 'string' && valor.trim() === '')
					) {
						$row.addClass(
							'woocommerce-invalid woocommerce-invalid-required-field'
						);
						valido = false;
					}
				});

			// Si hay searchable-selects, verificar que tengan valor
			$step.find('.searchable-select-trigger').each(function () {
				const $trigger = $(this);
				const $select = $trigger
					.closest('.searchable-select-wrapper')
					.find('select');
				if (
					$select.length &&
					$select.prop('required') &&
					!$select.val()
				) {
					valido = false;
					$trigger.css('border-color', '#e74c3c');
				} else {
					$trigger.css('border-color', '');
				}
			});

			if (!valido) {
				// Mostrar un mensaje amigable
				const $firstError = $step
					.find('.woocommerce-invalid-required-field')
					.first();
				if ($firstError.length) {
					$('html, body').animate(
						{
							scrollTop: $firstError.offset().top - 100,
						},
						300
					);
					$firstError.find('input, select').first().focus();
				}
			}

			return valido;
		},

		/**
		 * Vincular botones Continuar / Volver
		 */
		bindNavegacion() {
			const self = this;

			// Botón "Continuar" (siguiente paso)
			$(document).on(
				'click',
				'.islabeya-checkout-btn--next',
				function (e) {
					e.preventDefault();
					const $btn = $(this);
					const stepActual = parseInt($btn.data('step'));

					if (stepActual !== self.currentStep) {
						return;
					}

					// Validar paso actual antes de avanzar
					if (!self.validarPasoActual()) {
						return;
					}

					// Avanzar al siguiente paso
					self.irAlPaso(stepActual + 1);
				}
			);

			// Botón "Volver" (paso anterior)
			$(document).on(
				'click',
				'.islabeya-checkout-btn--back',
				function (e) {
					e.preventDefault();
					const $btn = $(this);
					const stepActual = parseInt($btn.data('step'));

					if (stepActual !== self.currentStep) {
						return;
					}

					self.irAlPaso(stepActual - 1);
				}
			);
		},

		/**
		 * Municipio según la provincia elegida (facturación y envío): el desplegable llega con todos los municipios
		 * agrupados por provincia (así funciona sin JS) y aquí se deja solo el de la provincia elegida.
		 */
		bindMunicipios() {
			const filtrar = (prefijo) => {
				const provincia = document.getElementById(prefijo + '_state');
				const ciudad = document.getElementById(prefijo + '_city');
				if (!provincia || !ciudad || ciudad.tagName !== 'SELECT') {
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
				const elegido = ciudad.value;
				const grupos = provincia.value
					? ciudad.islabeyaGrupos.filter(
							(g) => g.label === provincia.value
						)
					: ciudad.islabeyaGrupos;
				const primero = ciudad.options[0];
				ciudad.replaceChildren(primero);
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
			};
			const todos = () => ['billing', 'shipping'].forEach(filtrar);
			$(document.body).on(
				'change country_to_state_changed',
				'#billing_state, #shipping_state',
				todos
			);
			$(document.body).on('country_to_state_changed', todos);
			todos();
		},

		/**
		 * «Ver tu pedido»: en móvil la lista empieza plegada; en escritorio siempre abierta (sin JS, abierta).
		 */
		bindPedido() {
			const $details = $('.islabeya-checkout-products__details');
			const media = window.matchMedia('(max-width: 699px)');
			const ajustar = function () {
				$details.prop('open', !media.matches);
			};
			ajustar();
			media.addEventListener('change', ajustar);
		},

		/**
		 * Vincular cupón en columna derecha (AJAX)
		 */
		bindCoupon() {
			// Aplicar cupón
			$(document).on('click', '.islabeya-coupon-btn', function (e) {
				e.preventDefault();
				const $btn = $(this);
				const $input = $btn
					.closest('.islabeya-checkout-coupon')
					.find('.islabeya-coupon-input');
				const $msg = $btn
					.closest('.islabeya-checkout-coupon')
					.find('.islabeya-checkout-coupon__mensaje');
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
						security: islabeyaCheckoutPasos.applyCouponNonce,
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
							// Extraer mensaje de error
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
						// Refrescar todo el checkout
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

			// Enter en input de cupón
			$(document).on('keydown', '.islabeya-coupon-input', function (e) {
				if (e.key === 'Enter' || e.keyCode === 13) {
					e.preventDefault();
					$(this)
						.closest('.islabeya-checkout-coupon')
						.find('.islabeya-coupon-btn')
						.trigger('click');
				}
			});
		},

		/**
		 * Escuchar eventos de WooCommerce Checkout para re-inicializar
		 */
		bindCheckoutEvents() {
			const self = this;

			// El cupón se vuelve a pintar con cada recálculo: se recuerda si estaba abierto y lo escrito.
			$(document.body).on('update_checkout', function () {
				const $c = $('.islabeya-checkout-coupon');
				self.cupon = {
					abierto: $c.find('details').prop('open'),
					codigo: $c.find('.islabeya-coupon-input').val(),
				};
			});

			// Después de actualizar fragmentos de checkout
			$(document.body).on('updated_checkout', function () {
				if (self.cupon) {
					const $c = $('.islabeya-checkout-coupon');
					$c.find('details').prop('open', self.cupon.abierto);
					$c.find('.islabeya-coupon-input').val(self.cupon.codigo);
				}
				// Re-inicializar la UI de pasos
				self.determinarPasoInicial();
				self.actualizarUI();
				// Re-aplicar estilos a searchable-selects si existen
				if (typeof window.makeSearchableSelect !== 'undefined') {
					$('.js-searchable-select').each(function () {
						if (!$(this).data('searchable-initialized')) {
							window.makeSearchableSelect(this);
						}
					});
				}
			});

			// Cuando hay errores de checkout, detectar en qué paso están
			$(document.body).on('checkout_error', function () {
				// Buscar errores en los pasos
				let stepConError = 1;
				$(self.stepSelector).each(function () {
					const $step = $(this);
					if (
						$step.find('.woocommerce-error, .woocommerce-invalid')
							.length > 0
					) {
						const stepNum = parseInt($step.data('step'));
						if (stepNum) {
							stepConError = stepNum;
							return false;
						}
					}
				});

				// Si el paso con error no es el actual, navegar automáticamente
				if (stepConError !== self.currentStep) {
					self.irAlPaso(stepConError);
				}
			});
		},
	};

	/**
	 * WooCommerce solo usa #shipping_* en update_checkout si
	 * #ship-to-different-address input está checked. Sin eso, s_country
	 * toma el valor de billing_country y falla la zona de envío.
	 */
	function ensureShipToDifferentAddress() {
		// Solo cuando el formulario de envío existe (paso 2 visible / domicilio).
		if (
			!$('#shipping_country').length &&
			!$('.woocommerce-shipping-fields__field-wrapper').length
		) {
			return;
		}

		const $form = $('form.checkout');
		if (!$form.length) {
			return;
		}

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
	}

	function forceShippingCountryToCU() {
		ensureShipToDifferentAddress();

		const $shippingCountry = $('#shipping_country');
		if (!$shippingCountry.length) {
			return;
		}

		if ($shippingCountry.val() !== 'CU') {
			$shippingCountry.val('CU');
		}
	}

	// Inicializar cuando el DOM esté listo
	$(document).ready(function () {
		// Esperar un momento para que WooCommerce cargue sus scripts
		setTimeout(function () {
			CHECKOUT.init();
			forceShippingCountryToCU();
		}, 300);
	});

	$(document.body).on('updated_checkout', function () {
		setTimeout(forceShippingCountryToCU, 200);
	});

	// Antes de cada recálculo AJAX / envío del pedido.
	$(document.body).on('update_checkout checkout_place_order', function () {
		forceShippingCountryToCU();
	});
})(jQuery);
