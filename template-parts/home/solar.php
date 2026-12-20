<?php
/**
 * Portada: sección "Autonomía eléctrica" (REF: section.ib-sol). El "−X%" es el mayor descuento vigente de la
 * categoría (RF-204.CA4); sin descuento no se muestra. Va tras el cuarto carrusel.
 *
 * @see RF-207, DV-01, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_cat = (int) islabeya_home( 'solar_cat' );
$islabeya_url = $islabeya_cat && ! is_wp_error( get_term_link( $islabeya_cat, 'product_cat' ) ) ? get_term_link( $islabeya_cat, 'product_cat' ) : wc_get_page_permalink( 'shop' );
$islabeya_off = islabeya_home_max_discount( $islabeya_cat );
$islabeya_arm = islabeya_home_armador_url(); // El botón lleva al armador (decisión del dueño); sin armador publicado, a la categoría.
?>
<section class="islabeya-sol" aria-labelledby="islabeya-h-sol">
	<div class="islabeya-sol__copy">
		<span class="islabeya-sol__tag"><?php islabeya_icon( 'solar-panel' ); ?><?php echo esc_html( (string) islabeya_home( 'solar_tag' ) ); ?></span>
		<h2 id="islabeya-h-sol" class="islabeya-sol__h"><?php echo esc_html( (string) islabeya_home( 'solar_title' ) ); ?> <span><?php echo esc_html( (string) islabeya_home( 'solar_title_strong' ) ); ?></span></h2>
		<p class="islabeya-sol__p"><?php echo nl2br( esc_html( (string) islabeya_home( 'solar_text' ) ) ); ?></p>
		<div class="islabeya-sol__row">
			<a class="islabeya-btn islabeya-sol__cta" href="<?php echo esc_url( $islabeya_arm ? $islabeya_arm : $islabeya_url ); ?>"><?php echo esc_html( $islabeya_arm ? __( 'Arma tu kit', 'temaislabeya' ) : (string) islabeya_home( 'solar_button' ) ); ?><?php islabeya_icon( 'arrow-right' ); ?></a>
		</div>
	</div>
	<div class="islabeya-sol__art" aria-hidden="true">
		<span class="islabeya-sol__glow"></span>
		<?php
		foreach ( array(
			1 => 'panel',
			2 => 'inv',
			3 => 'bat',
		) as $islabeya_k => $islabeya_class ) {
			// phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress.
			echo islabeya_home_image( "solar_img_{$islabeya_k}", array( 'class' => 'islabeya-sol__img islabeya-sol__' . $islabeya_class ) );
		}
		?>
		<span class="islabeya-sol__floor"></span>
		<?php if ( $islabeya_off ) : ?>
			<span class="islabeya-sol__off"><b>-<?php echo esc_html( $islabeya_off ); ?>%</b><small><?php esc_html_e( 'de descuento', 'temaislabeya' ); ?></small></span>
		<?php endif; ?>
	</div>
</section>
