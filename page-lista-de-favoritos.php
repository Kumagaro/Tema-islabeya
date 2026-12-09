<?php
/**
 * Template Name: Mis Productos Favoritos
 *
 * Favoritos (REF: listado, variante `favs`): barra con migas, título, número y orden; rejilla con la tarjeta del
 * listado, o estado vacío "Aún no tienes favoritos". Sin filtros (la REF los oculta). Con sesión; un visitante ve
 * una invitación a iniciar sesión (DV-03). La lista es la de YITH Wishlist (inc/wishlist.php). El corazón de la
 * tarjeta quita el producto (product-card.js); sin JS lo hace el formulario de YITH.
 *
 * @see RF-212, RF-213, DV-03, H-04, H-4
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

$islabeya_in    = is_user_logged_in();
$islabeya_sort  = islabeya_wishlist_sort();
$islabeya_all   = $islabeya_in ? islabeya_wishlist_products( $islabeya_sort ) : array();
$islabeya_total = count( $islabeya_all );
$islabeya_pages = max( 1, (int) ceil( $islabeya_total / ISLABEYA_WISHLIST_PER_PAGE ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- página pública por GET, sin efectos.
$islabeya_page  = min( $islabeya_pages, max( 1, isset( $_GET['pagina'] ) ? absint( wp_unslash( $_GET['pagina'] ) ) : 1 ) );
$islabeya_shown = array_slice( $islabeya_all, ( $islabeya_page - 1 ) * ISLABEYA_WISHLIST_PER_PAGE, ISLABEYA_WISHLIST_PER_PAGE );
$islabeya_sorts = array(
	'rel'        => __( 'Más relevantes', 'temaislabeya' ),
	'price'      => __( 'Menor precio', 'temaislabeya' ),
	'price-desc' => __( 'Mayor precio', 'temaislabeya' ),
	'discount'   => __( 'Mayor descuento', 'temaislabeya' ),
);
$islabeya_sort_options = array();
foreach ( $islabeya_sorts as $islabeya_key => $islabeya_label ) {
	$islabeya_sort_options[ $islabeya_key ] = array( $islabeya_label, islabeya_wishlist_page_url( $islabeya_key ) );
}
?>
<main class="islabeya-listing islabeya-listing--favs" data-islabeya-favs-total="<?php echo esc_attr( $islabeya_total ); ?>">
	<div class="islabeya-listbar" data-islabeya-listbar>
		<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<span aria-hidden="true">›</span>
			<span class="islabeya-crumbs__current" aria-current="page"><?php esc_html_e( 'Favoritos', 'temaislabeya' ); ?></span>
		</nav>
		<div class="islabeya-listbar__row">
			<div class="islabeya-listbar__head">
				<h1 class="islabeya-listbar__title"><?php esc_html_e( 'Favoritos', 'temaislabeya' ); ?></h1>
				<?php if ( $islabeya_in ) : ?>
					<span class="islabeya-listbar__count" data-islabeya-favs-count data-one="<?php echo esc_attr( _n( '%s producto', '%s productos', 1, 'temaislabeya' ) ); ?>" data-many="<?php echo esc_attr( _n( '%s producto', '%s productos', 2, 'temaislabeya' ) ); ?>">
						<?php
						/* translators: %s: número de productos. */
						echo esc_html( sprintf( _n( '%s producto', '%s productos', $islabeya_total, 'temaislabeya' ), number_format_i18n( $islabeya_total ) ) );
						?>
					</span>
				<?php endif; ?>
			</div>
			<?php if ( $islabeya_in ) : ?>
				<div class="islabeya-listbar__tools">
					<?php
					get_template_part(
						'template-parts/listing/sort',
						null,
						array(
							'options' => $islabeya_sort_options,
							'current' => $islabeya_sort,
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="islabeya-listing__body">
		<div class="islabeya-listing__results">
			<?php if ( ! $islabeya_in ) : ?>
				<?php
				get_template_part(
					'template-parts/listing/empty',
					null,
					array(
						'title' => __( 'Inicia sesión para ver tus favoritos', 'temaislabeya' ),
						'text'  => __( 'Guarda los productos que te gustan con el corazón y encuéntralos aquí cuando quieras.', 'temaislabeya' ),
						'cta'   => __( 'Iniciar sesión', 'temaislabeya' ),
						'url'   => add_query_arg( 'redirect_to', rawurlencode( islabeya_wishlist_page_url( $islabeya_sort ) ), islabeya_url( 'account' ) ),
					)
				);
				?>
			<?php else : ?>
				<?php if ( $islabeya_shown ) : ?>
					<ul class="islabeya-grid" data-islabeya-favs>
						<?php foreach ( $islabeya_shown as $islabeya_product ) : ?>
							<li class="islabeya-pcard-item">
								<?php get_template_part( 'template-parts/components/product-card', null, array( 'product' => $islabeya_product ) ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php
				get_template_part(
					'template-parts/listing/empty',
					null,
					array(
						'title'  => __( 'Aún no tienes favoritos', 'temaislabeya' ),
						'text'   => __( 'Toca el corazón de un producto para guardarlo aquí.', 'temaislabeya' ),
						'hidden' => (bool) $islabeya_shown,
					)
				);
				if ( $islabeya_pages > 1 ) :
					$islabeya_links = paginate_links(
						array(
							'base'               => add_query_arg( 'pagina', '%#%', islabeya_wishlist_page_url( $islabeya_sort ) ),
							'format'             => '',
							'current'            => $islabeya_page,
							'total'              => $islabeya_pages,
							'type'               => 'list',
							'prev_text'          => '<span aria-hidden="true">←</span><span class="islabeya-sr-only">' . esc_html__( 'Página anterior', 'temaislabeya' ) . '</span>',
							'next_text'          => '<span aria-hidden="true">→</span><span class="islabeya-sr-only">' . esc_html__( 'Página siguiente', 'temaislabeya' ) . '</span>',
							'before_page_number' => '<span class="islabeya-sr-only">' . esc_html__( 'Página', 'temaislabeya' ) . ' </span>',
						)
					);
					?>
					<nav class="woocommerce-pagination" aria-label="<?php esc_attr_e( 'Paginación de favoritos', 'temaislabeya' ); ?>">
						<?php echo wp_kses_post( $islabeya_links ); ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
