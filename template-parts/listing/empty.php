<?php
/**
 * Estado vacío del listado (REF: listEmpty): logo, título, texto y "Volver al inicio".
 * Textos de la REF: búsqueda sin resultados o listado sin productos.
 *
 * @see RF-213, T036
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_ent  = islabeya_is_listing() ? islabeya_listing_filters()['entrega'] : '';
$islabeya_prov = $islabeya_ent ? get_term_by( 'slug', $islabeya_ent, 'provincia' ) : null;

if ( isset( $args['title'] ) ) { // Favoritos: textos propios (args title, text, cta, url, hidden).
	$islabeya_title = $args['title'];
	$islabeya_text  = $args['text'] ?? '';
} elseif ( $islabeya_prov instanceof WP_Term ) {
	/* translators: %s: provincia. */
	$islabeya_title = sprintf( __( 'No hay productos con entrega en %s', 'temaislabeya' ), $islabeya_prov->name );
	$islabeya_text  = __( 'Prueba a quitar el filtro de entrega o a mirar otras categorías. Todos los productos llegan a Cuba; cada vendedor indica si ya están en Cuba o se envían a Cuba.', 'temaislabeya' );
	$islabeya_url   = islabeya_listing_url( array( 'entrega' => '' ) );
	$islabeya_cta   = __( 'Quitar filtro de entrega', 'temaislabeya' );
} elseif ( islabeya_is_listing() && ( islabeya_listing_filters()['envio'] || islabeya_listing_filters()['recogida'] || islabeya_listing_filters()['consulta'] ) ) {
	$islabeya_title = __( 'No hay productos con esos filtros', 'temaislabeya' );
	$islabeya_text  = __( 'Prueba a quitar alguno de los filtros de entrega. Todos los productos llegan a Cuba; cada vendedor indica si ya están en Cuba o se envían a Cuba.', 'temaislabeya' );
	$islabeya_url   = islabeya_listing_url(
		array(
			'envio'    => false,
			'recogida' => false,
			'consulta' => false,
		)
	);
	$islabeya_cta   = __( 'Quitar filtros de entrega', 'temaislabeya' );
} elseif ( is_search() ) {
	$islabeya_title = __( 'No encontramos resultados', 'temaislabeya' );
	$islabeya_text  = __( 'Revisa la ortografía o prueba con palabras más generales.', 'temaislabeya' );
} else {
	$islabeya_title = __( 'No hay productos disponibles', 'temaislabeya' );
	$islabeya_text  = islabeya_listing_vendor() ? __( 'Esta tienda aún no tiene productos publicados.', 'temaislabeya' ) : __( '¡Volverán pronto!', 'temaislabeya' );
}
?>
<div class="islabeya-empty"<?php echo ! empty( $args['hidden'] ) ? ' data-islabeya-favs-empty hidden' : ''; ?>>
	<img class="islabeya-empty__logo" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/Favicon.svg' ); ?>" alt="" width="56" height="56">
	<h2 class="islabeya-empty__title"<?php echo ! empty( $args['hidden'] ) ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $islabeya_title ); ?></h2>
	<p class="islabeya-empty__text"><?php echo esc_html( $islabeya_text ); ?></p>
	<a class="islabeya-btn" href="<?php echo esc_url( $islabeya_url ?? $args['url'] ?? home_url( '/' ) ); ?>"><?php echo esc_html( $islabeya_cta ?? $args['cta'] ?? __( 'Volver al inicio', 'temaislabeya' ) ); ?></a>
	<?php if ( $islabeya_prov instanceof WP_Term ) : ?>
		<p class="islabeya-empty__more">
			<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Ver todos los productos', 'temaislabeya' ); ?></a>
			<?php foreach ( array_slice( islabeya_home_category_ids(), 0, 4 ) as $islabeya_cat_id ) : ?>
				<?php $islabeya_cat = get_term( (int) $islabeya_cat_id, 'product_cat' ); ?>
				<?php if ( $islabeya_cat instanceof WP_Term && ! is_wp_error( get_term_link( $islabeya_cat ) ) ) : ?>
					<a href="<?php echo esc_url( get_term_link( $islabeya_cat ) ); ?>"><?php echo esc_html( $islabeya_cat->name ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>
</div>
