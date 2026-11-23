<?php
/**
 * Barra fija del listado (REF: #ib-listbar): migas, título, número de productos, botón "Filtros" (móvil, con JS)
 * y "Ordenar por". El orden es un <details> con enlaces: funciona sin JS (RF-213.CA1).
 *
 * @see RF-213, T036
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;

$islabeya_f      = islabeya_listing_filters();
$islabeya_crumbs = array();
$islabeya_title  = __( 'Todos los productos', 'temaislabeya' );
$islabeya_term   = is_tax( get_object_taxonomies( 'product' ) ) ? get_queried_object() : null;

$islabeya_vendor = islabeya_listing_vendor();

if ( $islabeya_vendor ) {
	// Tienda del vendedor (RF-213.CA5): "Inicio › Tiendas › {tienda}"; en la REF, "Tiendas › {tienda}" es un solo texto.
	$islabeya_title = islabeya_store_name( $islabeya_vendor->ID );
	/* translators: %s: nombre de la tienda. */
	$islabeya_crumbs[] = array( sprintf( __( 'Tiendas › %s', 'temaislabeya' ), $islabeya_title ), '' );
} elseif ( is_search() ) {
	/* translators: %s: texto buscado. */
	$islabeya_title    = sprintf( __( 'Resultados para “%s”', 'temaislabeya' ), get_search_query( false ) );
	$islabeya_crumbs[] = array( __( 'Búsqueda', 'temaislabeya' ), '' );
} elseif ( $islabeya_term instanceof WP_Term ) {
	$islabeya_title = $islabeya_term->name;
	foreach ( array_reverse( get_ancestors( $islabeya_term->term_id, $islabeya_term->taxonomy, 'taxonomy' ) ) as $islabeya_up ) {
		$islabeya_up_term = get_term( $islabeya_up, $islabeya_term->taxonomy );
		if ( $islabeya_up_term instanceof WP_Term ) {
			$islabeya_crumbs[] = array( $islabeya_up_term->name, get_term_link( $islabeya_up_term ) );
		}
	}
	$islabeya_crumbs[] = array( $islabeya_term->name, '' );
} elseif ( $islabeya_f['oferta'] ) {
	$islabeya_title    = __( 'Ofertas', 'temaislabeya' );
	$islabeya_crumbs[] = array( $islabeya_title, '' );
} else {
	$islabeya_crumbs[] = array( $islabeya_title, '' );
}

$islabeya_total = (int) $wp_query->found_posts;
$islabeya_sorts = array(
	'rel'        => __( 'Más relevantes', 'temaislabeya' ),
	'price'      => __( 'Menor precio', 'temaislabeya' ),
	'price-desc' => __( 'Mayor precio', 'temaislabeya' ),
	'discount'   => __( 'Mayor descuento', 'temaislabeya' ),
);
?>
<div class="islabeya-listbar" data-islabeya-listbar>
	<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
		<?php foreach ( $islabeya_crumbs as $islabeya_crumb ) : ?>
			<span aria-hidden="true">›</span>
			<?php if ( $islabeya_crumb[1] && ! is_wp_error( $islabeya_crumb[1] ) ) : ?>
				<a href="<?php echo esc_url( $islabeya_crumb[1] ); ?>"><?php echo esc_html( $islabeya_crumb[0] ); ?></a>
			<?php else : ?>
				<span class="islabeya-crumbs__current" aria-current="page"><?php echo esc_html( $islabeya_crumb[0] ); ?></span>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>
	<div class="islabeya-listbar__row">
		<div class="islabeya-listbar__head">
			<h1 class="islabeya-listbar__title"><?php echo esc_html( $islabeya_title ); ?></h1>
			<span class="islabeya-listbar__count">
				<?php
				/* translators: %s: número de productos. */
				echo esc_html( sprintf( _n( '%s producto', '%s productos', $islabeya_total, 'temaislabeya' ), number_format_i18n( $islabeya_total ) ) );
				?>
			</span>
		</div>
		<div class="islabeya-listbar__tools">
			<button type="button" class="islabeya-fbtn" aria-expanded="false" aria-controls="islabeya-filters" data-islabeya-filters-toggle>
				<?php islabeya_icon( 'filter', 'islabeya-fbtn__icon' ); ?>
				<span class="islabeya-sr-only"><?php esc_html_e( 'Filtros', 'temaislabeya' ); ?></span>
			</button>
			<span class="islabeya-sort__label" aria-hidden="true"><?php esc_html_e( 'Ordenar por', 'temaislabeya' ); ?></span>
			<details class="islabeya-sort" data-islabeya-sort>
				<summary class="islabeya-sort__btn">
					<span class="islabeya-sr-only"><?php esc_html_e( 'Ordenar por:', 'temaislabeya' ); ?> </span>
					<span class="islabeya-sort__value"><?php echo esc_html( $islabeya_sorts[ $islabeya_f['orderby'] ] ); ?></span>
					<?php islabeya_icon( 'chevron-down', 'islabeya-sort__chev' ); ?>
				</summary>
				<ul class="islabeya-sort__menu">
					<?php foreach ( $islabeya_sorts as $islabeya_key => $islabeya_label ) : ?>
						<li>
							<a class="islabeya-sort__opt" href="<?php echo esc_url( islabeya_listing_url( array( 'orderby' => $islabeya_key ) ) ); ?>"<?php echo $islabeya_key === $islabeya_f['orderby'] ? ' aria-current="true"' : ''; ?>>
								<span><?php echo esc_html( $islabeya_label ); ?></span>
								<?php islabeya_icon( 'check', 'islabeya-sort__check' ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</details>
		</div>
	</div>
</div>
