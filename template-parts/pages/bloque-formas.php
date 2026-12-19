<?php
/**
 * Bloque «formas»: las formas de entrega con su color e icono de siempre (domicilio verde, recogida naranja, cabecera azul).
 *
 * @param array $args { id, titulo, items: array{variante,icono,titulo,texto}[] }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? '' ) ); ?></h2>
	<ul class="islabeya-pe__forms">
		<?php foreach ( $args['items'] as $islabeya_it ) : ?>
			<li class="islabeya-pe__form islabeya-pe__form--<?php echo esc_attr( $islabeya_it['variante'] ); ?>">
				<?php islabeya_icon( $islabeya_it['icono'] ); ?>
				<h3><?php echo esc_html( wp_strip_all_tags( $islabeya_it['titulo'] ) ); ?></h3>
				<p><?php echo wp_kses_post( islabeya_pe_text( $islabeya_it['texto'] ) ); ?></p>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
