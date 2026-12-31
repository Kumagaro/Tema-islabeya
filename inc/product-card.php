<?php
/**
 * Tarjeta de producto (RF-212): datos que necesita la plantilla, estado "en el carrito" por fragmentos,
 * "Oferta del día" y encolado.
 *
 * - La plantilla es template-parts/components/product-card.php; woocommerce/content-product.php solo la llama.
 * - El HTML de la tarjeta no depende del carrito (cacheable, RA-16): qué productos están en él llega en el
 *   fragmento #islabeya-cart-ids y product-card.js cambia "Añadir al carrito" por "Carrito".
 * - Los favoritos solo existen con sesión (DV-03); esas páginas no se cachean (DT-16).
 *
 * @see RF-212, DV-01, DV-03, DV-13, DV-18, ACLARAR-123
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Descuento que se muestra en la tarjeta, en % entero (0 si no está en oferta).
 * En productos variables, el mayor de sus variaciones.
 *
 * @param WC_Product $product Producto.
 * @return int
 */
function islabeya_product_discount_pct( $product ) {
	if ( ! $product->is_on_sale() ) {
		return 0;
	}
	$pairs = array();
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		foreach ( $prices['regular_price'] as $id => $regular ) {
			$pairs[] = array( (float) $regular, (float) $prices['sale_price'][ $id ] );
		}
	} else {
		$pairs[] = array( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
	}
	$max = 0;
	foreach ( $pairs as list( $regular, $sale ) ) {
		if ( $regular > 0 && $sale < $regular ) {
			$max = max( $max, (int) round( ( $regular - $sale ) / $regular * 100 ) );
		}
	}
	return $max;
}

/**
 * ¿Es el producto de la "Oferta del día"? Lo elige el Personalizador (ACLARAR-123).
 *
 * @param WC_Product $product Producto.
 * @return bool
 */
function islabeya_is_day_deal( $product ) {
	$id = absint( get_theme_mod( 'islabeya_home_day_deal', 0 ) );
	return $id && $id === $product->get_id();
}

/**
 * Sanea el producto de la "Oferta del día": solo un producto publicado.
 *
 * @param mixed $value ID recibido.
 * @return int
 */
function islabeya_sanitize_day_deal( $value ) {
	$id = absint( $value );
	return ( $id && 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) ? $id : 0;
}

/**
 * Contenedor vacío (cacheable) de los IDs de producto del carrito. Lo rellena el fragmento.
 */
function islabeya_cart_ids_placeholder() {
	if ( islabeya_uses_site_chrome() ) {
		echo '<span id="islabeya-cart-ids" data-ids="[]" data-keys="{}" data-pending hidden></span>';
	}
}
add_action( 'wp_footer', 'islabeya_cart_ids_placeholder' );

/**
 * Fragmento con los IDs de los productos del carrito (en las variaciones, el padre y la variación). C-4.
 *
 * @param array $fragments Fragmentos.
 * @return array
 */
function islabeya_cart_ids_fragment( $fragments ) {
	$ids  = array();
	$keys = array(); // Producto => clave de su línea, para la papelera (ACLARAR-123).
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $key => $item ) {
		foreach ( array_filter( array( (int) $item['product_id'], (int) $item['variation_id'] ) ) as $id ) {
			$ids[] = $id;
			$keys += array( $id => $key );
		}
	}
	$fragments['span#islabeya-cart-ids'] = '<span id="islabeya-cart-ids" data-ids="' . esc_attr( wp_json_encode( array_values( array_unique( $ids ) ) ) ) . '" data-keys="' . esc_attr( wp_json_encode( (object) $keys ) ) . '" hidden></span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'islabeya_cart_ids_fragment' );

/**
 * Encola la tarjeta donde se pinta la cabecera nueva (puede salir en cualquier listado, bloque o la ficha).
 */
function islabeya_enqueue_product_card() {
	if ( ! islabeya_uses_site_chrome() || ! function_exists( 'WC' ) ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-product-card', $uri . '/assets/css/product-card.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/product-card.css' ) );
	// jQuery solo por los eventos de WooCommerce (added_to_cart, wc_fragments_*), C-4.
	wp_enqueue_script(
		'islabeya-product-card',
		$uri . '/assets/js/product-card.js',
		array( 'jquery', 'islabeya-core' ),
		islabeya_asset_version( 'assets/js/product-card.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	if ( is_user_logged_in() ) {
		wp_localize_script(
			'islabeya-product-card',
			'islabeyaCard',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'add'     => __( 'Agregar a favoritos', 'temaislabeya' ),
				'remove'  => __( 'Quitar de favoritos', 'temaislabeya' ),
				/* translators: %d: número de favoritos. */
				'favOne'  => _n( 'Favoritos, %d guardado', 'Favoritos, %d guardados', 1, 'temaislabeya' ),
				/* translators: %d: número de favoritos. */
				'favMany' => _n( 'Favoritos, %d guardado', 'Favoritos, %d guardados', 2, 'temaislabeya' ),
				'error'   => __( 'No se pudo actualizar favoritos', 'temaislabeya' ),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_product_card', 20 );

/**
 * Icono de carrito de trazo de los botones de la tarjeta (REF: svg.ib-ctai, el mismo trazo que la cabecera).
 *
 * @param string $classes Clases.
 */
function islabeya_cart_icon( $classes ) {
	printf(
		'<svg class="%s" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.5 3.5h2.4l2.4 11.1a1.6 1.6 0 0 0 1.6 1.3h8.7a1.6 1.6 0 0 0 1.6-1.2l1.8-7.4H5.6"></path><circle cx="9.6" cy="20" r="1.5"></circle><circle cx="17.6" cy="20" r="1.5"></circle></svg>',
		esc_attr( $classes )
	);
}
