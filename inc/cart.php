<?php
/**
 * Carrito lateral (RF-215, DT-08): cajón pintado con los fragmentos de WooCommerce y contrato
 * `islabeya_cart_update` para cambiar cantidades y eliminar líneas.
 *
 * - El cajón se imprime vacío en el pie (HTML cacheable, RA-16); su contenido y el nonce `islabeya_cart`
 *   llegan en el fragmento `div.islabeya-cart__body`, que no se cachea.
 * - Las cantidades y las eliminaciones se validan en servidor con `woocommerce_update_cart_validation`
 *   (D8, D10). El subtotal lo calcula WooCommerce (Art. II).
 * - Sin JS no hay cajón: los enlaces llevan a la página del carrito (T043).
 *
 * @see RF-215, RF-222, DT-08, DV-03, DV-07, DV-15, ACLARAR-123, T042
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contenido del cajón para el carrito actual (cabecera, líneas y pie, o estado vacío).
 *
 * @return string HTML.
 */
function islabeya_cart_drawer_body() {
	ob_start();
	get_template_part( 'template-parts/cart/drawer-body' );
	return (string) ob_get_clean();
}

/**
 * Cajón vacío en el pie: se rellena con los fragmentos.
 */
function islabeya_print_cart_drawer() {
	if ( ! islabeya_uses_site_chrome() || ! function_exists( 'WC' ) ) {
		return;
	}
	?>
	<div id="islabeya-cart" class="islabeya-drawer islabeya-cart" data-open="false" data-islabeya-keep>
		<div class="islabeya-drawer__backdrop" data-islabeya-dialog-close="" aria-hidden="true"></div>
		<aside class="islabeya-cart__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Carrito', 'temaislabeya' ); ?>" tabindex="-1" data-islabeya-dialog-box>
			<div class="islabeya-cart__body" data-nonce=""></div>
		</aside>
	</div>
	<?php
	get_template_part(
		'template-parts/components/dialog',
		null,
		array(
			'id'        => 'islabeya-cart-remove-dialog',
			'wide'      => true,
			'icon'      => 'trash-can-regular',
			'icon_tone' => 'danger',
			'title'     => __( '¿Estás seguro de que quieres eliminar el producto del carrito?', 'temaislabeya' ),
			'text'      => '<strong data-islabeya-cart-remove-name></strong>',
			'actions'   => array(
				array(
					'label'   => __( 'Cancelar', 'temaislabeya' ),
					'variant' => 'secondary',
				),
				array(
					'label'   => __( 'Eliminar', 'temaislabeya' ),
					'variant' => 'danger',
					'value'   => 'confirm',
					'icon'    => 'trash-can-regular',
				),
			),
		)
	);
}
add_action( 'wp_footer', 'islabeya_print_cart_drawer', 7 );

/**
 * Fragmento del cajón (con el nonce del contrato, que nunca va en HTML cacheado).
 *
 * @param array $fragments Fragmentos.
 * @return array
 */
function islabeya_cart_drawer_fragment( $fragments ) {
	$fragments['div.islabeya-cart__body'] = '<div class="islabeya-cart__body" data-nonce="' . esc_attr( wp_create_nonce( 'islabeya_cart' ) ) . '">' . islabeya_cart_drawer_body() . '</div>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'islabeya_cart_drawer_fragment' );

/**
 * Responde con un error del contrato y termina.
 *
 * @param string $message Mensaje para el cliente.
 * @param int    $status  Código HTTP.
 */
function islabeya_cart_error( $message, $status = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $status );
}

/**
 * Contrato `islabeya_cart_update` (§5.1 de la spec 003): cambia la cantidad de una línea o la elimina (0).
 */
function islabeya_ajax_cart_update() {
	if ( ! check_ajax_referer( 'islabeya_cart', 'nonce', false ) ) {
		islabeya_cart_error( __( 'La página caducó. Recárgala e inténtalo de nuevo.', 'temaislabeya' ), 403 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verificado arriba.
	$key      = isset( $_POST['cart_item_key'] ) ? sanitize_key( wp_unslash( $_POST['cart_item_key'] ) ) : '';
	$quantity = isset( $_POST['quantity'] ) ? filter_var( wp_unslash( $_POST['quantity'] ), FILTER_VALIDATE_INT ) : false;
	// phpcs:enable
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) || false === $quantity || $quantity < 0 || $quantity > 999 ) {
		islabeya_cart_error( __( 'No hemos podido procesar la petición. Recarga la página e inténtalo de nuevo.', 'temaislabeya' ) );
	}
	$cart = WC()->cart;
	$item = $cart ? $cart->get_cart_item( $key ) : array();
	if ( ! $item ) {
		islabeya_cart_error( __( 'Ese producto ya no está en tu carrito.', 'temaislabeya' ), 404 );
	}

	if ( 0 === $quantity ) {
		$cart->remove_cart_item( $key );
	} else {
		// Reglas de compra (D8, D10): las del tema y las de WooCommerce, como en la página del carrito.
		$valid = apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $quantity ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WooCommerce.
		$stock = $item['data'] instanceof WC_Product ? $item['data']->get_max_purchase_quantity() : -1;
		if ( $valid && $stock > 0 && $quantity > $stock ) {
			/* translators: 1: número de unidades, 2: producto. */
			wc_add_notice( sprintf( __( 'Puedes comprar como máximo %1$d unidades de %2$s.', 'temaislabeya' ), $stock, $item['data']->get_name() ), 'error' );
			$valid = false;
		}
		if ( ! $valid ) {
			$errors = wc_get_notices( 'error' );
			wc_clear_notices();
			$message = $errors ? wp_strip_all_tags( is_array( $errors[0] ) ? $errors[0]['notice'] : $errors[0] ) : __( 'No hemos podido cambiar la cantidad.', 'temaislabeya' );
			islabeya_cart_error( $message, 422 );
		}
		$cart->set_quantity( $key, $quantity, true );
	}
	wc_clear_notices();

	wp_send_json_success(
		array(
			'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WooCommerce (C-4).
			'cart_hash' => $cart->get_cart_hash(),
		)
	);
}
add_action( 'wp_ajax_islabeya_cart_update', 'islabeya_ajax_cart_update' );
add_action( 'wp_ajax_nopriv_islabeya_cart_update', 'islabeya_ajax_cart_update' );

/**
 * Estilos y JS del cajón donde se pinta la cabecera del tema.
 */
function islabeya_enqueue_cart() {
	if ( ! islabeya_uses_site_chrome() || ! function_exists( 'WC' ) ) {
		return;
	}
	// El cart.js de WooCommerce dejaba «Actualizar carrito» siempre deshabilitado (la línea no es .cart_item) y su AJAX
	// no refresca nuestro subtotal: el formulario se envía normal y la página de destino avisa.
	wp_dequeue_script( 'wc-cart' );
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-cart', $uri . '/assets/css/cart.css', array( 'islabeya-header' ), islabeya_asset_version( 'assets/css/cart.css' ) );
	wp_enqueue_script(
		'islabeya-cart',
		$uri . '/assets/js/cart.js',
		array( 'jquery', 'islabeya-core', 'wc-cart-fragments' ),
		islabeya_asset_version( 'assets/js/cart.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'islabeya-cart',
		'islabeyaCart',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'cartUrl' => wc_get_cart_url(),
			'removed' => __( 'Quitado del carrito', 'temaislabeya' ),
			'deleted' => __( 'Producto eliminado del carrito', 'temaislabeya' ),
			'error'   => __( 'No se pudo actualizar el carrito', 'temaislabeya' ),
			/* translators: 1: producto, 2: unidades. */
			'qtyNow'  => __( 'Cantidad de %1$s: %2$s', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_cart', 20 );

/**
 * La página del carrito no se indexa (RF-215.CA4, RNF-205), con Yoast o sin él.
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_cart_page_wpseo_robots( $robots ) {
	return function_exists( 'is_cart' ) && is_cart() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_cart_page_wpseo_robots' );

/**
 * Lo mismo sin Yoast.
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_cart_page_wp_robots( $robots ) {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'islabeya_cart_page_wp_robots' );

// El estado vacío del tema (woocommerce/cart/cart-empty.php) ya dice "Tu carrito está vacío".
remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
