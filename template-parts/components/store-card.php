<?php
/**
 * Tarjeta de tienda (REF: tarjeta de section#tiendas): logo o inicial, nombre, "Tipo · Ciudad" y "Visitar tienda".
 * La usan la portada (rediseño, sin número de productos) y el listado /store-listing/ (con el número).
 *
 * Argumentos: store (elemento de islabeya_header_stores()), heading (h2|h3), show_count (bool).
 *
 * @see RF-208, WP-C
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_store   = isset( $args['store'] ) ? $args['store'] : array();
$islabeya_heading = isset( $args['heading'] ) && 'h2' === $args['heading'] ? 'h2' : 'h3';
if ( empty( $islabeya_store['name'] ) ) {
	return;
}
?>
<div class="islabeya-card islabeya-stores__card">
	<span class="islabeya-stores__band" aria-hidden="true"></span>
	<span class="islabeya-stores__logo" aria-hidden="true">
		<?php if ( ! empty( $islabeya_store['logo'] ) ) : ?>
			<img src="<?php echo esc_url( $islabeya_store['logo'] ); ?>" alt="" width="82" height="82" loading="lazy" decoding="async">
		<?php else : ?>
			<?php echo esc_html( $islabeya_store['initial'] ); ?>
		<?php endif; ?>
	</span>
	<<?php echo esc_html( $islabeya_heading ); ?> class="islabeya-stores__name"><?php echo esc_html( $islabeya_store['name'] ); ?></<?php echo esc_html( $islabeya_heading ); ?>>
	<span class="islabeya-stores__type"><?php echo esc_html( $islabeya_store['sub'] ); ?></span>
	<?php if ( ! empty( $args['show_count'] ) ) : ?>
		<span class="islabeya-stores__count"><?php echo esc_html( islabeya_store_count_text( (int) $islabeya_store['count'] ) ); ?></span>
	<?php endif; ?>
	<a class="islabeya-btn islabeya-btn--secondary islabeya-stores__cta" href="<?php echo esc_url( $islabeya_store['url'] ); ?>"><?php esc_html_e( 'Visitar tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only">: <?php echo esc_html( $islabeya_store['name'] ); ?></span></a>
</div>
