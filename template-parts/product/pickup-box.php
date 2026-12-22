<?php
/**
 * Caja de entrega de un producto de recogida (Entrega v2, spec §2): tienda, dirección, teléfono y, si hay,
 * «Domicilio disponible en:» por provincia con costo y plazo. Los datos salen de islabeya_delivery_info().
 *
 * Args: 'product' (WC_Product), 'delivery' (resultado de islabeya_delivery_info con badge).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_d     = $args['delivery'];
$islabeya_pk    = $islabeya_d['pickup'];
$islabeya_zone  = islabeya_pickup_customer_zone( $args['product'] );
$islabeya_aviso = islabeya_delivery_aviso( $args['product'] ); // Dónde se vende (null = sin restricción) y si el cliente está en esa zona.
$islabeya_cost  = static function ( $a ) {
	return $a['costo'] > 0 ? wp_kses_post( wc_price( $a['costo'] ) ) : esc_html__( 'Gratis', 'temaislabeya' );
};
$islabeya_days  = static function ( $d ) {
	/* translators: 1: días mínimo, 2: días máximo */
	return esc_html( sprintf( __( '%1$d a %2$d días', 'temaislabeya' ), $d['min'], $d['max'] ) );
};
?>
<section class="islabeya-pickup" aria-labelledby="islabeya-h-pickup">
	<h2 id="islabeya-h-pickup" class="islabeya-pickup__title"><?php islabeya_icon( 'box' ); ?><?php esc_html_e( 'Recogida en la tienda', 'temaislabeya' ); ?></h2>
	<?php if ( $islabeya_aviso ) : ?>
		<p class="islabeya-pickup__only"><?php islabeya_icon( 'location-dot' ); ?><span><?php echo esc_html( $islabeya_aviso['texto'] ); ?>.</span></p>
		<?php if ( ! $islabeya_aviso['aqui'] ) : ?>
			<p class="islabeya-pickup__only islabeya-pickup__only--no" role="status"><?php islabeya_icon( 'triangle-exclamation' ); ?><strong><?php esc_html_e( 'No disponible en tu provincia', 'temaislabeya' ); ?></strong></p>
		<?php endif; ?>
	<?php endif; ?>
	<ul class="islabeya-pickup__list">
		<?php if ( $islabeya_pk['tienda'] ) : ?>
			<li><?php islabeya_icon( 'store' ); ?><strong><?php echo esc_html( $islabeya_pk['tienda'] ); ?></strong></li>
		<?php endif; ?>
		<?php if ( $islabeya_pk['direccion'] ) : ?>
			<li><?php islabeya_icon( 'location-dot' ); ?><span><span class="islabeya-sr-only"><?php esc_html_e( 'Dirección:', 'temaislabeya' ); ?> </span><?php echo esc_html( $islabeya_pk['direccion'] ); ?></span></li>
		<?php endif; ?>
		<?php if ( $islabeya_pk['municipio'] || $islabeya_pk['provincia'] ) : ?>
			<li><?php islabeya_icon( 'location-dot' ); ?><span><span class="islabeya-sr-only"><?php esc_html_e( 'Municipio y provincia:', 'temaislabeya' ); ?> </span><?php echo esc_html( implode( ', ', array_filter( array( $islabeya_pk['municipio'], $islabeya_pk['provincia'] ) ) ) ); ?></span></li>
		<?php endif; ?>
		<?php if ( $islabeya_pk['telefono'] ) : ?>
			<li><?php islabeya_icon( 'phone' ); ?><span><span class="islabeya-sr-only"><?php esc_html_e( 'Teléfono:', 'temaislabeya' ); ?> </span><?php echo esc_html( $islabeya_pk['telefono'] ); ?></span></li>
		<?php endif; ?>
	</ul>

	<?php if ( $islabeya_d['delivery_zones'] ) : ?>
		<?php if ( $islabeya_zone ) : ?>
			<p class="islabeya-pickup__you islabeya-pickup__you--<?php echo $islabeya_zone['ok'] ? 'yes' : 'no'; ?>">
				<?php
				if ( $islabeya_zone['ok'] ) {
					/* translators: 1: provincia o municipio, 2: lugar, 3: costo, 4: plazo */
					echo wp_kses_post( sprintf( __( 'Disponible a domicilio en tu %1$s (%2$s): %3$s · %4$s', 'temaislabeya' ), 'municipio' === $islabeya_zone['ambit'] ? __( 'municipio', 'temaislabeya' ) : __( 'provincia', 'temaislabeya' ), esc_html( $islabeya_zone['place'] ), $islabeya_cost( $islabeya_zone ), $islabeya_days( $islabeya_zone['dias'] ) ) );
				} elseif ( ! $islabeya_aviso || $islabeya_aviso['aqui'] ) {
					esc_html_e( 'En tu provincia solo puedes recoger.', 'temaislabeya' );
				}
				?>
			</p>
		<?php endif; ?>
		<h3 class="islabeya-pickup__sub"><?php esc_html_e( 'Domicilio disponible en:', 'temaislabeya' ); ?></h3>
		<ul class="islabeya-pickup__zones">
			<?php foreach ( $islabeya_d['delivery_zones'] as $islabeya_z ) : ?>
				<?php
				if ( ! $islabeya_z['ambitos'] ) {
					continue;
				}
				$islabeya_only = 1 === count( $islabeya_z['ambitos'] ) && 'cabecera' === $islabeya_z['ambitos'][0]['ambito'];
				?>
				<li>
					<strong><?php echo esc_html( $islabeya_z['provincia'] ); ?></strong>
					<?php if ( $islabeya_only ) : ?>
						<span><?php /* translators: %s: municipio cabecera */ echo esc_html( sprintf( __( 'solo en la cabecera: %s', 'temaislabeya' ), $islabeya_z['ambitos'][0]['municipio'] ) ); ?></span>
					<?php endif; ?>
					<ul>
						<?php foreach ( $islabeya_z['ambitos'] as $islabeya_a ) : ?>
							<li>
								<?php if ( ! $islabeya_only ) : ?>
									<span><?php echo esc_html( $islabeya_a['municipio'] ); ?><?php echo 'cabecera' === $islabeya_a['ambito'] ? esc_html( ' ' . __( '(cabecera)', 'temaislabeya' ) ) : ''; ?>:</span>
								<?php endif; ?>
								<span><?php echo wp_kses_post( $islabeya_cost( $islabeya_a ) . ' · ' . $islabeya_days( $islabeya_a['dias'] ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="islabeya-pickup__nota"><?php esc_html_e( 'El domicilio se cobra una sola vez por pedido y tienda (por viaje), sean 1 o más productos.', 'temaislabeya' ); ?></p>
	<?php endif; ?>
</section>
