<?php
/**
 * Portada: 2 tarjetas destacadas (REF: "Motos Torvan"). Precio e imagen salen del producto elegido; sin producto
 * válido, la tarjeta no se pinta. Va tras el segundo carrusel.
 *
 * @see RF-207, DV-01, DV-15, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_cards = array();
for ( $islabeya_i = 1; $islabeya_i <= ISLABEYA_HOME_FEATURED; $islabeya_i++ ) {
	$islabeya_product = wc_get_product( (int) islabeya_home( "feat_{$islabeya_i}_product" ) );
	if ( $islabeya_product ) {
		$islabeya_cards[] = array( $islabeya_i, $islabeya_product );
	}
}
if ( ! $islabeya_cards ) {
	return;
}
?>
<section class="islabeya-feat" aria-label="<?php esc_attr_e( 'Destacados', 'temaislabeya' ); ?>">
	<?php
	foreach ( $islabeya_cards as list( $islabeya_i, $islabeya_product ) ) :
		$islabeya_off = islabeya_product_discount_pct( $islabeya_product );
		?>
		<div class="islabeya-card islabeya-feat__card islabeya-feat__card--<?php echo esc_attr( (string) islabeya_home( "feat_{$islabeya_i}_style" ) ); ?>">
			<div class="islabeya-feat__copy">
				<span class="islabeya-feat__kicker"><?php echo esc_html( (string) islabeya_home( "feat_{$islabeya_i}_kicker" ) ); ?></span>
				<h3 class="islabeya-feat__title"><?php echo esc_html( (string) islabeya_home( "feat_{$islabeya_i}_title" ) ); ?></h3>
				<span class="islabeya-feat__text"><?php echo esc_html( (string) islabeya_home( "feat_{$islabeya_i}_text" ) ); ?></span>
				<?php if ( '' !== $islabeya_product->get_price() ) : ?>
					<span class="islabeya-feat__prices">
						<?php if ( $islabeya_off && ! $islabeya_product->is_type( 'variable' ) ) : ?>
							<del><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $islabeya_product, array( 'price' => $islabeya_product->get_regular_price() ) ) ) ); ?></del>
						<?php endif; ?>
						<span class="islabeya-feat__price"><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $islabeya_product ) ) ); ?></span>
						<?php if ( $islabeya_off ) : ?>
							<span class="islabeya-feat__off">-<?php echo esc_html( $islabeya_off ); ?>%</span>
						<?php endif; ?>
					</span>
				<?php endif; ?>
				<a class="islabeya-btn islabeya-feat__cta" href="<?php echo esc_url( $islabeya_product->get_permalink() ); ?>"><?php esc_html_e( 'Comprar ahora', 'temaislabeya' ); ?><?php islabeya_icon( 'arrow-right' ); ?><span class="islabeya-sr-only">: <?php echo esc_html( $islabeya_product->get_name() ); ?></span></a>
			</div>
			<div class="islabeya-feat__art" aria-hidden="true">
				<span class="islabeya-feat__panel"></span>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce.
				echo $islabeya_product->get_image(
					'islabeya_card',
					array(
						'class'   => 'islabeya-feat__img',
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
				?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
