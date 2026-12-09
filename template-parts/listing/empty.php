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

if ( isset( $args['title'] ) ) { // Favoritos: textos propios (args title, text, cta, url, hidden).
	$islabeya_title = $args['title'];
	$islabeya_text  = $args['text'] ?? '';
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
	<a class="islabeya-btn" href="<?php echo esc_url( $args['url'] ?? home_url( '/' ) ); ?>"><?php echo esc_html( $args['cta'] ?? __( 'Volver al inicio', 'temaislabeya' ) ); ?></a>
</div>
