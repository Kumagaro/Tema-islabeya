<?php
/**
 * Productos «solo consulta» (meta `_islabeya_consulta` = yes, p. ej. las piezas Sako): no se pueden comprar ni añadir
 * al carrito por ninguna vía (formulario, `?add-to-cart=`, AJAX ni Store API) y su botón lleva a WhatsApp.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es un producto de solo consulta?
 *
 * @param WC_Product|int $product Producto, variación o ID.
 * @return bool
 */
function islabeya_is_consulta( $product ): bool {
	$product = wc_get_product( $product );
	if ( ! $product ) {
		return false;
	}
	return 'yes' === get_post_meta( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(), '_islabeya_consulta', true );
}

// Cubre ?add-to-cart=ID, add_to_cart AJAX, Store API y «Comprar ahora»: todos validan is_purchasable().
add_filter(
	'woocommerce_is_purchasable',
	static function ( $purchasable, $product ) {
		return $purchasable && ! islabeya_is_consulta( $product );
	},
	20,
	2
);

/**
 * Datos de consulta de un producto: enlace de WhatsApp, envío aparte y avisos.
 *
 * @param WC_Product $product Producto.
 * @return array{wa:string,envio_usd:float,envio_eur:float,aviso:string}
 */
function islabeya_consulta_info( $product ): array {
	$usd   = (float) get_post_meta( $product->get_id(), '_islabeya_envio_usd', true );
	$eur   = $usd > 0 ? islabeya_kits_usd_to_eur( $usd ) : 0.0;
	$price = html_entity_decode( wp_strip_all_tags( wc_price( (float) $product->get_price() ) ), ENT_QUOTES, 'UTF-8' );
	$kit   = json_decode( (string) get_post_meta( $product->get_id(), '_islabeya_kit', true ), true );
	$lines = array( sprintf( 'Hola, quiero consultar la disponibilidad y el envío a Cuba de: %s.', $product->get_name() ) );
	if ( ! empty( $kit['potencia_w'] ) ) {
		$lines[] = 'Potencia: ' . str_replace( '.', ',', (string) ( $kit['potencia_w'] / 1000 ) ) . ' kW';
	}
	if ( ! empty( $kit['capacidad_wh'] ) ) {
		$lines[] = 'Capacidad: ' . str_replace( '.', ',', (string) ( $kit['capacidad_wh'] / 1000 ) ) . ' kWh';
	}
	$lines[] = 'Precio de referencia: ' . str_replace( "\xc2\xa0", ' ', $price );
	$lines[] = '¿Está disponible y cuándo podría llegar a Cuba? Gracias.';
	$wa      = islabeya_kits_wa_url( implode( "\n", $lines ) );
	return array(
		'wa'        => $wa,
		'envio_usd' => $usd,
		'envio_eur' => $eur,
		'aviso'     => $wa ? __( 'Disponibilidad y envío a confirmar por WhatsApp', 'temaislabeya' ) : __( 'Disponibilidad y envío a confirmar', 'temaislabeya' ),
	);
}

/**
 * Enlace de WhatsApp con el mensaje de consulta del producto ('' si no hay número configurado).
 *
 * @param WC_Product $product Producto.
 * @return string
 */
function islabeya_consulta_wa_url( $product ): string {
	return islabeya_consulta_info( $product )['wa'];
}

/**
 * HTML de la línea «Envío a Cuba aparte: X USD ≈ Y €» ('' si el envío no consta).
 *
 * @param array $info Resultado de islabeya_consulta_info().
 * @return string
 */
function islabeya_consulta_envio_html( array $info ): string {
	if ( $info['envio_usd'] <= 0 ) {
		return '';
	}
	return sprintf(
		/* translators: 1: dólares, 2: euros con formato */
		esc_html__( 'Envío a Cuba aparte: %1$s ≈ %2$s', 'temaislabeya' ),
		'<strong>' . esc_html( wc_format_localized_price( $info['envio_usd'] ) ) . ' USD</strong>',
		'<strong>' . wp_kses_post( wc_price( $info['envio_eur'] ) ) . '</strong>'
	);
}
