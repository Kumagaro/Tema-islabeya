<?php
/**
 * Avisos de éxito de WooCommerce: nunca como caja. Van ocultos y core.js los convierte en aviso breve del tema,
 * con sus enlaces («Deshacer»). El de «añadido al carrito» (trae «Ver carrito») sale como «Añadido al carrito».
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package IslaBeya
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

foreach ( (array) $notices as $islabeya_notice ) {
	if ( false !== strpos( (string) $islabeya_notice['notice'], 'wc-forward' ) ) {
		echo '<span data-islabeya-added hidden></span>';
	} else {
		echo '<div class="woocommerce-message islabeya-aviso" hidden>' . wc_kses_notice( $islabeya_notice['notice'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_kses_notice.
	}
}
