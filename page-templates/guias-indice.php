<?php
/**
 * Template Name: Índice de guías
 * Template Post Type: page
 *
 * Página especial del tema: reúne las guías publicadas por tema (content/paginas/guias.php).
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
			'variante' => 'indice',
			'toc'      => false,
		)
	);
}
get_footer();
