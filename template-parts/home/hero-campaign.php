<?php
/**
 * Portada: diapositivas de la campaña dentro del carrusel principal (las pinta hero.php). Cada una es la imagen
 * completa, con su texto, dentro de un enlace: <picture> con la cuadrada en móvil (< 700 px) y la 1920×600 en
 * escritorio. data-ends la retira hero.js si la campaña vence con la página ya en caché (RA-16).
 *
 * @package IslaBeya
 *
 * @var array $args { slides: array de islabeya_home_campaign() }.
 */

defined( 'ABSPATH' ) || exit;

$islabeya_total = count( $args['slides'] );
foreach ( $args['slides'] as $islabeya_n => $islabeya_s ) :
	$islabeya_mobile = islabeya_home_image_data( "camp_{$islabeya_s['n']}_img_m" );
	?>
	<div class="islabeya-hero__slide islabeya-hero__slide--dark islabeya-hero__slide--camp" role="group" aria-roledescription="<?php esc_attr_e( 'diapositiva', 'temaislabeya' ); ?>"
		<?php /* translators: 1: número de diapositiva, 2: total. */ ?>
		aria-label="<?php echo esc_attr( sprintf( __( '%1$d de %2$d', 'temaislabeya' ), $islabeya_n + 1, $islabeya_total ) ); ?>" data-ends="<?php echo esc_attr( $islabeya_s['ends'] ); ?>">
		<a class="islabeya-hero__camp-link" href="<?php echo esc_url( $islabeya_s['url'] ); ?>">
			<picture>
				<?php if ( $islabeya_mobile ) : ?>
					<source media="(max-width: 699px)" srcset="<?php echo esc_url( $islabeya_mobile['url'] ); ?>" width="<?php echo esc_attr( $islabeya_mobile['width'] ); ?>" height="<?php echo esc_attr( $islabeya_mobile['height'] ); ?>">
				<?php endif; ?>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress.
				echo islabeya_home_image(
					"camp_{$islabeya_s['n']}_img_d",
					array(
						'class'         => 'islabeya-hero__camp-img',
						'alt'           => $islabeya_s['alt'],
						'loading'       => 0 === $islabeya_n ? 'eager' : 'lazy',
						'fetchpriority' => 0 === $islabeya_n ? 'high' : 'low',
					),
					'full'
				);
				?>
			</picture>
		</a>
	</div>
<?php endforeach; ?>
