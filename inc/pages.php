<?php
/**
 * Recursos de las páginas genéricas y legales (formato de lectura, DV-19) y de la 404 (estado vacío de la REF).
 *
 * @see RF-221, DV-19, T040, T041
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Encola legal.css en las páginas y, en la 404, el estado vacío del listado (listing.css).
 */
function islabeya_enqueue_pages() {
	$uri = get_template_directory_uri();
	if ( is_page() && ! is_front_page() ) {
		wp_enqueue_style( 'islabeya-legal', $uri . '/assets/css/legal.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/legal.css' ) );
	} elseif ( is_404() ) {
		wp_enqueue_style( 'islabeya-listing', $uri . '/assets/css/listing.css', array( 'islabeya-product-card', 'islabeya-header' ), islabeya_asset_version( 'assets/css/listing.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_pages', 20 );
