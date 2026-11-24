<?php
/**
 * Páginas. Las genéricas usan el formato de lectura de las legales de la REF (DV-19); las tres legales llevan
 * además las pestañas "Términos", "Privacidad" y "Devoluciones" (RF-221). El contenido es el de WordPress.
 * Las páginas de WooCommerce, Dokan y YITH (carrito, pago, Mi cuenta, panel, favoritos…) siguen con su
 * contenedor hasta sus tareas (F3 y F4).
 *
 * @see RF-221, DV-19, T040
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$islabeya_special = ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) )
		|| ( function_exists( 'dokan_is_seller_dashboard' ) && dokan_is_seller_dashboard() )
		|| preg_match( '/\[(woocommerce_|dokan|yith|wcfm|fibosearch)/i', (string) get_post_field( 'post_content' ) );

	if ( $islabeya_special ) :
		?>
		<main id="primary" class="site-main page-main">
			<div class="container">
				<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
					<?php if ( ! ( function_exists( 'is_cart' ) && is_cart() ) ) : // El carrito lleva su propio título (T043). ?>
						<header class="entry-header"><h1 class="entry-title"><?php the_title(); ?></h1></header>
					<?php endif; ?>
					<div class="entry-content"><?php the_content(); ?></div>
				</article>
			</div>
		</main>
		<?php
		continue;
	endif;

	$islabeya_back = wp_get_referer();
	$islabeya_back = $islabeya_back && wp_parse_url( $islabeya_back, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ? $islabeya_back : home_url( '/' );
	?>
	<main class="islabeya-legal">
		<a class="islabeya-legal__back" href="<?php echo esc_url( $islabeya_back ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver', 'temaislabeya' ); ?></a>
		<?php get_template_part( 'template-parts/components/legal-tabs' ); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'islabeya-doc' ); ?>>
			<h1><?php the_title(); ?></h1>
			<?php
			the_content();
			wp_link_pages();
			?>
		</article>
	</main>
	<?php
endwhile;

get_footer();
