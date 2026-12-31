<?php
/**
 * Avisos de éxito de WooCommerce: el dueño no quiere ninguno a la vista. Solo queda la señal de «añadido al
 * carrito» (el que trae «Ver carrito»), que core.js convierte en el aviso breve del tema, como en las tarjetas.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package IslaBeya
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

foreach ( (array) $notices as $islabeya_notice ) {
	if ( false !== strpos( (string) $islabeya_notice['notice'], 'wc-forward' ) ) {
		echo '<span data-islabeya-added hidden></span>';
		return;
	}
}
