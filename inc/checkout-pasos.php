<?php
/**
 * ============================================
 * CHECKOUT DE 2 COLUMNAS CON 3 PASOS - IslaBeya
 * Helpers PHP para el nuevo checkout
 * ============================================
 *
 * - Detecta si el carrito necesita envío a domicilio (productos "gratuito").
 * - Render del cupón en la columna derecha (con AJAX de WooCommerce).
 * - Render del bloque de resumen de envío (mixto: recogida + envío gratuito).
 * - Hace opcionales los campos de envío cuando no hay productos "gratuito".
 * - Elimina el cupón del hook superior de WooCommerce.
 * - Inyecta fragmento extra en update_order_review para refrescar el cupón.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1) ¿El carrito contiene productos de tipo envío a domicilio ("gratuito")?
 *    Si NO hay ningún producto "gratuito" (todo es recogida), el paso 2 no se muestra.
 */
function islabeya_carrito_necesita_envio_domicilio() {
	return 'full' === islabeya_checkout_modo();
}

/**
 * 2) ¿El carrito contiene productos de tipo "recogida" (en local)?
 */
function islabeya_carrito_tiene_recogida() {
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return false;
	}

	foreach ( WC()->cart->get_cart() as $cart_item ) {
		// Usar variation_id si existe, sino product_id
		$product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
		$shipping_type = get_post_meta( $product_id, '_shipping_type', true );
		
		// Si es variación y no tiene shipping_type, buscar en el padre
		if ( empty( $shipping_type ) && ! empty( $cart_item['variation_id'] ) ) {
			$product = wc_get_product( $product_id );
			if ( $product && $product->is_type( 'variation' ) ) {
				$parent_id = $product->get_parent_id();
				if ( $parent_id ) {
					$shipping_type = get_post_meta( $parent_id, '_shipping_type', true );
				}
			}
		}
		
		if ( 'recogida' === $shipping_type ) {
			return true;
		}
	}

	return false;
}

/**
 * 3) Quitar el toggle de cupón que WooCommerce muestra arriba del formulario.
 *    El cupón vivirá en la columna derecha (resumen del pedido).
 */
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );


/**
 * 5) Cupón: enlace «¿Tienes un cupón?» que despliega el campo (details, funciona sin JS).
 *    Los controles llevan form="islabeya-coupon-form": el <form> vacío está FUERA de form.checkout (HTML válido,
 *    RF-040.CA3) y sin JS WooCommerce aplica el cupón con el POST y quita con ?remove_coupon (update_cart_action).
 *    Con JS lo envía checkout-pasos.js por AJAX con el nonce.
 */
function islabeya_checkout_cupon_columna_derecha() {
	if ( ! wc_coupons_enabled() ) {
		return;
	}
	?>
	<div class="islabeya-checkout-coupon">
		<details class="islabeya-checkout-coupon__details">
			<summary class="islabeya-checkout-coupon__toggle"><?php esc_html_e( '¿Tienes un cupón?', 'temaislabeya' ); ?></summary>
			<div class="islabeya-checkout-coupon__row">
				<label class="islabeya-sr-only" for="islabeya-coupon-code"><?php esc_html_e( 'Código de cupón', 'temaislabeya' ); ?></label>
				<input type="text" form="islabeya-coupon-form" name="coupon_code" id="islabeya-coupon-code" class="islabeya-field islabeya-coupon-input" placeholder="<?php esc_attr_e( 'Código de cupón', 'temaislabeya' ); ?>" autocomplete="off" />
				<button type="submit" form="islabeya-coupon-form" class="islabeya-btn islabeya-btn--secondary islabeya-coupon-btn" name="apply_coupon" value="Aplicar"><?php esc_html_e( 'Aplicar', 'temaislabeya' ); ?></button>
			</div>
			<div class="islabeya-checkout-coupon__mensaje" id="islabeya-coupon-message" role="alert"></div>
		</details>
	</div>
	<?php
}

/**
 * 5b) Fecha estimada de entrega (rango de días de RF-067 desde hoy).
 */
function islabeya_checkout_rango_fecha_estimada() {
	$timezone = new DateTimeZone( get_option( 'timezone_string' ) ?: 'UTC' );
	$hoy      = new DateTime( 'now', $timezone );
	$dias     = islabeya_delivery_days();
	$futuroIdeal = clone $hoy;
	$futuroIdeal->modify( "+{$dias['min']} days" );
	$futuroReal   = clone $hoy;
	$futuroReal->modify( "+{$dias['max']} days" );
	return date_i18n( 'j M', $futuroIdeal->getTimestamp() ) . ' - ' . date_i18n( 'j M', $futuroReal->getTimestamp() );
}

/**
 * 5c) Provincia de envío (término raíz de `provincia`) elegida en el formulario del checkout; 0 si no hay.
 *     Sale de `shipping_state_select` / `shipping_state` del POST o de `post_data` (AJAX de revisión), nunca de la sesión.
 *
 * @return int term_id.
 */
function islabeya_checkout_provincia_envio() {
	$post = array();
	if ( ! empty( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		parse_str( wp_unslash( $_POST['post_data'] ), $post ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	$post = array_merge( $post, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$name = '';
	foreach ( array( 'shipping_state_select', 'shipping_state' ) as $key ) {
		if ( ! empty( $post[ $key ] ) && is_string( $post[ $key ] ) ) {
			$name = sanitize_text_field( $post[ $key ] );
			break;
		}
	}
	$term = $name ? get_term_by( 'name', $name, 'provincia' ) : false;
	while ( $term && $term->parent ) {
		$term = get_term( $term->parent, 'provincia' );
	}
	return $term && ! is_wp_error( $term ) ? (int) $term->term_id : 0;
}

/**
 * 5d) Información de entrega REAL de un producto del carrito/pedido con la regla única de islabeya_delivery_info().
 *     Conserva las claves `tipo`/`etiqueta`/`tienda` que consume el render del checkout y de "gracias".
 *
 * @param int|WC_Product $product_id ID o producto.
 * @param int|null       $province   Provincia de envío (term_id raíz); null = la del formulario del checkout.
 * @return array{ tipo:string, etiqueta:string, tienda:array, provincia?:string }
 */
function islabeya_checkout_obtener_info_envio_producto( $product_id, $province = null ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return array(
			'tipo'     => 'gratis',
			'etiqueta' => __( 'Envío gratis a domicilio', 'temaislabeya' ),
			'tienda'   => array(),
		);
	}
	$info = islabeya_delivery_info( $product, null === $province ? islabeya_checkout_provincia_envio() : $province );
	$id   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$shop = function_exists( 'obtener_info_tienda_completa' ) ? obtener_info_tienda_completa( $id ) : array();

	$out = array(
		'tipo'     => 'gratis',
		'etiqueta' => $info['ship']['text'],
		'tienda'   => $shop,
		'eta'      => $info['eta'],
		'dias'     => $info['days'],
		'nota'     => $info['note'],
	);
	if ( 'recogida' === $info['mode'] ) {
		$out['tipo']     = 'recogida';
		$out['etiqueta'] = __( 'Recogida en local', 'temaislabeya' );
	} elseif ( 'R2' === $info['rule'] ) {
		$out['tipo'] = 'moto_aerovaradero';
	} elseif ( 'R4' === $info['rule'] ) {
		$out['tipo']      = 'gratis_provincia';
		$names            = wp_list_pluck( array_filter( wp_get_post_terms( $id, 'provincia' ), static fn( $t ) => ! $t->parent ), 'name' );
		$out['provincia'] = $names ? wp_sprintf( '%l', array_values( $names ) ) : 'Villa Clara'; // Comboxpress sin términos.
		$out['etiqueta']  = $out['provincia'];
	}
	return $out;
}

/**
 * 5d) Render del detalle de envío de un producto (HTML).
 *
 * @param int|WC_Product $product_id ID o producto.
 */
function islabeya_checkout_render_info_envio_producto( $product_id ) {
	$info = islabeya_checkout_obtener_info_envio_producto( $product_id );
	$tipo = $info['tipo'];
	$tienda = $info['tienda'];

	$rango = islabeya_checkout_rango_fecha_estimada();

	echo '<div class="islabeya-envio-detalle islabeya-envio-detalle--' . esc_attr( $tipo ) . '">';

	switch ( $tipo ) {
		case 'moto_aerovaradero':
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--verde">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Envío a través de Aerovaradero S.A.', 'islabeya' ) . '</span>';
			echo '<p class="islabeya-envio-detalle__linea">' . esc_html__( 'Empresa cubana especializada en carga aérea con más de 32 años de experiencia, certificada ISO 9001:2015.', 'islabeya' ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea"><strong>' . esc_html__( 'Importante:', 'islabeya' ) . '</strong> ' . esc_html__( 'Las motos se entregan únicamente en municipios cabecera de provincia. Todas las provincias aplican.', 'islabeya' ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__fecha"><strong>' . esc_html__( 'Entrega estimada:', 'islabeya' ) . '</strong> ' . esc_html( $rango ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__exito"><span>81,73%</span> ' . esc_html__( 'llegan antes de este rango de días', 'islabeya' ) . '</p>';
			echo '</div>';
			break;

		case 'moto_gratis':
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--verde">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Envío gratis a domicilio', 'islabeya' ) . '</span>';
			echo '<p class="islabeya-envio-detalle__linea"><strong>' . esc_html__( 'Todas las motos se envían gratis a domicilio.', 'islabeya' ) . '</strong></p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__fecha"><strong>' . esc_html__( 'Entrega estimada:', 'islabeya' ) . '</strong> ' . esc_html( $rango ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__exito"><span>81,73%</span> ' . esc_html__( 'llegan antes de este rango de días', 'islabeya' ) . '</p>';
			echo '</div>';
			break;

		case 'combo_gratis':
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--verde">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Envío gratis a Villa Clara', 'islabeya' ) . '</span>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__fecha"><strong>' . esc_html__( 'Entrega estimada:', 'islabeya' ) . '</strong> ' . esc_html( $rango ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__exito"><span>81,73%</span> ' . esc_html__( 'llegan antes de este rango de días', 'islabeya' ) . '</p>';
			echo '</div>';
			break;

		case 'combo_recogida':
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--naranja">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Recogida en tienda (Villa Clara)', 'islabeya' ) . '</span>';
			echo '<p class="islabeya-envio-detalle__linea">' . esc_html__( 'Disponible solo con envío gratis para VILLA CLARA. Para otras provincias, recoger en tienda física ubicada en Villa Clara.', 'islabeya' ) . '</p>';
			if ( ! empty( $tienda['nombre'] ) ) {
				echo '<p class="islabeya-envio-detalle__linea"><strong>' . esc_html__( 'Recoger en:', 'islabeya' ) . '</strong> ' . esc_html( $tienda['nombre'] ) . ( ! empty( $tienda['direccion'] ) ? ' - ' . esc_html( $tienda['direccion'] ) : '' ) . '</p>';
			}
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__aviso">' . esc_html__( 'Importante: Presentar identificación y comprobante de compra.', 'islabeya' ) . '</p>';
			echo '</div>';
			break;

		case 'recogida':
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--naranja">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Recogida en local', 'islabeya' ) . '</span>';
			if ( ! empty( $tienda['nombre'] ) ) {
				echo '<p class="islabeya-envio-detalle__linea"><strong>' . esc_html__( 'Recoger en:', 'islabeya' ) . '</strong> ' . esc_html( $tienda['nombre'] ) . ( ! empty( $tienda['direccion'] ) ? ' - ' . esc_html( $tienda['direccion'] ) : '' ) . '</p>';
			} else {
				echo '<p class="islabeya-envio-detalle__linea">' . esc_html__( 'Recoge el producto en la tienda física del vendedor.', 'islabeya' ) . '</p>';
			}
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__aviso">' . esc_html__( 'Importante: Presentar identificación y comprobante de compra.', 'islabeya' ) . '</p>';
			echo '</div>';
			break;

		case 'gratis_provincia':
			$provincia_nombre = isset( $info['provincia'] ) ? $info['provincia'] : '';
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--morado">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Envío gratis y entrega solo a', 'islabeya' ) . ' ' . esc_html( $provincia_nombre ) . '</span>';
			echo '<p class="islabeya-envio-detalle__linea">' . esc_html__( 'Este producto solo se envía y se entrega a su domicilio en', 'islabeya' ) . ' ' . esc_html( $provincia_nombre ) . '. ' . esc_html__( 'A otras provincias no se hace entrega.', 'islabeya' ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__fecha"><strong>' . esc_html__( 'Entrega estimada:', 'islabeya' ) . '</strong> ' . esc_html( $rango ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__exito"><span>81,73%</span> ' . esc_html__( 'llegan antes de este rango de días', 'islabeya' ) . '</p>';
			echo '</div>';
			break;

		case 'gratis':
		default:
			echo '<div class="islabeya-envio-detalle__bloque islabeya-envio-detalle__bloque--verde">';
			echo '<span class="islabeya-envio-detalle__titulo">' . esc_html__( 'Envío gratis a domicilio', 'islabeya' ) . '</span>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__fecha"><strong>' . esc_html__( 'Entrega estimada:', 'islabeya' ) . '</strong> ' . esc_html( $rango ) . '</p>';
			echo '<p class="islabeya-envio-detalle__linea islabeya-envio-detalle__exito"><span>81,73%</span> ' . esc_html__( 'llegan antes de este rango de días', 'islabeya' ) . '</p>';
			echo '</div>';
			break;
	}

	echo '</div>';
}

/**
 * 6b) Tiendas donde recoger (RF-043.CA2): nombre, dirección y contacto del vendedor.
 *
 * @param array[] $stores Cada una con store_name, address, phone y email.
 */
function islabeya_checkout_render_tiendas_recogida( $stores ) {
	if ( ! $stores ) {
		return;
	}
	echo '<ul class="islabeya-checkout-products__stores">';
	foreach ( $stores as $store ) {
		echo '<li><strong>' . esc_html( $store['store_name'] ) . '</strong>';
		foreach ( array( 'address', 'phone', 'email' ) as $key ) {
			if ( ! empty( $store[ $key ] ) ) {
				echo '<span>' . esc_html( $store[ $key ] ) . '</span>';
			}
		}
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * «N producto(s)» de la cabecera y de «Ver tu pedido».
 *
 * @param int $count Unidades en el carrito.
 * @return string
 */
function islabeya_checkout_texto_productos( $count ) {
	/* translators: %d: número de productos. */
	return sprintf( _n( '%d producto', '%d productos', $count, 'temaislabeya' ), $count );
}

/**
 * 6c) Lista de productos de la columna «Tu pedido» (RF-224, disposición §6): imagen, nombre, vendedor, entrega con la
 *     provincia elegida (DV-09), plazo (DV-08), −/+ y «Eliminar» como el carrito lateral (cart.js) y los importes.
 *     Sin JS no hay −/+ y «Eliminar» es el enlace con nonce de WooCommerce, que vuelve aquí (usa el referer).
 */
function islabeya_checkout_lista_productos() {
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- ganchos de WooCommerce.
	$province = islabeya_checkout_provincia_envio();
	printf( '<ul class="islabeya-checkout-products__list" data-mode="%s" data-nonce="%s">', esc_attr( islabeya_checkout_modo() ), esc_attr( wp_create_nonce( 'islabeya_cart' ) ) );
	foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
		$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
		if ( ! $product || ! $product->exists() || $cart_item['quantity'] < 1 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
			continue;
		}
		$link   = $product->is_visible() ? $product->get_permalink( $cart_item ) : '';
		$title  = $product->get_name();
		$qty    = (int) $cart_item['quantity'];
		$max    = $product->get_max_purchase_quantity();
		$ship   = islabeya_checkout_obtener_info_envio_producto( ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'], $province );
		$parent = wc_get_product( $cart_item['product_id'] );
		$seller = $parent ? islabeya_product_store( $parent ) : null;
		?>
		<li class="islabeya-checkout-products__item islabeya-cart__item" data-key="<?php echo esc_attr( $cart_item_key ); ?>" data-qty="<?php echo esc_attr( $qty ); ?>" data-name="<?php echo esc_attr( $title ); ?>">
			<span class="islabeya-checkout-products__media" aria-hidden="true"><?php echo $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?></span>
			<div class="islabeya-checkout-products__info">
				<?php if ( $link ) : ?>
					<a class="islabeya-checkout-products__name" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a>
				<?php else : ?>
					<span class="islabeya-checkout-products__name"><?php echo esc_html( $title ); ?></span>
				<?php endif; ?>
				<?php if ( $seller ) : ?>
					<?php /* translators: %s: tienda vendedora. */ ?>
					<span class="islabeya-checkout-products__seller"><?php echo wp_kses( sprintf( __( 'Vendedor: %s', 'temaislabeya' ), '<strong>' . esc_html( $seller['name'] ) . '</strong>' ), array( 'strong' => array() ) ); ?></span>
				<?php endif; ?>
				<?php echo $product->is_type( 'variation' ) ? wc_get_formatted_variation( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce (atributos de la variación). ?>
				<span class="islabeya-checkout-products__delivery"><?php islabeya_icon( 'recogida' === $ship['tipo'] ? 'store' : 'truck-fast' ); ?><?php echo esc_html( $ship['etiqueta'] ); ?></span>
				<?php if ( 'recogida' === $ship['tipo'] ) : ?>
					<?php
					$dokan = $parent && function_exists( 'obtener_direccion_dokan_checkout' ) ? obtener_direccion_dokan_checkout( (int) get_post_field( 'post_author', $parent->get_id() ) ) : false;
					if ( $dokan && $dokan['has_address'] ) {
						$address = $dokan['address_data'];
						islabeya_checkout_render_tiendas_recogida(
							array(
								array(
									'store_name' => $seller ? $seller['name'] : $dokan['store_name'],
									'address'    => implode( ', ', array_filter( array( $address['street_1'], $address['street_2'], $address['city'] ) ) ),
									'phone'      => $dokan['phone'],
									'email'      => $dokan['email'],
								),
							)
						);
					} else {
						echo '<span class="islabeya-checkout-products__pickup">' . esc_html__( 'El vendedor te contactará para acordar la recogida.', 'temaislabeya' ) . '</span>';
					}
					?>
				<?php else : ?>
					<?php // Con JS, checkout-pasos.js recalcula las fechas con el reloj del navegador (RF-021.CA3). ?>
					<span class="islabeya-checkout-products__eta" data-min="<?php echo esc_attr( $ship['dias']['min'] ); ?>" data-max="<?php echo esc_attr( $ship['dias']['max'] ); ?>"><?php islabeya_icon( 'calendar' ); ?><span><?php echo esc_html( $ship['eta'] ); ?></span></span>
					<?php if ( $ship['nota'] ) : ?>
						<span class="islabeya-checkout-products__note"><?php echo esc_html( $ship['nota'] ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
				<div class="islabeya-cart__row">
					<div class="islabeya-cart__qty">
						<?php /* translators: %s: producto. */ ?>
						<button type="button" class="islabeya-cart__step" data-step="-1" aria-label="<?php echo esc_attr( sprintf( __( 'Quitar una unidad de %s', 'temaislabeya' ), $title ) ); ?>">−</button>
						<span class="islabeya-cart__n"><?php echo esc_html( $qty ); ?></span>
						<?php /* translators: %s: producto. */ ?>
						<button type="button" class="islabeya-cart__step" data-step="1" aria-label="<?php echo esc_attr( sprintf( __( 'Añadir una unidad de %s', 'temaislabeya' ), $title ) ); ?>"<?php disabled( $max > 0 && $qty >= $max ); ?>>+</button>
					</div>
					<?php /* translators: %d: unidades. */ ?>
					<span class="islabeya-checkout-products__qty"><?php echo esc_html( sprintf( __( 'Cantidad: %d', 'temaislabeya' ), $qty ) ); ?></span>
					<?php /* translators: %s: producto. */ ?>
					<a class="islabeya-cart__del" href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Eliminar %s', 'temaislabeya' ), $title ) ); ?>"><?php islabeya_icon( 'trash-can-regular' ); ?><?php esc_html_e( 'Eliminar', 'temaislabeya' ); ?></a>
				</div>
			</div>
			<div class="islabeya-checkout-products__amount">
				<span class="islabeya-checkout-products__line"><?php echo wp_kses_post( WC()->cart->get_product_subtotal( $product, $qty ) ); ?></span>
				<?php /* translators: %s: precio por unidad. */ ?>
				<span class="islabeya-checkout-products__unit"><?php echo wp_kses_post( sprintf( __( '%s c/u', 'temaislabeya' ), WC()->cart->get_product_price( $product ) ) ); ?></span>
			</div>
		</li>
		<?php
	}
	echo '</ul>';
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
}

/**
 * 7) Total del desplegable «Ver tu pedido» (móvil) y lista de productos (la entrega depende de la provincia):
 *    se refrescan con cada recálculo de WooCommerce.
 *
 * @param array $fragments Fragmentos de update_order_review.
 * @return array
 */
function islabeya_checkout_fragmento_total( $fragments ) {
	$fragments['.islabeya-checkout-products__total'] = '<span class="islabeya-checkout-products__total">' . wp_kses_post( WC()->cart->get_total() ) . '</span>';
	$count = (int) WC()->cart->get_cart_contents_count();
	/* translators: %s: número de productos con su unidad. */
	$fragments['.islabeya-checkout-products__label'] = '<span class="islabeya-checkout-products__label">' . esc_html( sprintf( __( 'Ver tu pedido (%s)', 'temaislabeya' ), islabeya_checkout_texto_productos( $count ) ) ) . '</span>';
	$fragments['.islabeya-checkout-head__count']     = '<span class="islabeya-checkout-head__count">' . esc_html( islabeya_checkout_texto_productos( $count ) ) . '</span>';
	ob_start();
	islabeya_checkout_lista_productos();
	$fragments['.islabeya-checkout-products__list'] = ob_get_clean();
	return $fragments;
}
add_filter( 'woocommerce_update_order_review_fragments', 'islabeya_checkout_fragmento_total' );

/**
 * Paso «Entrega» de nuevo cuando la provincia cambia el modo (reducido o completo, RF-044.CA4); si no cambia, no se
 * toca para no quitar el foco ni lo escrito. El modo anterior viaja en el campo oculto islabeya_step2_mode.
 *
 * @param array $fragments Fragmentos de update_order_review.
 * @return array
 */
function islabeya_checkout_fragmento_entrega( $fragments ) {
	$mode = islabeya_checkout_modo();
	$post = array();
	if ( ! empty( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		parse_str( wp_unslash( $_POST['post_data'] ), $post ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	if ( 'none' === $mode || ! isset( $post['islabeya_step2_mode'] ) || $post['islabeya_step2_mode'] === $mode ) {
		return $fragments;
	}
	ob_start();
	echo '<div class="islabeya-checkout-step__body">';
	wc_get_template( 'checkout/form-shipping.php', array( 'checkout' => WC()->checkout() ) );
	echo '</div>';
	$fragments['.islabeya-checkout-step--shipping .islabeya-checkout-step__body'] = ob_get_clean();
	return $fragments;
}
add_filter( 'woocommerce_update_order_review_fragments', 'islabeya_checkout_fragmento_entrega' );

/**
 * 8) Pasar variables de configuración al JS del checkout (nonces, URL ajax, flags).
 */
add_action( 'wp_enqueue_scripts', 'islabeya_checkout_pasos_localize', 100 );
function islabeya_checkout_pasos_localize() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}

wp_localize_script(
		'islabeya-checkout-nuevo-js',
		'islabeyaCheckoutPasos',
		array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'wcAjaxUrl'        => WC_AJAX::get_endpoint( '%%endpoint%%' ),
			'stepNonce'        => wp_create_nonce( 'islabeya_checkout_step' ),
			'applyCouponNonce' => wp_create_nonce( 'apply-coupon' ),
			'removeCouponNonce'=> wp_create_nonce( 'remove-coupon' ),
			'needsShipping'    => islabeya_carrito_necesita_envio_domicilio(),
			'hasShippingStep'  => islabeya_carrito_necesita_envio_domicilio(),
			'i18n'             => array(
				/* translators: 1: paso actual, 2: total de pasos, 3: título del paso. */
				'step'         => __( 'Paso %1$s de %2$s: %3$s', 'temaislabeya' ),
				/* translators: %s: título del paso. */
				'edit'         => __( 'Editar %s', 'temaislabeya' ),
				'pickup'       => __( 'Recogida en tienda', 'temaislabeya' ),
				/* translators: 1: fecha inicial, 2: fecha final. */
				'eta'          => __( 'Entrega estimada: del %1$s al %2$s', 'temaislabeya' ),
				'netError'     => __( 'No pudimos comprobar los datos. Revisa tu conexión e inténtalo de nuevo.', 'temaislabeya' ),
				'payError'     => __( 'No se pudo completar el pedido. Revisa el método de pago.', 'temaislabeya' ),
				'fillRequired' => __( 'Completa los campos obligatorios antes de continuar.', 'islabeya' ),
				'couponApplied'=> __( 'Cupón aplicado correctamente.', 'islabeya' ),
				'couponError'  => __( 'No se pudo aplicar el cupón.', 'islabeya' ),
			),
		)
	);
}

/**
 * 10) País de envío SIEMPRE Cuba.
 *
 * WooCommerce, si no recibe ship_to_different_address, copia billing → shipping
 * y calcula zonas con el país de facturación (p. ej. CR). Esta tienda solo envía a Cuba.
 */
add_action( 'woocommerce_checkout_update_order_review', 'islabeya_forzar_s_country_cuba_en_review', 1 );
function islabeya_forzar_s_country_cuba_en_review( $posted_data ) {
	$_POST['s_country'] = 'CU';
}

add_filter( 'woocommerce_cart_shipping_packages', 'islabeya_forzar_destino_envio_cuba_en_paquetes', 20 );
function islabeya_forzar_destino_envio_cuba_en_paquetes( $packages ) {
	if ( empty( $packages ) || ! is_array( $packages ) ) {
		return $packages;
	}

	foreach ( $packages as $index => $package ) {
		if ( ! isset( $packages[ $index ]['destination'] ) || ! is_array( $packages[ $index ]['destination'] ) ) {
			$packages[ $index ]['destination'] = array();
		}
		$packages[ $index ]['destination']['country'] = 'CU';
	}

	return $packages;
}

add_filter( 'woocommerce_checkout_posted_data', 'islabeya_forzar_pais_envio_cuba_posted', 5 );
function islabeya_forzar_pais_envio_cuba_posted( $data ) {
	// Marcar dirección de envío distinta para que WC no vuelva a copiar billing → shipping.
	if ( WC()->cart && WC()->cart->needs_shipping_address() && ! wc_ship_to_billing_address_only() ) {
		$data['ship_to_different_address'] = true;
	}

	$data['shipping_country'] = 'CU';

	return $data;
}

/**
 * 11) Pedido solo con RECOGIDA: el paso 2 (envío) no se muestra.
 *     Para que la validación de WooCommerce no falle, copiamos facturación -> envío
 *     y limpiamos los errores relacionados con envío.
 */
add_filter( 'woocommerce_checkout_posted_data', 'islabeya_checkout_rellenar_envio_recogida', 20 );
function islabeya_checkout_rellenar_envio_recogida( $data ) {
	if ( islabeya_carrito_necesita_envio_domicilio() ) {
		// Aun con envío a domicilio, el país de envío nunca puede salir de Cuba.
		$data['shipping_country'] = 'CU';
		return $data;
	}

	$copy_fields = array( 'first_name', 'last_name', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'email' );
	foreach ( $copy_fields as $field ) {
		$shipping_key = 'shipping_' . $field;
		$billing_key  = 'billing_' . $field;
		if ( empty( $data[ $shipping_key ] ) && ! empty( $data[ $billing_key ] ) ) {
			$data[ $shipping_key ] = $data[ $billing_key ];
		}
	}

	// El país de envío debe ser siempre Cuba para esta tienda.
	$data['shipping_country'] = 'CU';

	if ( empty( $data['shipping_identity_card'] ) && ! empty( $data['billing_identity_card'] ) ) {
		$data['shipping_identity_card'] = $data['billing_identity_card'];
	}
	if ( empty( $data['shipping_house_number'] ) && ! empty( $data['billing_house_number'] ) ) {
		$data['shipping_house_number'] = $data['billing_house_number'];
	}

	return $data;
}

add_action( 'woocommerce_after_checkout_validation', 'islabeya_checkout_limpiar_errores_envio_recogida', 10, 2 );
function islabeya_checkout_limpiar_errores_envio_recogida( $data, $errors ) {
	if ( ! $errors || ! is_wp_error( $errors ) ) {
		return;
	}
	if ( islabeya_carrito_necesita_envio_domicilio() ) {
		return;
	}

	// Eliminar errores de envío (en pedidos solo recogida no aplican).
	foreach ( $errors->get_error_codes() as $code ) {
		if ( 'shipping' === $code || 0 === strpos( $code, 'shipping_' ) ) {
			$errors->remove( $code );
		}
	}
}


/**
 * 12) ¿Es el formulario del checkout (no el pago de un pedido ni «gracias»)?
 *
 * @return bool
 */
function islabeya_is_checkout_form() {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() && ! is_checkout_pay_page();
}

/**
 * 13) Recursos del formulario: el CSS del selector de prefijo (T053) va en la cabecera y el checkout no usa
 *     selectWoo (los desplegables de país son los nativos con el estilo de los campos).
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( islabeya_is_checkout_form() ) {
			islabeya_enqueue_phone_prefix();
			wp_dequeue_script( 'selectWoo' );
			wp_dequeue_style( 'select2' );
		}
	},
	100
);

/**
 * 14) Campos con el estilo de la REF: clase de campo, icono (.ib-icw) y teléfono con prefijo.
 *     Teléfono de facturación: selector de T053 (billing_phone_country); el de envío lleva +53 fijo (RF-041).
 */
add_filter(
	'woocommerce_form_field_args',
	static function ( $args ) {
		if ( islabeya_is_checkout_form() && ! in_array( $args['type'], array( 'hidden', 'checkbox' ), true ) ) {
			$args['input_class'][] = 'islabeya-field';
			// Desplegables (provincia, municipio): la fila lleva el chevron.
			if ( in_array( $args['type'], array( 'state', 'select', 'country' ), true ) || in_array( $args['id'], array( 'billing_city', 'shipping_city' ), true ) ) {
				$args['class'][] = 'islabeya-select-row';
			}
		}
		return $args;
	}
);

add_filter(
	'woocommerce_form_field',
	static function ( $field, $key, $args, $value ) {
		// Municipio: desplegable con todos los municipios agrupados por provincia (sin JS); con JS se filtra por la provincia.
		if ( in_array( $key, array( 'billing_city', 'shipping_city' ), true ) && islabeya_is_checkout_form() ) {
			return preg_replace_callback(
				'#<input[^>]*>#',
				static fn( $m ) => islabeya_checkout_select_municipio( $m[0], $key, $args, (string) $value ),
				$field,
				1
			);
		}
		// Campos ocultos (CP y país de envío): solo el <input>, sin etiqueta ni contenedor.
		if ( 'hidden' === $args['type'] && islabeya_is_checkout_form() ) {
			return preg_match( '#<input[^>]*>#', $field, $m ) ? $m[0] : $field;
		}
		$icons = array(
			'billing_first_name'     => 'user',
			'billing_last_name'      => 'user',
			'billing_email'          => 'envelope',
			'billing_phone'          => 'phone',
			'billing_address_1'      => 'house',
			'billing_identity_card'  => 'shield-halved',
			'shipping_address_1'     => 'house',
			'shipping_house_number'  => 'house',
			'shipping_first_name'    => 'user',
			'shipping_last_name'     => 'user',
			'shipping_phone'         => 'phone',
			'shipping_identity_card' => 'shield-halved',
		);
		if ( ! isset( $icons[ $key ] ) || ! islabeya_is_checkout_form() ) {
			return $field;
		}
		ob_start();
		echo '<span class="islabeya-field-icon__icon">';
		islabeya_icon( $icons[ $key ] );
		echo '</span>';
		$icon = ob_get_clean();

		$before = '';
		$extra  = '';
		if ( 'billing_phone' === $key ) {
			ob_start();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- solo recuerda el prefijo tras un error; WooCommerce valida el nonce.
			$chosen = isset( $_POST['billing_phone_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['billing_phone_country'] ) ) ) : '';
			get_template_part(
				'template-parts/components/phone-prefix',
				null,
				array(
					'id'    => 'billing_phone_country',
					'name'  => 'billing_phone_country',
					'value' => isset( islabeya_phone_countries()[ $chosen ] ) ? $chosen : '',
				)
			);
			$before = ob_get_clean();
			$extra  = ' islabeya-phone-row';
		} elseif ( 'shipping_phone' === $key ) {
			$before = '<span class="islabeya-phone-fixed">+53</span>';
			$extra  = ' islabeya-phone-row';
		}
		$field = preg_replace_callback(
			'#<span class="woocommerce-input-wrapper">(.*?)</span>#s',
			static fn( $m ) => '<span class="woocommerce-input-wrapper' . $extra . '">' . $before . '<span class="islabeya-field-icon">' . $icon . $m[1] . '</span></span>',
			$field,
			1
		);
		// El selector de prefijo es un <div>: no cabe dentro de un <p> (el navegador lo sacaría del campo).
		return 'billing_phone' === $key ? preg_replace( array( '#^<p #', '#</p>$#' ), array( '<div ', '</div>' ), trim( $field ) ) : $field;
	},
	10,
	4
);

/**
 * Provincias (términos raíz de `provincia`) con sus municipios (hijos), por nombre.
 *
 * @return array<string,string[]>
 */
function islabeya_checkout_provincias() {
	static $tree = null;
	if ( null === $tree ) {
		$tree = array();
		if ( taxonomy_exists( 'provincia' ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => 'provincia',
					'hide_empty' => false,
					'orderby'    => 'name',
				)
			);
			$names = array();
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$names[ $term->term_id ] = $term->name;
			}
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				if ( ! $term->parent ) {
					$tree[ $term->name ] = $tree[ $term->name ] ?? array();
				} elseif ( isset( $names[ $term->parent ] ) ) {
					$tree[ $names[ $term->parent ] ][] = $term->name;
				}
			}
		}
	}
	return $tree;
}

/**
 * Cuba tiene como «estados» sus provincias (el valor es el nombre, que es lo que valida islabeya_checkout_municipio_term).
 * Así WooCommerce pinta un desplegable nativo y su JS de países lo respeta.
 *
 * @param array $states Estados por país.
 * @return array
 */
function islabeya_checkout_estados_cuba( $states ) {
	$names = array_keys( islabeya_checkout_provincias() );
	if ( $names ) {
		$states['CU'] = array_combine( $names, $names );
	}
	return $states;
}
add_filter( 'woocommerce_states', 'islabeya_checkout_estados_cuba' );

/**
 * Desplegable de municipios con optgroup por provincia, conservando los atributos data-* y aria-* del campo.
 *
 * @param string $input Etiqueta <input> original de WooCommerce.
 * @param string $key   Clave del campo.
 * @param array  $args  Argumentos del campo.
 * @param string $value Municipio elegido.
 * @return string
 */
function islabeya_checkout_select_municipio( $input, $key, $args, $value ) {
	preg_match_all( '/\s((?:data|aria)-[\w-]+="[^"]*")/', $input, $attrs );
	$html  = '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" data-islabeya-municipios ' . implode( ' ', $attrs[1] ) . '>';
	$html .= '<option value="">' . esc_html__( 'Selecciona un municipio', 'temaislabeya' ) . '</option>';
	foreach ( islabeya_checkout_provincias() as $province => $cities ) {
		if ( ! $cities ) {
			continue;
		}
		$html .= '<optgroup label="' . esc_attr( $province ) . '">';
		foreach ( $cities as $city ) {
			$html .= '<option value="' . esc_attr( $city ) . '"' . selected( $value, $city, false ) . '>' . esc_html( $city ) . '</option>';
		}
		$html .= '</optgroup>';
	}
	return $html . '</select>';
}

/**
 * WooCommerce compara la provincia sin distinguir mayúsculas y la guarda en mayúsculas: se devuelve el nombre del
 * catálogo al pedido.
 *
 * @param WC_Order $order Pedido.
 * @param array    $data  Datos validados.
 */
function islabeya_checkout_restaurar_provincia( $order, $data ) {
	foreach ( array( 'billing', 'shipping' ) as $section ) {
		$term = ! empty( $data[ $section . '_state' ] ) ? get_term_by( 'name', $data[ $section . '_state' ], 'provincia' ) : false;
		if ( $term && ! $term->parent ) {
			$order->{'set_' . $section . '_state'}( $term->name );
		}
	}
}
add_action( 'woocommerce_checkout_create_order', 'islabeya_checkout_restaurar_provincia', 5, 2 );

/**
 * Aviso de privacidad del checkout en español y corto.
 *
 * @param string $text Texto de WooCommerce.
 * @param string $type Ámbito (checkout o registration).
 * @return string
 */
function islabeya_checkout_texto_privacidad( $text, $type ) {
	return 'checkout' === $type ? __( 'Usaremos tus datos para tramitar tu pedido, mejorar tu experiencia y para lo descrito en nuestra [privacy_policy].', 'temaislabeya' ) : $text;
}
add_filter( 'woocommerce_get_privacy_policy_text', 'islabeya_checkout_texto_privacidad', 10, 2 );

/**
 * 15) El paso «Entrega» pide y guarda la dirección de envío aunque WooCommerce no tenga métodos de envío en sus
 *     zonas (el envío lo fija la regla R1-R6, no una zona): sin esto WooCommerce descarta los campos de envío.
 *
 * @param bool $needs Si WooCommerce pide dirección de envío.
 * @return bool
 */
function islabeya_checkout_pide_direccion_envio( $needs ) {
	return $needs || 'none' !== islabeya_checkout_modo();
}
add_filter( 'woocommerce_cart_needs_shipping_address', 'islabeya_checkout_pide_direccion_envio' );
