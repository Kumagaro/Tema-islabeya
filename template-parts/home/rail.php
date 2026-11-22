<?php
/**
 * Portada: carrusel "Ofertas en {categoría}" (REF: <!-- CARRUSELES + BANNERS -->).
 * Args: 'n' (hueco del Personalizador, 1 a 5). Sin productos, no se pinta.
 * Flechas en escritorio, avance automático tarjeta a tarjeta y pausa (rails.js, DV-05). Sin JS, desplazamiento nativo.
 *
 * @see RF-207, DV-05, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_n    = (int) ( $args['n'] ?? 1 );
$islabeya_cat  = (int) islabeya_home( "rail_{$islabeya_n}_cat" );
$islabeya_rail = islabeya_home_rail_products( $islabeya_cat );
if ( ! $islabeya_rail['products'] ) {
	return;
}
$islabeya_term  = get_term( $islabeya_cat, 'product_cat' );
$islabeya_title = (string) islabeya_home( "rail_{$islabeya_n}_title" );
$islabeya_title = '' !== $islabeya_title ? $islabeya_title : mb_strtolower( $islabeya_term->name );
$islabeya_id    = 'islabeya-rail-' . $islabeya_n;
?>
<section class="islabeya-rail" aria-labelledby="<?php echo esc_attr( $islabeya_id ); ?>-h" data-islabeya-scroller data-islabeya-auto>
	<div class="islabeya-rail__head">
		<div class="islabeya-rail__title-row">
			<h2 id="<?php echo esc_attr( $islabeya_id ); ?>-h" class="islabeya-home-h2"><?php esc_html_e( 'Ofertas en', 'temaislabeya' ); ?> <strong><?php echo esc_html( $islabeya_title ); ?></strong></h2>
			<?php /* translators: %d: número de productos de la categoría. */ ?>
			<a class="islabeya-home-link" href="<?php echo esc_url( get_term_link( $islabeya_term ) ); ?>"><?php echo esc_html( sprintf( __( 'Ver todas (%d)', 'temaislabeya' ), $islabeya_rail['total'] ) ); ?></a>
		</div>
		<div class="islabeya-rail__nav">
			<button type="button" class="islabeya-rail__arrow" data-islabeya-scroll="-1" aria-label="<?php esc_attr_e( 'Anteriores', 'temaislabeya' ); ?>" hidden><?php islabeya_icon( 'chevron-left' ); ?></button>
			<button type="button" class="islabeya-rail__arrow" data-islabeya-scroll="1" aria-label="<?php esc_attr_e( 'Siguientes', 'temaislabeya' ); ?>" hidden><?php islabeya_icon( 'chevron-right' ); ?></button>
			<button type="button" class="islabeya-motion-toggle islabeya-motion-toggle--light" aria-label="<?php esc_attr_e( 'Pausar el movimiento', 'temaislabeya' ); ?>" hidden>
				<?php islabeya_icon( 'pause', 'islabeya-motion-toggle__pause' ); ?>
				<?php islabeya_icon( 'play', 'islabeya-motion-toggle__play' ); ?>
			</button>
		</div>
	</div>
	<ul class="islabeya-rail__track" data-islabeya-scroller-track>
		<?php
		foreach ( $islabeya_rail['products'] as $islabeya_product ) {
			echo '<li class="islabeya-rail__item">';
			get_template_part( 'template-parts/components/product-card', null, array( 'product' => $islabeya_product ) );
			echo '</li>';
		}
		?>
	</ul>
</section>
