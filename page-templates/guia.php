<?php
/**
 * Template Name: Guía (tabla de contenidos, fuentes y fecha de revisión)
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
			'variante' => 'guia',
			'toc'      => true,
		)
	);
}
get_footer();
