<?php
/**
 * Bloque «pasos»: lista numerada con un título (h3) y un texto por paso.
 *
 * @param array $args { id, titulo, intro, items: array{titulo,texto}[] }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pe__sec islabeya-pe__sec--panel" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? '' ) ); ?></h2>
	<?php if ( ! empty( $args['intro'] ) ) : ?>
		<p><?php echo wp_kses_post( islabeya_pe_text( $args['intro'] ) ); ?></p>
	<?php endif; ?>
	<ol class="islabeya-pe__steps">
		<?php foreach ( $args['items'] as $islabeya_it ) : ?>
			<li>
				<h3><?php echo esc_html( wp_strip_all_tags( $islabeya_it['titulo'] ) ); ?></h3>
				<p><?php echo wp_kses_post( islabeya_pe_text( $islabeya_it['texto'] ) ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
