<?php
/**
 * Portada: "Todas las tiendas a tu alcance" (REF: section#tiendas). Datos de Dokan, los mismos que el menú
 * "Tiendas" de la cabecera (cacheados).
 *
 * @see RF-208, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_stores = islabeya_header_stores();
if ( ! $islabeya_stores ) {
	return;
}
?>
<section id="tiendas" class="islabeya-stores" aria-labelledby="islabeya-h-stores">
	<div class="islabeya-stores__head">
		<h2 id="islabeya-h-stores" class="islabeya-home-h2"><?php esc_html_e( 'Todas las tiendas', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'a tu alcance', 'temaislabeya' ); ?></strong></h2>
		<span class="islabeya-stores__sub"><?php esc_html_e( 'Busca la de tu preferencia y compra sus productos.', 'temaislabeya' ); ?></span>
	</div>
	<div class="islabeya-stores__grid">
		<?php foreach ( $islabeya_stores as $islabeya_store ) : ?>
			<?php get_template_part( 'template-parts/components/store-card', null, array( 'store' => $islabeya_store ) ); ?>
		<?php endforeach; ?>
	</div>
</section>
