<?php
/**
 * Portada: carrusel principal (RF-204).
 *
 * - Sin campaña: los tres banners fijos (template-parts/home/banners.php), deslizables, sin giro automático.
 * - Campaña activa (islabeya_home_campaign()): sus diapositivas van solas y los banners quedan ocultos
 *   (data-fallback); hero.js los muestra si la campaña vence con la página ya en caché.
 * - Sin JS se desliza igual; los puntos y las flechas los muestra hero.js.
 *
 * @see RF-204, DV-01, DV-05, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_camp = islabeya_home_campaign();
?>
<section class="islabeya-hero<?php echo $islabeya_camp ? ' islabeya-hero--camp' : ''; ?>" aria-roledescription="<?php esc_attr_e( 'carrusel', 'temaislabeya' ); ?>" aria-label="<?php esc_attr_e( 'Destacados', 'temaislabeya' ); ?>" data-islabeya-hero>
	<?php if ( $islabeya_camp ) : ?>
		<h1 class="islabeya-sr-only" data-ends="<?php echo esc_attr( $islabeya_camp[0]['ends'] ); ?>"><?php esc_html_e( 'Ofertas de Black Friday en IslaBeya', 'temaislabeya' ); ?></h1>
	<?php endif; ?>
	<div class="islabeya-hero__track">
		<?php
		if ( $islabeya_camp ) {
			get_template_part( 'template-parts/home/hero-campaign', null, array( 'slides' => $islabeya_camp ) );
		}
		get_template_part( 'template-parts/home/banners', null, array( 'camp' => (bool) $islabeya_camp ) );
		?>
	</div>
	<div class="islabeya-hero__controls" hidden>
		<button type="button" class="islabeya-hero__arrow" data-step="-1" aria-label="<?php esc_attr_e( 'Banner anterior', 'temaislabeya' ); ?>"><?php islabeya_icon( 'chevron-left' ); ?></button>
		<?php for ( $islabeya_n = 0; $islabeya_n < 3; $islabeya_n++ ) : // hero.js ajusta cuántos quedan. ?>
			<?php /* translators: %d: número de diapositiva. */ ?>
			<button type="button" class="islabeya-hero__dot" aria-label="<?php echo esc_attr( sprintf( __( 'Ver banner %d', 'temaislabeya' ), $islabeya_n + 1 ) ); ?>"<?php echo 0 === $islabeya_n ? ' aria-current="true"' : ''; ?>><span></span></button>
		<?php endfor; ?>
		<button type="button" class="islabeya-hero__arrow" data-step="1" aria-label="<?php esc_attr_e( 'Banner siguiente', 'temaislabeya' ); ?>"><?php islabeya_icon( 'chevron-right' ); ?></button>
		<?php if ( $islabeya_camp ) : ?>
			<button type="button" class="islabeya-motion-toggle" aria-label="<?php esc_attr_e( 'Pausar el movimiento', 'temaislabeya' ); ?>">
				<?php islabeya_icon( 'pause', 'islabeya-motion-toggle__pause' ); ?>
				<?php islabeya_icon( 'play', 'islabeya-motion-toggle__play' ); ?>
			</button>
		<?php endif; ?>
	</div>
</section>
