<?php
/**
 * Listados de productos (REF: <!-- LISTADO -->): tienda ("Todos los productos" y "Ofertas"), categoría, marca,
 * etiqueta y búsqueda. Barra fija con migas, título, número y orden; panel de filtros; rejilla de tarjetas
 * con paginación, o estado vacío. Sin JS se navega, se ordena y se filtra con enlaces y formularios GET.
 *
 * @see RF-213, DT-10, DV-11, DV-21, T036
 *
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

// Lo del orden y el número lo pinta la barra del tema.
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
?>
<main class="islabeya-listing">
	<?php get_template_part( 'template-parts/listing/bar' ); ?>
	<div class="islabeya-listing__body">
		<?php get_template_part( 'template-parts/listing/filters' ); ?>
		<div class="islabeya-listing__results">
			<?php
			global $wp_query;
			if ( ! $wp_query->get( 'wc_query' ) ) {
				// La tienda del vendedor la consulta Dokan: WooCommerce no rellena el total y no habría paginación.
				wc_setup_loop(
					array(
						'total'        => (int) $wp_query->found_posts,
						'total_pages'  => (int) $wp_query->max_num_pages,
						'per_page'     => (int) $wp_query->get( 'posts_per_page' ),
						'current_page' => max( 1, (int) $wp_query->get( 'paged', 1 ) ),
					)
				);
			}
			get_template_part( 'template-parts/listing/categoria-provincia', null, array( 'pos' => 'top' ) );
			if ( woocommerce_product_loop() ) {
				do_action( 'woocommerce_before_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce en su plantilla.
				echo '<ul class="islabeya-grid">';
				while ( have_posts() ) {
					the_post();
					do_action( 'woocommerce_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
					wc_get_template_part( 'content', 'product' );
				}
				echo '</ul>';
				do_action( 'woocommerce_after_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
			} else {
				woocommerce_output_all_notices();
				get_template_part( 'template-parts/listing/empty' );
			}
			get_template_part( 'template-parts/listing/categoria-provincia', null, array( 'pos' => 'bottom' ) );
			// Texto de la categoría o marca (lo escribe el editor en WordPress): «Sobre esta categoría».
			$islabeya_about = is_tax( array( 'product_cat', 'product_brand' ) ) && ! is_paged() && ! islabeya_cp_is() ? get_queried_object() : null;
			if ( $islabeya_about instanceof WP_Term && '' !== trim( wp_strip_all_tags( $islabeya_about->description ) ) ) :
				?>
				<section class="islabeya-listing__about" aria-labelledby="islabeya-about-title">
					<h2 class="islabeya-listing__about-title" id="islabeya-about-title"><?php echo esc_html( 'product_brand' === $islabeya_about->taxonomy ? __( 'Sobre esta marca', 'temaislabeya' ) : __( 'Sobre esta categoría', 'temaislabeya' ) ); ?></h2>
					<?php echo wp_kses_post( wpautop( $islabeya_about->description ) ); ?>
				</section>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer( 'shop' );
