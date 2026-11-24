<?php
/**
 * Compra de un producto simple con la parte de compra del tema (template-parts/product/buy.php).
 *
 * @see RF-214, T039
 *
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product->is_purchasable() ) {
	return;
}

if ( ! $product->is_in_stock() ) {
	echo '<p class="islabeya-buy__qty"><span class="islabeya-buy__stock islabeya-buy__stock--out">' . esc_html__( 'Agotado', 'temaislabeya' ) . '</span></p>';
	return;
}

$islabeya_in_cart = WC()->cart && WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $product->get_id() ) );

do_action( 'woocommerce_before_add_to_cart_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
?>
<form class="cart islabeya-buy" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WooCommerce. ?>" method="post" enctype="multipart/form-data">
	<?php do_action( 'woocommerce_before_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>
	<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>">
	<?php
	get_template_part(
		'template-parts/product/buy',
		null,
		array(
			'product' => $product,
			'in_cart' => (bool) $islabeya_in_cart,
		)
	);
	?>
	<?php do_action( 'woocommerce_after_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>
</form>
<?php
do_action( 'woocommerce_after_add_to_cart_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
