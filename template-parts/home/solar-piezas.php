<?php
/**
 * Portada: «Energía solar», piezas Sako de solo consulta (la tarjeta ya muestra «Consulta» y WhatsApp). Se oculta sin
 * productos.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_pieces = islabeya_home_solar_pieces();
if ( ! $islabeya_pieces['products'] ) {
	return;
}
$islabeya_root = get_term_by( 'slug', 'energia-solar', 'product_cat' );
?>
<section class="islabeya-pieces" aria-labelledby="islabeya-h-pieces">
	<div class="islabeya-home-head">
		<h2 id="islabeya-h-pieces" class="islabeya-home-h2"><?php esc_html_e( 'Piezas de', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'energía solar', 'temaislabeya' ); ?></strong></h2>
		<a class="islabeya-home-link" href="<?php echo esc_url( get_term_link( $islabeya_root ) ); ?>"><?php esc_html_e( 'Ver toda la energía solar', 'temaislabeya' ); ?></a>
	</div>
	<?php if ( $islabeya_pieces['cats'] ) : ?>
		<ul class="islabeya-pieces__cats" aria-label="<?php esc_attr_e( 'Categorías de energía solar', 'temaislabeya' ); ?>">
			<?php foreach ( $islabeya_pieces['cats'] as $islabeya_cat ) : ?>
				<li><a class="islabeya-pieces__chip" href="<?php echo esc_url( $islabeya_cat['url'] ); ?>"><?php echo esc_html( $islabeya_cat['name'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<ul class="islabeya-pieces__grid">
		<?php
		foreach ( $islabeya_pieces['products'] as $islabeya_product ) {
			echo '<li>';
			get_template_part( 'template-parts/components/product-card', null, array( 'product' => $islabeya_product ) );
			echo '</li>';
		}
		?>
	</ul>
</section>
