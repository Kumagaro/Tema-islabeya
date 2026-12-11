<?php
/**
 * Panel del vendedor de Dokan (WP-H3): pedidos y retiros con el estilo del tema.
 *
 * Aquí solo hay lo que comparten las plantillas `dokan/orders/*` y `dokan/withdraw/*`: encolado de la hoja y el script
 * propios (solo en esas pantallas), el diálogo de confirmación, ayudantes de presentación (fecha en español, estado,
 * resumen de entrega, destinatario) y la salida del carnet. El backend de Dokan no se toca: las plantillas conservan
 * sus acciones, nonces y nombres de campo.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es una pantalla de pedidos o retiros del panel con la estructura del tema?
 *
 * @return bool
 */
function islabeya_ord_is_screen() {
	if ( ! function_exists( 'islabeya_dokan_shell_enabled' ) || ! islabeya_dokan_shell_enabled() ) {
		return false;
	}
	foreach ( array( 'orders', 'withdraw', 'withdraw-requests', 'reverse-withdrawal' ) as $var ) {
		if ( false !== get_query_var( $var, false ) ) {
			return true;
		}
	}
	return false;
}

/**
 * ¿Es el detalle de un pedido (lleva datos personales del destinatario)?
 *
 * @return bool
 */
function islabeya_ord_is_detail() {
	return islabeya_ord_is_screen() && false !== get_query_var( 'orders', false ) && isset( $_GET['order_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo decide cabeceras de caché.
}

/**
 * Hoja y script de pedidos y retiros: solo en esas pantallas, después de los del panel (H1).
 */
function islabeya_ord_assets() {
	if ( ! islabeya_ord_is_screen() ) {
		return;
	}
	$uri = get_template_directory_uri();
	islabeya_enqueue_select();
	wp_enqueue_style( 'islabeya-dokan-orders', $uri . '/assets/css/dokan-orders.css', array( 'islabeya-dokan-dashboard', 'islabeya-select' ), islabeya_asset_version( 'assets/css/dokan-orders.css' ) );
	wp_enqueue_script(
		'islabeya-dokan-orders',
		$uri . '/assets/js/dokan-orders.js',
		array( 'islabeya-core' ),
		islabeya_asset_version( 'assets/js/dokan-orders.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'islabeya-dokan-orders',
		'islabeyaOrders',
		array(
			'noneSelected'   => __( 'Elige al menos un pedido de la lista.', 'temaislabeya' ),
			'noAction'       => __( 'Elige la acción que quieres aplicar.', 'temaislabeya' ),
			'dateOrder'      => __( 'La fecha «Hasta» no puede ser anterior a «Desde».', 'temaislabeya' ),
			'noteEmpty'      => __( 'Escribe la nota antes de añadirla.', 'temaislabeya' ),
			'amountEmpty'    => __( 'Escribe el importe que quieres retirar.', 'temaislabeya' ),
			'amountInvalid'  => __( 'Escribe un importe válido, mayor que cero.', 'temaislabeya' ),
			'amountTooHigh'  => __( 'El importe es mayor que tu saldo disponible.', 'temaislabeya' ),
			/* translators: %s: importe mínimo con moneda. */
			'amountMin'      => __( 'El importe mínimo para retirar es %s.', 'temaislabeya' ),
			'statusUpdated'  => __( 'Estado del pedido actualizado', 'temaislabeya' ),
			'noteAdded'      => __( 'Nota añadida', 'temaislabeya' ),
			'trackingAdded'  => __( 'Seguimiento añadido', 'temaislabeya' ),
			'defaultConfirm' => __( '¿Quieres continuar?', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_ord_assets', 102 );

/**
 * Diálogo de confirmación del tema (acciones de fila, cancelar un retiro): el texto lo pone el script.
 */
function islabeya_ord_print_confirm_dialog() {
	if ( ! islabeya_ord_is_screen() ) {
		return;
	}
	get_template_part(
		'template-parts/components/dialog',
		null,
		array(
			'id'        => 'islabeya-ord-confirm',
			'icon'      => 'circle-exclamation',
			'icon_size' => 36,
			'title'     => __( 'Confirma la acción', 'temaislabeya' ),
			'text'      => __( '¿Quieres continuar?', 'temaislabeya' ),
			'actions'   => array(
				array(
					'label'   => __( 'Cancelar', 'temaislabeya' ),
					'variant' => 'secondary',
				),
				array(
					'label'   => __( 'Confirmar', 'temaislabeya' ),
					'variant' => 'primary',
					'value'   => 'confirm',
				),
			),
		)
	);
}
add_action( 'wp_footer', 'islabeya_ord_print_confirm_dialog', 6 );

/**
 * El detalle de un pedido lleva datos personales (y el carnet, para quien puede verlo): nunca en cachés.
 */
function islabeya_ord_no_cache() {
	if ( islabeya_ord_is_detail() ) {
		nocache_headers();
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- constante que leen los plugins de caché.
		}
	}
}
add_action( 'template_redirect', 'islabeya_ord_no_cache', 5 );

/**
 * El detalle de pedido del tema muestra el carnet él mismo (islabeya_order_carnet_for_viewer()): se quita la salida
 * por defecto de inc/carnet-crypto.php, que lo imprimiría dos veces.
 */
function islabeya_ord_replace_default_carnet() {
	remove_action( 'dokan_order_detail_after_order_items', 'islabeya_dokan_mostrar_carnet' );
}
add_action( 'init', 'islabeya_ord_replace_default_carnet', 20 );

/**
 * Textos de Dokan Lite que su traducción al español no cubre y que salen en estas pantallas (errores, avisos).
 *
 * @param string $translation Traducción.
 * @param string $text        Texto original.
 * @param string $domain      Dominio.
 * @return string
 */
function islabeya_ord_gettext( $translation, $text, $domain ) {
	static $map = null;
	if ( 'dokan-lite' !== $domain || ! islabeya_ord_is_screen() ) {
		return $translation;
	}
	if ( null === $map ) {
		$map = array(
			'No order data found with given order id.'   => __( 'No se encontró ningún pedido con ese número.', 'temaislabeya' ),
			'No orders found'                            => __( 'No se encontraron pedidos.', 'temaislabeya' ),
			'No pending withdraw request'                => __( 'No tienes solicitudes de retiro pendientes.', 'temaislabeya' ),
			'Sorry, no transactions were found!'         => __( 'Todavía no hay retiros con este estado.', 'temaislabeya' ),
			'You do not have any approved withdraw yet.' => __( 'Todavía no tienes ningún retiro aprobado.', 'temaislabeya' ),
			/* translators: 1: importe, 2: fecha, 3: método. */
			'%1$s on %2$s to %3$s'                       => __( '%1$s el %2$s, con %3$s', 'temaislabeya' ),
		);
	}
	return $map[ $text ] ?? $translation;
}
add_filter( 'gettext', 'islabeya_ord_gettext', 20, 3 );

/**
 * Fecha del pedido en español: «10 dic 2026, 14:30».
 *
 * @param WC_Order $order Pedido.
 * @return array{iso:string,label:string,day:string}
 */
function islabeya_ord_date( $order ) {
	$created = $order->get_date_created();
	if ( ! $created ) {
		return array(
			'iso'   => '',
			'label' => __( 'Sin fecha', 'temaislabeya' ),
			'day'   => '',
		);
	}
	$ts = $created->getTimestamp();
	return array(
		'iso'   => wp_date( 'c', $ts ),
		'label' => wp_date( 'j M Y, H:i', $ts ),
		'day'   => wp_date( 'j M Y', $ts ),
	);
}

/**
 * Insignia del estado de un pedido (color y texto; el color nunca es lo único: va el nombre del estado).
 *
 * @param string $status Estado con o sin el prefijo wc-.
 * @param bool   $label  Imprimir como <label> (lo que Dokan sustituye por AJAX al cambiar el estado).
 * @return string HTML escapado.
 */
function islabeya_ord_status_badge( $status, $label = false ) {
	$slug = 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
	$tone = islabeya_dsh_status_tone( $slug );
	return sprintf(
		'<%1$s class="islabeya-ord-badge islabeya-ord-badge--%2$s%3$s">%4$s</%1$s>',
		$label ? 'label' : 'span',
		esc_attr( $tone ),
		$label ? ' dokan-label dokan-label-islabeya-' . esc_attr( $tone ) : '',
		esc_html( wc_get_order_status_name( $slug ) )
	);
}

/**
 * Dokan devuelve la insignia nueva (`<label class="dokan-label dokan-label-…">`) al cambiar el estado por AJAX: la clase
 * de color pasa a ser la del tema, la misma que pinta islabeya_ord_status_badge().
 *
 * @param string $css    Clase de Dokan (success, danger…).
 * @param string $status Estado, con o sin wc-.
 * @return string
 */
function islabeya_ord_status_class( $css, $status ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $css;
	}
	$slug = 0 === strpos( (string) $status, 'wc-' ) ? substr( $status, 3 ) : (string) $status;
	return 'islabeya-' . islabeya_dsh_status_tone( $slug );
}
add_filter( 'dokan_get_order_status_class', 'islabeya_ord_status_class', 10, 2 );

/**
 * Entrega real de un pedido en una línea de resumen para el listado: recogida, domicilio, transportista o mixto.
 *
 * @param WC_Order $order Pedido.
 * @return array{icon:string,label:string}
 */
function islabeya_ord_delivery_summary( $order ) {
	static $cache = array();
	$key          = $order->get_id();
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$pickups = 0;
	$others  = 0;
	$text    = '';
	foreach ( $order->get_items( 'line_item' ) as $item ) {
		$ship = islabeya_order_line_shipping( $item, $order );
		if ( $ship['pickup'] ) {
			++$pickups;
		} else {
			++$others;
			$text = '' === $text ? $ship['text'] : $text;
		}
	}
	if ( $pickups && $others ) {
		$out = array(
			'icon'  => 'truck-fast',
			'label' => __( 'Mixto: recogida y envío', 'temaislabeya' ),
		);
	} elseif ( $pickups ) {
		$out = array(
			'icon'  => 'store',
			'label' => __( 'Recogida en local', 'temaislabeya' ),
		);
	} else {
		$out = array(
			'icon'  => 'truck-fast',
			'label' => '' !== $text ? $text : __( 'Envío a domicilio', 'temaislabeya' ),
		);
	}
	$cache[ $key ] = $out;
	return $out;
}

/**
 * Datos del destinatario para la entrega. Los subpedidos de Dokan no copian algunos campos de envío: lo que falta se
 * toma del pedido padre (es el mismo destinatario). Nunca incluye el carnet (ver islabeya_order_carnet_for_viewer()).
 *
 * @param WC_Order $order Pedido.
 * @return array<string,string> Clave => valor ('' si no hay).
 */
function islabeya_ord_recipient( $order ) {
	$parent = $order->get_parent_id() ? wc_get_order( $order->get_parent_id() ) : null;
	$read   = static function ( $getter ) use ( $order, $parent ) {
		$value = trim( (string) $getter( $order ) );
		return '' === $value && $parent ? trim( (string) $getter( $parent ) ) : $value;
	};
	$place  = islabeya_track_place( $order );
	if ( '' === $place['province'] && $parent ) {
		$place = islabeya_track_place( $parent );
	}
	$name = trim( $read( static fn( $o ) => $o->get_shipping_first_name() ) . ' ' . $read( static fn( $o ) => $o->get_shipping_last_name() ) );
	if ( '' === $name ) {
		$name = trim( $order->get_formatted_billing_full_name() );
	}
	return array(
		'name'         => $name,
		'address'      => trim( $read( static fn( $o ) => $o->get_shipping_address_1() ) . ' ' . $read( static fn( $o ) => $o->get_shipping_address_2() ) ),
		'province'     => (string) $place['province'],
		'municipality' => (string) $place['municipality'],
		'house'        => $read( static fn( $o ) => $o->get_meta( '_shipping_house_number' ) ),
		'phone'        => $read( static fn( $o ) => $o->get_shipping_phone() ? $o->get_shipping_phone() : $o->get_meta( '_shipping_phone' ) ),
	);
}

/**
 * Etiqueta y estado de una solicitud de retiro de Dokan.
 *
 * @param int $status Código (0 pendiente, 1 aprobado, 2 cancelado).
 * @return array{label:string,tone:string}
 */
function islabeya_ord_withdraw_status( $status ) {
	switch ( (int) $status ) {
		case 1:
			return array(
				'label' => __( 'Aprobado', 'temaislabeya' ),
				'tone'  => 'ok',
			);
		case 2:
			return array(
				'label' => __( 'Cancelado', 'temaislabeya' ),
				'tone'  => 'bad',
			);
		default:
			return array(
				'label' => __( 'Pendiente de revisión', 'temaislabeya' ),
				'tone'  => 'warn',
			);
	}
}

/**
 * Fecha de un retiro en español.
 *
 * @param string $date Fecha de Dokan (MySQL).
 * @return string
 */
function islabeya_ord_withdraw_date( $date ) {
	if ( ! is_string( $date ) || ! strtotime( $date ) ) {
		return '';
	}
	return wp_date( 'j M Y, H:i', dokan_current_datetime()->modify( $date )->getTimestamp() );
}
