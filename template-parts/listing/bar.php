<?php
/**
 * Barra fija del listado (REF: #ib-listbar): migas, título, número de productos, botón "Filtros" (móvil y tablet, con JS)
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
	$islabeya_cp = islabeya_cp_ctx(); // Categoría × provincia (inc/categoria-provincia.php).
	if ( $islabeya_cp ) {
		/* translators: 1: categoría, 2: provincia. */
		$islabeya_title    = sprintf( __( 'Comprar %1$s en %2$s', 'temaislabeya' ), $islabeya_term->name, $islabeya_cp['prov']->name );
		$islabeya_crumbs[] = array( $islabeya_term->name, get_term_link( $islabeya_term ) );
		$islabeya_crumbs[] = array( $islabeya_cp['prov']->name, '' );
	} else {
		$islabeya_crumbs[] = array( $islabeya_term->name, '' );
	}
} elseif ( $islabeya_f['oferta'] ) {
	$islabeya_title    = __( 'Ofertas', 'temaislabeya' );
	$islabeya_crumbs[] = array( $islabeya_title, '' );
} else {
	$islabeya_crumbs[] = array( $islabeya_title, '' );
}

// Filtro de entrega activo (?entrega=): el título y una línea con «Quitar» lo dicen (no en categoría × provincia, que ya lo dice).
$islabeya_ent_name = '';
if ( $islabeya_f['entrega'] && ! islabeya_cp_ctx() ) {
	$islabeya_ent_term = islabeya_disp_provincia_slug_valida( $islabeya_f['entrega'] );
	$islabeya_ent_name = $islabeya_ent_term ? $islabeya_ent_term->name : '';
	if ( $islabeya_ent_name && ! $islabeya_vendor && ! is_search() && ! $islabeya_term && ! $islabeya_f['oferta'] ) {
		/* translators: %s: provincia. */
		$islabeya_title = sprintf( __( 'Todos los productos con entrega en %s', 'temaislabeya' ), $islabeya_ent_name );
	}
}

// Filtros activos del botón «Filtros» (móvil): provincia, tipos de entrega, descuento y precio.
$islabeya_nf           = (int) (bool) $islabeya_ent_name + count( array_filter( array( $islabeya_f['envio'], $islabeya_f['recogida'], $islabeya_f['consulta'], $islabeya_f['oferta'], $islabeya_f['precio'] ) ) );
$islabeya_total        = (int) $wp_query->found_posts;
$islabeya_sorts        = array(
	'rel'        => __( 'Más relevantes', 'temaislabeya' ),
	'price'      => __( 'Menor precio', 'temaislabeya' ),
	'price-desc' => __( 'Mayor precio', 'temaislabeya' ),
	'discount'   => __( 'Mayor descuento', 'temaislabeya' ),
);
$islabeya_sort_options = array();
foreach ( $islabeya_sorts as $islabeya_key => $islabeya_label ) {
	$islabeya_sort_options[ $islabeya_key ] = array( $islabeya_label, islabeya_listing_url( array( 'orderby' => $islabeya_key ) ) );
}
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
	<div class="islabeya-listbar__row<?php echo $islabeya_ent_name ? ' islabeya-listbar__row--ent' : ''; ?>">
		<div class="islabeya-listbar__head">
			<h1 class="islabeya-listbar__title"><?php echo esc_html( $islabeya_title ); ?></h1>
			<span class="islabeya-listbar__count" role="status" aria-live="polite" aria-atomic="true">
				<?php
				/* translators: %s: número de productos. */
				echo esc_html( sprintf( _n( '%s producto', '%s productos', $islabeya_total, 'temaislabeya' ), number_format_i18n( $islabeya_total ) ) );
				?>
			</span>
			<?php if ( $islabeya_ent_name ) : ?>
				<p class="islabeya-listbar__ent">
					<?php
					/* translators: %s: provincia. */
					echo wp_kses( sprintf( __( 'Mostrando lo que llega a %s', 'temaislabeya' ), '<strong>' . esc_html( $islabeya_ent_name ) . '</strong>' ), array( 'strong' => array() ) );
					?>
					· <a href="<?php echo esc_url( islabeya_listing_url( array( 'entrega' => '' ) ) ); ?>"><?php esc_html_e( 'Quitar', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( 'filtro de entrega', 'temaislabeya' ); ?></span></a>
				</p>
			<?php endif; ?>
		</div>
		<div class="islabeya-listbar__tools">
			<button type="button" class="islabeya-fbtn<?php echo $islabeya_nf ? ' islabeya-fbtn--n' : ''; ?>" aria-expanded="false" aria-controls="islabeya-filters" data-islabeya-filters-toggle>
				<?php islabeya_icon( 'filter', 'islabeya-fbtn__icon' ); ?>
				<span class="islabeya-sr-only"><?php esc_html_e( 'Filtros', 'temaislabeya' ); ?></span>
				<?php if ( $islabeya_nf ) : ?>
					<span class="islabeya-hbadge islabeya-fbtn__n" aria-hidden="true"><?php echo (int) $islabeya_nf; ?></span><span class="islabeya-sr-only"><?php echo esc_html( sprintf( /* translators: %d: filtros activos. */ _n( '(%d activo)', '(%d activos)', $islabeya_nf, 'temaislabeya' ), $islabeya_nf ) ); ?></span>
				<?php endif; ?>
			</button>
			<?php
			get_template_part(
				'template-parts/listing/sort',
				null,
				array(
					'options' => $islabeya_sort_options,
					'current' => $islabeya_f['orderby'],
				)
			);
			?>
		</div>
	</div>
</div>
