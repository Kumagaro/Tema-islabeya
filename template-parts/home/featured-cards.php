<?php
/**
 * Portada: 2 tarjetas destacadas (REF: "Motos Torvan"). Precio y destino salen del producto (el elegido o, si no, el de
 * por defecto por slug); la imagen es un recorte sin fondo del tema. Siempre se pintan. Va tras el segundo carrusel.
 *
 * @see RF-207, DV-01, DV-15, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// Sin producto válido (ni el guardado ni los de por defecto) la tarjeta se pinta igual, sin precio, hacia la categoría.
$islabeya_motos = islabeya_home_term_id( 'motos|transporte' );
$islabeya_shop  = $islabeya_motos && ! is_wp_error( get_term_link( $islabeya_motos, 'product_cat' ) ) ? get_term_link( $islabeya_motos, 'product_cat' ) : wc_get_page_permalink( 'shop' );
$islabeya_cards = array();
for ( $islabeya_i = 1; $islabeya_i <= ISLABEYA_HOME_FEATURED; $islabeya_i++ ) {
	$islabeya_cards[] = array( $islabeya_i, islabeya_home_product( "feat_{$islabeya_i}_product" ) );
}
?>
<section class="islabeya-feat" aria-label="<?php esc_attr_e( 'Destacados', 'temaislabeya' ); ?>">
	<?php
	foreach ( $islabeya_cards as list( $islabeya_i, $islabeya_product ) ) :
		$islabeya_off = $islabeya_product ? islabeya_product_discount_pct( $islabeya_product ) : 0;
		?>
		<div class="islabeya-card islabeya-feat__card islabeya-feat__card--<?php echo esc_attr( (string) islabeya_home( "feat_{$islabeya_i}_style" ) ); ?>">
			<div class="islabeya-feat__copy">
				<span class="islabeya-feat__kicker"><?php echo esc_html( (string) islabeya_home( "feat_{$islabeya_i}_kicker" ) ); ?></span>
				<h3 class="islabeya-feat__title"><?php echo esc_html( (string) islabeya_home( "feat_{$islabeya_i}_title" ) ); ?></h3>
				<span class="islabeya-feat__text"><?php echo esc_html( (string) islabeya_home( "feat_{$islabeya_i}_text" ) ); ?></span>
				<?php if ( $islabeya_product && '' !== $islabeya_product->get_price() ) : ?>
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
				<a class="islabeya-btn islabeya-feat__cta" href="<?php echo esc_url( $islabeya_product ? $islabeya_product->get_permalink() : $islabeya_shop ); ?>"><?php esc_html_e( 'Comprar ahora', 'temaislabeya' ); ?><?php islabeya_icon( 'arrow-right' ); ?><span class="islabeya-sr-only">: <?php echo esc_html( $islabeya_product ? $islabeya_product->get_name() : (string) islabeya_home( "feat_{$islabeya_i}_title" ) ); ?></span></a>
			</div>
			<div class="islabeya-feat__art" aria-hidden="true">
				<span class="islabeya-feat__panel"></span>
				<?php echo islabeya_home_image( "feat_{$islabeya_i}_img", array( 'class' => 'islabeya-feat__img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress. ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
