<?php
/**
 * Seguimiento de pedido (RF-227, DV-17, Art. VIII.10, RA-16): límite de intentos por IP, mismo error exista o
 * no el pedido, página fuera de caché y sin indexar, y datos permitidos del resultado (H-12: nunca nombre,
 * teléfono, correo, carnet ni dirección exacta). Usa el código corto y el nonce nativos de WooCommerce.
 *
 * Limitación: la IP es REMOTE_ADDR. No se confía en CF-Connecting-IP porque no se puede comprobar que la petición
 * venga de Cloudflare; si en producción REMOTE_ADDR fuese el proxy, todos compartirían contador (TE: comprobarlo).
 *
 * @see RF-227, DV-17, T048
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_TRACK_MAX_FAILS = 5;
const ISLABEYA_TRACK_WINDOW    = 15 * MINUTE_IN_SECONDS;

/**
 * ¿Es la página de seguimiento? Por su slug o por contener el código corto.
 *
 * @return bool
 */
function islabeya_is_tracking_page() {
	if ( ! is_page() ) {
		return false;
	}
	return is_page( 'order-tracking' ) || has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'woocommerce_order_tracking' );
}

/**
 * Páginas con datos del pedido (seguimiento, pedido recibido y pago pendiente): fuera de caché y sin indexar (T047).
 *
 * @return bool
 */
function islabeya_is_private_order_page() {
	return islabeya_is_tracking_page() || ( function_exists( 'is_order_received_page' ) && ( is_order_received_page() || is_checkout_pay_page() ) );
}

/**
 * Clave del contador: huella con sal de la IP (nunca la IP en claro, Art. VIII.10).
 *
 * @param string $ip IP del visitante.
 * @return string
 */
function islabeya_track_key( $ip ) {
	return 'islabeya_track_' . hash_hmac( 'sha256', $ip, wp_salt() . 'islabeya_track' );
}

/**
 * Clave del visitante actual.
 *
 * @return string
 */
function islabeya_track_current_key() {
	return islabeya_track_key( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
}

/**
 * ¿Superó los intentos fallidos?
 *
 * @param string $key Clave del contador.
 * @return bool
 */
function islabeya_track_is_blocked( $key ) {
	return (int) get_transient( $key ) >= ISLABEYA_TRACK_MAX_FAILS;
}

/**
 * Suma un intento fallido. Cada fallo renueva los 15 minutos (ventana deslizante); un acierto no suma.
 *
 * @param string $key Clave del contador.
 */
function islabeya_track_add_fail( $key ) {
	set_transient( $key, (int) get_transient( $key ) + 1, ISLABEYA_TRACK_WINDOW );
}

/**
 * Correo en minúsculas y sin espacios, para compararlo.
 *
 * @param string $email Correo.
 * @return string
 */
function islabeya_track_normalize_email( $email ) {
	return strtolower( trim( (string) sanitize_email( $email ) ) );
}

/**
 * Busca el pedido que coincide con el número y el correo; null si no hay. Compara siempre, exista o no.
 *
 * @param string $number Número de pedido (admite «#»).
 * @param string $email  Correo.
 * @return WC_Order|null
 */
function islabeya_track_find_order( $number, $email ) {
	$number = ltrim( trim( $number ), '#' );
	$order  = ctype_digit( $number ) ? wc_get_order( apply_filters( 'woocommerce_shortcode_order_tracking_order_id', $number ) ) : false; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- filtro de WooCommerce.
	$real   = $order instanceof WC_Order && ! $order->has_status( 'checkout-draft' ) ? $order->get_billing_email() : '';
	$same   = hash_equals( islabeya_track_normalize_email( $real ) . '|', islabeya_track_normalize_email( $email ) . '|' );
	return $same && '' !== $real ? $order : null;
}

/**
 * Resuelve una consulta. Estados: `form` (sin envío), `invalid` (faltan campos), `error`, `limit` y `ok`.
 *
 * @param string $number Número de pedido.
 * @param string $email  Correo.
 * @param string $key    Clave del contador.
 * @return array{state: string, order: ?WC_Order}
 */
function islabeya_track_resolve( $number, $email, $key ) {
	if ( islabeya_track_is_blocked( $key ) ) {
		return array(
			'state' => 'limit',
			'order' => null,
		);
	}
	if ( '' === trim( $number ) || '' === trim( $email ) ) {
		return array(
			'state' => 'invalid',
			'order' => null,
		);
	}
	$order = islabeya_track_find_order( $number, $email );
	if ( ! $order ) {
		islabeya_track_add_fail( $key );
	}
	return array(
		'state' => $order ? 'ok' : 'error',
		'order' => $order,
	);
}

/**
 * Resultado de la petición actual (se calcula una sola vez, antes de la salida, para poder enviar el 429).
 *
 * @param array|null $set Para fijar el resultado.
 * @return array{state: string, order: ?WC_Order}
 */
function islabeya_track_request( $set = null ) {
	static $result = array(
		'state' => 'form',
		'order' => null,
	);
	if ( null !== $set ) {
		$result = $set;
	}
	return $result;
}

/**
 * Cabeceras (también en pedido recibido y pago), 429 y procesado del formulario (POST con el nonce nativo de WooCommerce).
 */
function islabeya_track_init() {
	if ( ! islabeya_is_private_order_page() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- constante de las cachés.
	}
	header( 'Cache-Control: no-store, private' );
	header( 'Pragma: no-cache' );
	if ( ! islabeya_is_tracking_page() ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- el nonce se comprueba en la condición.
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['orderid'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-order-tracking-nonce'] ?? '' ) ), 'woocommerce-order_tracking' ) ) {
		islabeya_track_request(
			array(
				'state' => 'error',
				'order' => null,
			)
		);
		return;
	}
	$result = islabeya_track_resolve(
		wc_clean( wp_unslash( $_POST['orderid'] ) ),
		wp_unslash( $_POST['order_email'] ?? '' ),
		islabeya_track_current_key()
	);
	// phpcs:enable
	islabeya_track_request( $result );
	if ( 'limit' === $result['state'] ) {
		status_header( 429 );
		header( 'Retry-After: ' . ISLABEYA_TRACK_WINDOW );
	}
}
add_action( 'template_redirect', 'islabeya_track_init', 5 );

/**
 * Código corto propio con el mismo nonce, campos y gancho que el nativo; el error es siempre el mismo.
 *
 * @param array $atts Atributos.
 * @return string
 */
function islabeya_track_shortcode( $atts ) {
	return WC_Shortcodes::shortcode_wrapper( 'islabeya_track_output', $atts );
}

/**
 * Pinta el formulario o el resultado.
 */
function islabeya_track_output() {
	$result = islabeya_track_request();
	if ( 'ok' === $result['state'] ) {
		do_action( 'woocommerce_track_order', $result['order']->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de WooCommerce.
		wc_get_template( 'order/tracking.php', array( 'order' => $result['order'] ) );
		return;
	}
	wc_get_template( 'order/form-tracking.php', array( 'state' => $result['state'] ) );
}
add_action(
	'init',
	static function () {
		add_shortcode( 'woocommerce_order_tracking', 'islabeya_track_shortcode' );
	},
	20
);

/**
 * Texto del error de un estado; vacío si no hay.
 *
 * @param string $state Estado de la consulta.
 * @return string
 */
function islabeya_track_message( $state ) {
	$texts = array(
		'error'   => __( 'No encontramos un pedido con esos datos. Revisa el número y el correo.', 'temaislabeya' ),
		'limit'   => __( 'Has hecho demasiados intentos. Vuelve a probar en unos minutos.', 'temaislabeya' ),
		'invalid' => __( 'Escribe el número de pedido y el correo electrónico.', 'temaislabeya' ),
	);
	return $texts[ $state ] ?? '';
}

/**
 * Estado del pedido para el visitante: texto, icono, paso de la cronología (0 si no aplica) y si es un problema.
 *
 * @param string $status Estado de WooCommerce sin el prefijo `wc-`.
 * @return array{label: string, step: int, problem: bool}
 */
function islabeya_track_status( $status ) {
	$map = array(
		'pending'    => array( __( 'Pendiente de pago', 'temaislabeya' ), 1, false ),
		'on-hold'    => array( __( 'En espera de confirmación del pago', 'temaislabeya' ), 1, false ),
		'processing' => array( __( 'En preparación', 'temaislabeya' ), 2, false ),
		'completed'  => array( __( 'Entregado', 'temaislabeya' ), 4, false ),
		'cancelled'  => array( __( 'Cancelado', 'temaislabeya' ), 0, true ),
		'refunded'   => array( __( 'Reembolsado', 'temaislabeya' ), 0, true ),
		'failed'     => array( __( 'Pago fallido', 'temaislabeya' ), 0, true ),
	);
	$row = $map[ $status ] ?? array( wc_get_order_status_name( $status ), 0, false );
	return array(
		'label'   => $row[0],
		'step'    => $row[1],
		'problem' => $row[2],
	);
}

/**
 * Entrega de una línea: recogida o envío (regla de islabeya_delivery_info; con la copia del transportista de R2).
 *
 * @param WC_Order_Item_Product $item     Línea del pedido.
 * @param int                   $province Provincia de entrega (term_id raíz de `provincia`); 0 si no hay.
 * @return array{icon: string, text: string, pickup: bool}
 */
function islabeya_track_line_delivery( $item, $province ) {
	$snapshot = $item->get_meta( '_islabeya_carrier_snapshot' );
	$product  = $item->get_product();
	if ( is_array( $snapshot ) && ! empty( $snapshot['carrier'] ) ) {
		return array(
			'icon'   => 'truck-fast',
			/* translators: %s: transportista. */
			'text'   => sprintf( __( 'Envío con %s', 'temaislabeya' ), $snapshot['carrier'] ),
			'pickup' => false,
		);
	}
	$pickup = $product ? 'recogida' === islabeya_delivery_info( $product, $province )['mode'] : 'recogida' === $item->get_meta( '_shipping_type' );
	return array(
		'icon'   => $pickup ? 'store' : 'truck-fast',
		'text'   => $pickup ? __( 'Recogida en tienda', 'temaislabeya' ) : __( 'Envío a domicilio', 'temaislabeya' ),
		'pickup' => $pickup,
	);
}

/**
 * Provincia y municipio de entrega del pedido (nada más de la dirección).
 *
 * @param WC_Order $order Pedido.
 * @return array{province: string, municipality: string, province_id: int}
 */
function islabeya_track_place( $order ) {
	$state  = $order->get_shipping_state();
	$states = $order->get_shipping_country() ? WC()->countries->get_states( $order->get_shipping_country() ) : array();
	$name   = is_array( $states ) && isset( $states[ $state ] ) ? $states[ $state ] : $state;
	$term   = $name ? get_term_by( 'name', $name, 'provincia' ) : false;
	while ( $term && $term->parent ) {
		$term = get_term( $term->parent, 'provincia' );
	}
	return array(
		'province'     => $name,
		'municipality' => $order->get_shipping_city(),
		'province_id'  => $term && ! is_wp_error( $term ) ? (int) $term->term_id : 0,
	);
}

/**
 * Sin indexar (RNF-205), con Yoast.
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_track_wpseo_robots( $robots ) {
	return islabeya_is_private_order_page() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_track_wpseo_robots' );

/**
 * Sin indexar, sin Yoast.
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_track_wp_robots( $robots ) {
	if ( islabeya_is_private_order_page() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'], $robots['nofollow'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'islabeya_track_wp_robots' );

/**
 * Hoja de estilos de la página (sustituye a seguimiento-pedido.css).
 */
function islabeya_track_enqueue() {
	if ( islabeya_is_tracking_page() ) {
		wp_enqueue_style( 'islabeya-tracking', get_template_directory_uri() . '/assets/css/tracking.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/tracking.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_track_enqueue', 20 );
