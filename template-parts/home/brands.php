<?php
/**
 * Portada: marquesina de marcas (REF: <!-- MARCAS -->). Hasta 12 huecos del Personalizador.
 * La lista se repite para el bucle continuo; las copias van ocultas a los lectores de pantalla.
 * Pausa con el ratón, el foco o el botón, y sin movimiento con prefers-reduced-motion (marquee.js, DV-05).
 *
 * @see RF-209, DV-05, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_brands = array();
for ( $islabeya_i = 1; $islabeya_i <= ISLABEYA_HOME_BRANDS; $islabeya_i++ ) {
	$islabeya_img = (int) islabeya_home( "brand_{$islabeya_i}_img" );
	if ( $islabeya_img ) {
		$islabeya_brands[] = array(
			'img'  => $islabeya_img,
			'name' => (string) islabeya_home( "brand_{$islabeya_i}_name" ),
			'link' => (string) islabeya_home( "brand_{$islabeya_i}_link" ),
		);
	}
}
if ( ! $islabeya_brands ) {
	return;
}
?>
<section class="islabeya-brands" aria-labelledby="islabeya-h-brands">
	<div class="islabeya-brands__head">
		<h2 id="islabeya-h-brands" class="islabeya-home-h2"><?php esc_html_e( 'Marcas', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'colaboradoras', 'temaislabeya' ); ?></strong></h2>
		<button type="button" class="islabeya-motion-toggle islabeya-motion-toggle--light" aria-label="<?php esc_attr_e( 'Pausar el movimiento', 'temaislabeya' ); ?>" hidden>
			<?php islabeya_icon( 'pause', 'islabeya-motion-toggle__pause' ); ?>
			<?php islabeya_icon( 'play', 'islabeya-motion-toggle__play' ); ?>
		</button>
	</div>
	<div class="islabeya-mq" data-islabeya-marquee>
		<div class="islabeya-mq__track">
			<?php for ( $islabeya_copy = 0; $islabeya_copy < 4; $islabeya_copy++ ) : ?>
				<ul class="islabeya-mq__set"<?php echo $islabeya_copy ? ' aria-hidden="true"' : ' aria-label="' . esc_attr__( 'Marcas colaboradoras', 'temaislabeya' ) . '"'; ?>>
					<?php
					foreach ( $islabeya_brands as $islabeya_brand ) :
						$islabeya_image = wp_get_attachment_image(
							$islabeya_brand['img'],
							'medium',
							false,
							array(
								'alt'       => $islabeya_copy ? '' : $islabeya_brand['name'],
								'loading'   => 'lazy',
								'draggable' => 'false',
							)
						);
						?>
						<li class="islabeya-mq__brand">
							<?php if ( $islabeya_brand['link'] && ! $islabeya_copy ) : ?>
								<a href="<?php echo esc_url( $islabeya_brand['link'] ); ?>"><?php echo $islabeya_image; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress. ?></a>
								<?php
							else :
								echo $islabeya_image; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress.
							endif;
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endfor; ?>
		</div>
	</div>
</section>
