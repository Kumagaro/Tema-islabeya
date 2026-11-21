<?php
/**
 * Formato de importe "€1.961,00 EUR" (DV-15): el símbolo y los separadores son los ajustes de WooCommerce
 * (punto de miles y coma decimal, TE de despliegue); aquí solo se añade el código de moneda detrás. Cumple D15.
 *
 * @see DV-15, ACLARAR-85
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Añade " EUR" (el código de la moneda de la tienda) al formato de precio, en toda la web y en los correos.
 *
 * @param string $format Formato de WooCommerce (%1$s símbolo, %2$s importe).
 * @return string
 */
function islabeya_price_format( $format ) {
	return $format . '&nbsp;' . get_woocommerce_currency();
}
add_filter( 'woocommerce_price_format', 'islabeya_price_format' );
