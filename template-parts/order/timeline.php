<?php
/**
 * Cronología del pedido (RF-227, DV-17): Recibido, En preparación, Enviado o Listo para recoger, Entregado.
 * La usan el seguimiento (woocommerce/order/tracking.php) y el detalle de «Mis compras» (T054).
 *
 * Args: 'step' (1 a 4, el paso actual; ver islabeya_track_status()), 'pickup' (bool: todas las líneas se recogen).
 *
 * @see RF-227, RF-220.CA2, T048, T054
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_step  = (int) ( $args['step'] ?? 0 );
$islabeya_steps = array(
	1 => __( 'Recibido', 'temaislabeya' ),
	2 => __( 'En preparación', 'temaislabeya' ),
	3 => ! empty( $args['pickup'] ) ? __( 'Listo para recoger', 'temaislabeya' ) : __( 'Enviado', 'temaislabeya' ),
	4 => __( 'Entregado', 'temaislabeya' ),
);

if ( ! $islabeya_step ) {
	return;
}
?>
<ol class="islabeya-track__steps" aria-label="<?php esc_attr_e( 'Progreso del pedido', 'temaislabeya' ); ?>">
	<?php foreach ( $islabeya_steps as $islabeya_n => $islabeya_label ) : ?>
		<?php $islabeya_class = $islabeya_n < $islabeya_step ? 'is-done' : ( $islabeya_n === $islabeya_step ? 'is-current' : '' ); ?>
		<li class="islabeya-track__step <?php echo esc_attr( $islabeya_class ); ?>"<?php echo 'is-current' === $islabeya_class ? ' aria-current="step"' : ''; ?>>
			<span class="islabeya-track__dot"><?php islabeya_icon( 'is-done' === $islabeya_class ? 'check' : 'circle-dot' ); ?></span>
			<span><?php echo esc_html( $islabeya_label ); ?><span class="islabeya-sr-only"><?php echo esc_html( 'is-done' === $islabeya_class ? __( ': completado', 'temaislabeya' ) : ( 'is-current' === $islabeya_class ? __( ': paso actual', 'temaislabeya' ) : __( ': pendiente', 'temaislabeya' ) ) ); ?></span></span>
		</li>
	<?php endforeach; ?>
</ol>
