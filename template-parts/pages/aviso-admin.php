<?php
/**
 * Aviso solo para administradores: estado de la página y lista de huecos `[VERIFICAR]` pendientes.
 *
 * @param array $args { data: contenido de la página }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_info = islabeya_pe_admin_info( $args['data'] );
$islabeya_pub  = 'publish' === $islabeya_info['estado'];
if ( $islabeya_pub && ! $islabeya_info['huecos'] && ! $islabeya_info['sensible'] ) {
	return;
}
?>
<aside class="islabeya-pe__admin" role="note" aria-label="<?php esc_attr_e( 'Aviso para administradores', 'temaislabeya' ); ?>">
	<p><strong><?php esc_html_e( 'Aviso solo para administradores', 'temaislabeya' ); ?></strong></p>
	<p>
		<?php
		echo esc_html(
			$islabeya_pub
				? __( 'Esta página está publicada.', 'temaislabeya' )
				: __( 'Esta página está en borrador: los visitantes no la ven.', 'temaislabeya' )
		);
		if ( $islabeya_info['sensible'] ) {
			echo ' ' . esc_html__( 'Es un tema legal o aduanero: no la publiques sin revisión.', 'temaislabeya' );
		}
		?>
	</p>
	<?php if ( $islabeya_info['huecos'] ) : ?>
		<p>
			<?php
			/* translators: %d: número de huecos. */
			echo esc_html( sprintf( _n( 'Falta %d dato por verificar. Los bloques con huecos no se muestran a los visitantes:', 'Faltan %d datos por verificar. Los bloques con huecos no se muestran a los visitantes:', count( $islabeya_info['huecos'] ), 'temaislabeya' ), count( $islabeya_info['huecos'] ) ) );
			?>
		</p>
		<ul>
			<?php foreach ( $islabeya_info['huecos'] as $islabeya_h ) : ?>
				<li><strong><?php echo esc_html( $islabeya_h['donde'] ); ?>:</strong> <?php echo esc_html( $islabeya_h['nota'] ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</aside>
