<?php
/**
 * Avisos informativos de WooCommerce: como los de éxito, aviso breve del tema. Fuera los que repiten lo que ya se ve:
 * estados vacíos con «Ver productos», «¿Tienes un cupón?» y «¿Ya eres cliente?».
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package IslaBeya
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

foreach ( (array) $notices as $islabeya_notice ) {
	if ( ! preg_match( '/wc-forward|showlogin|showcoupon/', (string) $islabeya_notice['notice'] ) ) {
		echo '<div class="woocommerce-info islabeya-aviso" hidden>' . wc_kses_notice( $islabeya_notice['notice'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_kses_notice.
	}
}
