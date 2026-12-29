<?php
/**
 * Productos de una sola unidad por pedido (opción «Vendido individualmente» de WooCommerce, que es quien lo impone):
 * en la ficha y en el carrito no hay selector de cantidad, solo este indicador.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indicador «Solo 1 unidad por pedido».
 */
function islabeya_solo_una_unidad() {
	?>
	<span class="islabeya-solo-una"><?php islabeya_icon( 'circle-exclamation' ); ?><?php esc_html_e( 'Solo 1 unidad por pedido', 'temaislabeya' ); ?></span>
	<?php
}
