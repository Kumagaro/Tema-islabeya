<?php
/**
 * Página de un producto: la ficha del tema (content-single-product.php). Sin los contenedores de WooCommerce.
 *
 * @see RF-214, T039
 *
 * @package WooCommerce\Templates
 * @version 1.6.4
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

while ( have_posts() ) {
	the_post();
	wc_get_template_part( 'content', 'single-product' );
}

get_footer( 'shop' );
