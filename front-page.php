<?php
/**
 * Portada del rediseño, en el orden de la REF: carrusel principal, beneficios, categorías, 5 carruseles de
 * ofertas con bloques intercalados (banners tras el 1.º, destacados tras el 2.º y sección solar tras el 4.º),
 * tiendas, marcas y "Vende en IslaBeya". Contenido editable en el Personalizador (DT-07).
 *
 * @see RF-204 a RF-210, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/home/hero' );
?>
<main class="islabeya-home">
	<?php
	get_template_part( 'template-parts/home/benefits' );
	get_template_part( 'template-parts/home/categories' );

	$islabeya_inserts = array(
		1 => 'promos',
		2 => 'featured-cards',
		4 => 'solar',
	);
	for ( $islabeya_n = 1; $islabeya_n <= ISLABEYA_HOME_RAILS; $islabeya_n++ ) {
		get_template_part( 'template-parts/home/rail', null, array( 'n' => $islabeya_n ) );
		if ( isset( $islabeya_inserts[ $islabeya_n ] ) ) {
			get_template_part( 'template-parts/home/' . $islabeya_inserts[ $islabeya_n ] );
		}
	}

	get_template_part( 'template-parts/home/stores' );
	get_template_part( 'template-parts/home/brands' );
	get_template_part( 'template-parts/home/sell' );
	?>
</main>
<?php
get_footer();
