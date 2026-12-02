<?php
/**
 * Resultado del alta de un vendedor (RF-218.CA3 y CA4, T052): la dirección de su tienda y si ya puede vender.
 * Con la aprobación automática de Dokan (ajuste por defecto) entra ya; si el administrador la pide, queda en revisión.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_created = islabeya_auth_state()['created'];
?>
<div class="islabeya-auth__card">
	<div class="islabeya-auth__sent" role="status">
		<span class="islabeya-auth__sent-icon"><?php islabeya_icon( 'store' ); ?></span>
		<h1 class="islabeya-auth__h1">Tu tienda está creada</h1>
		<p class="islabeya-auth__lead">
			<?php echo esc_html( $islabeya_created['enabled'] ? 'Ya puedes publicar tus productos. Completa los datos de tu tienda desde tu panel.' : 'Recibimos tu solicitud. Revisaremos tu tienda y te avisaremos por correo cuando puedas publicar productos.' ); ?>
		</p>
		<p class="islabeya-auth__lead">Esta es la dirección de tu tienda: <a class="islabeya-auth__link" href="<?php echo esc_url( $islabeya_created['url'] ); ?>"><?php echo esc_html( $islabeya_created['url'] ); ?></a></p>
		<?php if ( $islabeya_created['logo'] ) : ?>
			<p class="islabeya-auth__lead">Tu tienda se creó, pero no pudimos guardar el logo. <?php echo esc_html( $islabeya_created['logo'] ); ?> Puedes subirlo desde Mi cuenta.</p>
		<?php endif; ?>
		<a class="islabeya-btn islabeya-btn--block islabeya-auth__submit" href="<?php echo esc_url( $islabeya_created['enabled'] && function_exists( 'dokan_get_navigation_url' ) ? dokan_get_navigation_url() : islabeya_url( 'account' ) ); ?>"><?php echo esc_html( $islabeya_created['enabled'] ? 'Ir a mi panel de vendedor' : 'Ir a mi cuenta' ); ?></a>
	</div>
</div>
