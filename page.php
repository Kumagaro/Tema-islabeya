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
	if ( islabeya_is_tracking_page() ) : // Seguimiento de pedido (RF-227, T048): migas, título y tarjeta.
		?>
		<main id="primary" class="site-main islabeya-track">
			<nav class="islabeya-track__crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
				<span aria-hidden="true">›</span>
				<span aria-current="page"><?php esc_html_e( 'Rastrea tu envío', 'temaislabeya' ); ?></span>
			</nav>
			<h1 class="islabeya-track__h1"><?php esc_html_e( 'Rastrea tu envío', 'temaislabeya' ); ?></h1>
			<?php the_content(); ?>
		</main>
		<?php
		continue;
	endif;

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

	// "Volver" sube por la jerarquía (la página madre o la portada), no al referer: entre pestañas legales hacía bucle.
	$islabeya_parent = wp_get_post_parent_id( get_the_ID() );
	$islabeya_back   = $islabeya_parent ? get_permalink( $islabeya_parent ) : home_url( '/' );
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
