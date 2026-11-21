<?php
/**
 * Producto dentro de un bucle de WooCommerce: la tarjeta del tema (RF-212).
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}
?>
<li <?php wc_product_class( 'islabeya-pcard-item', $product ); ?>>
	<?php get_template_part( 'template-parts/components/product-card', null, array( 'product' => $product ) ); ?>
</li>
