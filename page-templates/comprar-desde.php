<?php
/**
 * Template Name: Comprar para Cuba desde un país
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
			'variante' => 'comprar-desde',
			'toc'      => true,
		)
	);
}
get_footer();
