<?php
/**
 * Bloque «callout»: aviso destacado (variante: info, aviso u ok) con título opcional. Sin h2, así que no entra en el índice.
 *
 * @param array $args { variante, titulo, texto }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_v = in_array( $args['variante'] ?? 'info', array( 'info', 'aviso', 'ok' ), true ) ? $args['variante'] : 'info';
$islabeya_i = array(
	'info'  => 'circle-dot',
	'aviso' => 'triangle-exclamation',
	'ok'    => 'circle-check',
);
?>
<aside class="islabeya-pe__callout islabeya-pe__callout--<?php echo esc_attr( $islabeya_v ); ?>">
	<?php islabeya_icon( $islabeya_i[ $islabeya_v ] ); ?>
	<div>
		<?php if ( ! empty( $args['titulo'] ) ) : ?>
			<p class="islabeya-pe__callout-h"><strong><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ) ); ?></strong></p>
		<?php endif; ?>
		<p><?php echo wp_kses_post( islabeya_pe_text( $args['texto'] ?? '' ) ); ?></p>
	</div>
</aside>
