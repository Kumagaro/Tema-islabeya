<?php
/**
 * Carrito vacío (RF-215.CA3, DV-19): el estado vacío del carrito lateral, con "Ver ofertas".
 *
 * @see RF-215, DV-19, T043
 *
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_cart_is_empty' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce (avisos).
?>
<div class="islabeya-cart-page">
	<?php /* translators: %d: número de productos. */ ?>
	<h1 class="islabeya-cart-page__title"><?php echo esc_html( sprintf( __( 'Tu carrito (%d)', 'temaislabeya' ), 0 ) ); ?></h1>
	<div class="islabeya-cart__empty">
		<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/Favicon.svg' ); ?>" alt="" width="56" height="56">
		<p class="islabeya-cart__empty-title"><?php esc_html_e( 'Tu carrito está vacío', 'temaislabeya' ); ?></p>
		<p class="islabeya-cart__empty-text"><?php esc_html_e( 'Explora las ofertas y añade lo que necesites.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn islabeya-cart__offers" href="<?php echo esc_url( islabeya_url( 'offers' ) ); ?>"><?php esc_html_e( 'Ver ofertas', 'temaislabeya' ); ?></a>
	</div>
</div>
