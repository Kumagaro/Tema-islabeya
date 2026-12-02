<?php
/**
 * Página del checkout (RF-224, T045) y, con la misma cabecera y pie del sitio, el pago de un pedido y
 * «pedido recibido» (RF-216, T047).
 *
 * @package temaislabeya
 */

get_header();
?>

<main id="primary" class="woocommerce-checkout-container">
	<?php
	// Verificar que WooCommerce está activo.
	if ( class_exists( 'WooCommerce' ) ) {
		// Verificar si estamos en la página de checkout.
		if ( is_checkout() ) {
			// Mostrar el checkout de WooCommerce.
			echo do_shortcode( '[woocommerce_checkout]' );
		} else {
			// Si no es checkout, mostrar el contenido normal.
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
		}
	} else {
		// Si WooCommerce no está activo, mostrar mensaje.
		echo '<p>WooCommerce no está activo.</p>';
	}
	?>
</main>

<?php get_footer(); ?>
