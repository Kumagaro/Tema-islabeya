<?php
/**
 * Bloque «faq»: acordeón con details/summary (funciona con teclado y sin JS). El FAQPage JSON-LD sale de las mismas
 * preguntas visibles (inc/pages-especiales.php).
 *
 * @param array $args { id, titulo, items: array{p,r}[] }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? __( 'Preguntas frecuentes', 'temaislabeya' ) ) ); ?></h2>
	<div class="islabeya-pe__faq">
		<?php foreach ( $args['items'] as $islabeya_it ) : ?>
			<details>
				<summary><span><?php echo esc_html( wp_strip_all_tags( $islabeya_it['p'] ) ); ?></span><?php islabeya_icon( 'chevron-down' ); ?></summary>
				<div class="islabeya-pe__answer"><p><?php echo wp_kses_post( islabeya_pe_text( $islabeya_it['r'] ) ); ?></p></div>
			</details>
		<?php endforeach; ?>
	</div>
</section>
