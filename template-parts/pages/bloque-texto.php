<?php
/**
 * Bloque «texto»: título (h2), párrafos y lista opcional (lista_tipo: ul|ol).
 *
 * @param array $args { id, titulo, parrafos: string[], lista: string[], lista_tipo, despues: string[] }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_tag = 'ol' === ( $args['lista_tipo'] ?? 'ul' ) ? 'ol' : 'ul';
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>"<?php echo ! empty( $args['titulo'] ) ? ' aria-labelledby="' . esc_attr( $args['id'] ) . '-h"' : ''; ?>>
	<?php if ( ! empty( $args['titulo'] ) ) : ?>
		<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ) ); ?></h2>
	<?php endif; ?>
	<?php foreach ( (array) ( $args['parrafos'] ?? array() ) as $islabeya_p ) : ?>
		<p><?php echo wp_kses_post( islabeya_pe_text( $islabeya_p ) ); ?></p>
	<?php endforeach; ?>
	<?php if ( ! empty( $args['lista'] ) ) : ?>
		<<?php echo esc_attr( $islabeya_tag ); ?>>
			<?php foreach ( $args['lista'] as $islabeya_li ) : ?>
				<li><?php echo wp_kses_post( islabeya_pe_text( $islabeya_li ) ); ?></li>
			<?php endforeach; ?>
		</<?php echo esc_attr( $islabeya_tag ); ?>>
	<?php endif; ?>
	<?php foreach ( (array) ( $args['despues'] ?? array() ) as $islabeya_p ) : ?>
		<p><?php echo wp_kses_post( islabeya_pe_text( $islabeya_p ) ); ?></p>
	<?php endforeach; ?>
</section>
