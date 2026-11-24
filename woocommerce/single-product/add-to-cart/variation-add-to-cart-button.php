<?php
/**
 * Botones de un producto variable: la parte de compra del tema con los campos que espera WooCommerce.
 * El JS de variaciones de WooCommerce desactiva los dos botones (.single_add_to_cart_button) hasta que se
 * elige una combinación válida.
 *
 * @see RF-214.CA5, T039
 *
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

global $product;
?>
<div class="woocommerce-variation-add-to-cart variations_button">
	<?php do_action( 'woocommerce_before_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>
	<?php get_template_part( 'template-parts/product/buy', null, array( 'product' => $product ) ); ?>
	<?php do_action( 'woocommerce_after_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>
	<input type="hidden" name="add-to-cart" value="<?php echo absint( $product->get_id() ); ?>">
	<input type="hidden" name="product_id" value="<?php echo absint( $product->get_id() ); ?>">
	<input type="hidden" name="variation_id" class="variation_id" value="0">
</div>
