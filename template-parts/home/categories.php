<?php
/**
 * Portada: fila de categorías (REF: <!-- CATEGORÍAS -->). La misma lista que el menú de la cabecera
 * (Personalizador, RF-206.CA1). Flechas flotantes en escritorio cuando la fila no cabe (rails.js).
 *
 * @see RF-206, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_cats = islabeya_header_categories();
if ( ! $islabeya_cats ) {
	return;
}
?>
<section class="islabeya-cats" aria-labelledby="islabeya-h-cat">
	<div class="islabeya-home-head">
		<h2 id="islabeya-h-cat" class="islabeya-cats__title"><?php esc_html_e( 'Categorías', 'temaislabeya' ); ?></h2>
		<a class="islabeya-home-link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Todos los productos', 'temaislabeya' ); ?></a>
	</div>
	<div class="islabeya-scroller" data-islabeya-scroller>
		<div class="islabeya-cats__row" data-islabeya-scroller-track>
			<?php foreach ( $islabeya_cats as $islabeya_cat ) : ?>
				<a class="islabeya-cats__item" href="<?php echo esc_url( $islabeya_cat['url'] ); ?>">
					<span class="islabeya-cats__icon"><?php islabeya_icon( $islabeya_cat['icon'] ); ?></span>
					<span class="islabeya-cats__name"><?php echo esc_html( $islabeya_cat['name'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
		<button type="button" class="islabeya-float islabeya-float--prev" data-islabeya-scroll="-1" aria-label="<?php esc_attr_e( 'Ver categorías anteriores', 'temaislabeya' ); ?>" hidden><?php islabeya_icon( 'chevron-left' ); ?></button>
		<button type="button" class="islabeya-float islabeya-float--next" data-islabeya-scroll="1" aria-label="<?php esc_attr_e( 'Ver más categorías', 'temaislabeya' ); ?>" hidden><?php islabeya_icon( 'chevron-right' ); ?></button>
	</div>
</section>
