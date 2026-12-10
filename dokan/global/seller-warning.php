<?php
/**
 * Aviso de Dokan «tu cuenta no está habilitada para vender» (WP-H1), con el aviso del panel del tema.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// Con tienda en revisión, desactivada o dejada de vender, el tema ya pinta su aviso de estado (inc/seller-conversion.php).
if ( function_exists( 'islabeya_seller_status' ) && in_array( islabeya_seller_status( get_current_user_id() ), array( 'pending', 'stopped', 'disabled' ), true ) ) {
	return;
}
?>
<div class="islabeya-dsh-notice islabeya-dsh-notice--warning">
	<?php islabeya_icon( 'triangle-exclamation' ); ?>
	<div class="islabeya-dsh-notice__text">
		<strong><?php esc_html_e( 'Tu tienda aún no está habilitada para vender', 'temaislabeya' ); ?></strong>
		<p><?php esc_html_e( 'Contacta con el equipo de IslaBeya para que la apruebe.', 'temaislabeya' ); ?></p>
	</div>
</div>
