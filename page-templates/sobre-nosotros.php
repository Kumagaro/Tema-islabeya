<?php
/**
 * Template Name: Sobre nosotros
 * Template Post Type: page
 *
 * Página especial del tema: el contenido sale de content/paginas/ (ver docs/pasos-paginas-especiales.md).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) {
	the_post();
	get_template_part(
		'template-parts/pages/pagina',
		null,
		array(
			'variante' => 'sobre-nosotros',
			'toc'      => false,
		)
	);
}
get_footer();
