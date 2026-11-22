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
			<div class="islabeya-card islabeya-stores__card">
				<span class="islabeya-stores__band" aria-hidden="true"></span>
				<span class="islabeya-stores__logo" aria-hidden="true">
					<?php if ( ! empty( $islabeya_store['logo'] ) ) : ?>
						<img src="<?php echo esc_url( $islabeya_store['logo'] ); ?>" alt="" width="82" height="82" loading="lazy" decoding="async">
					<?php else : ?>
						<?php echo esc_html( $islabeya_store['initial'] ); ?>
					<?php endif; ?>
				</span>
				<h3 class="islabeya-stores__name"><?php echo esc_html( $islabeya_store['name'] ); ?></h3>
				<span class="islabeya-stores__type"><?php echo esc_html( $islabeya_store['sub'] ); ?></span>
				<a class="islabeya-btn islabeya-btn--secondary islabeya-stores__cta" href="<?php echo esc_url( $islabeya_store['url'] ); ?>"><?php esc_html_e( 'Visitar tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only">: <?php echo esc_html( $islabeya_store['name'] ); ?></span></a>
			</div>
		<?php endforeach; ?>
	</div>
</section>
