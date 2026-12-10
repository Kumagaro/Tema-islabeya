<?php
/**
 * Mi cuenta > tienda (WP-V): abrir una tienda siendo comprador, ver su estado (en revisión, activa, dejó de vender,
 * desactivada), dejar de vender y volver a vender. Cada estado pinta su bloque; el formulario es seller-form.php.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user_id = get_current_user_id();
$islabeya_status  = islabeya_seller_status( $islabeya_user_id );
$islabeya_info    = islabeya_seller_status_info( $islabeya_status );
$islabeya_err     = islabeya_seller_error_alert();
if ( $islabeya_err && ! islabeya_auth_state()['alert'] ) {
	islabeya_auth_state( array( 'alert' => $islabeya_err ) );
}
$islabeya_store = 'none' === $islabeya_status ? array() : dokan_get_store_info( $islabeya_user_id );
$islabeya_title = 'none' === $islabeya_status ? __( 'Vender en IslaBeya', 'temaislabeya' ) : __( 'Mi tienda', 'temaislabeya' );
?>
<section class="islabeya-acct__card islabeya-seller" aria-labelledby="islabeya-account-title">
	<div class="islabeya-acct__head">
		<h2 id="islabeya-account-title"><?php echo esc_html( $islabeya_title ); ?></h2>
		<p>
			<?php
			echo esc_html(
				'none' === $islabeya_status
					? __( 'Abre tu tienda con tu cuenta actual: no necesitas otro correo ni otra contraseña. Tus compras no cambian.', 'temaislabeya' )
					: __( 'El estado de tu tienda y lo que puedes hacer con ella.', 'temaislabeya' )
			);
			?>
		</p>
	</div>
	<?php get_template_part( 'template-parts/account/saved' ); ?>
	<?php islabeya_auth_alert(); ?>

	<?php if ( 'none' === $islabeya_status ) : ?>
		<?php get_template_part( 'template-parts/account/seller-form' ); ?>
	<?php else : ?>
		<div class="islabeya-seller__status islabeya-seller__status--<?php echo esc_attr( $islabeya_info['tone'] ); ?>">
			<span class="islabeya-seller__icon"><?php islabeya_icon( $islabeya_info['icon'] ); ?></span>
			<div class="islabeya-seller__body">
				<p class="islabeya-seller__label"><?php echo esc_html( $islabeya_info['label'] ); ?></p>
				<p class="islabeya-seller__text"><?php echo esc_html( $islabeya_info['text'] ); ?></p>
				<?php if ( ! empty( $islabeya_store['store_name'] ) ) : ?>
					<dl class="islabeya-seller__facts">
						<div><dt><?php esc_html_e( 'Tienda', 'temaislabeya' ); ?></dt><dd><?php echo esc_html( $islabeya_store['store_name'] ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Dirección', 'temaislabeya' ); ?></dt><dd><?php echo esc_html( dokan_get_store_url( $islabeya_user_id ) ); ?></dd></div>
					</dl>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( 'active' === $islabeya_status ) : ?>
			<div class="islabeya-acct__actions">
				<a class="islabeya-btn islabeya-acct__submit" href="<?php echo esc_url( dokan_get_navigation_url() ); ?>"><?php esc_html_e( 'Ir al panel de vendedor', 'temaislabeya' ); ?></a>
				<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( dokan_get_store_url( $islabeya_user_id ) ); ?>"><?php esc_html_e( 'Ver mi tienda', 'temaislabeya' ); ?></a>
			</div>
		<?php elseif ( 'stopped' === $islabeya_status ) : ?>
			<form class="islabeya-acct__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php if ( islabeya_seller_needs_approval() ) : ?>
					<p class="islabeya-seller__note"><?php esc_html_e( 'Un administrador revisará tu tienda antes de activarla. Tus productos volverán a publicarse cuando la aprueben.', 'temaislabeya' ); ?></p>
				<?php else : ?>
					<p class="islabeya-seller__note"><?php esc_html_e( 'Tu tienda se activa al momento y tus productos vuelven a publicarse tal como estaban.', 'temaislabeya' ); ?></p>
				<?php endif; ?>
				<input type="hidden" name="action" value="islabeya_resume_selling">
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( islabeya_seller_account_url() ); ?>">
				<?php wp_nonce_field( 'islabeya_resume_selling', 'islabeya_seller_nonce' ); ?>
				<div class="islabeya-acct__actions">
					<button type="submit" class="islabeya-btn islabeya-acct__submit"><?php esc_html_e( 'Reactivar mi tienda', 'temaislabeya' ); ?></button>
				</div>
			</form>
		<?php endif; ?>
	<?php endif; ?>
</section>

<?php if ( 'active' === $islabeya_status ) : ?>
	<section class="islabeya-acct__card islabeya-seller islabeya-seller--danger" aria-labelledby="islabeya-seller-stop-title">
		<div class="islabeya-acct__head">
			<h2 id="islabeya-seller-stop-title"><?php esc_html_e( 'Dejar de vender', 'temaislabeya' ); ?></h2>
			<p><?php esc_html_e( 'Si ya no quieres vender, desactiva tu tienda. No borramos nada y puedes volver cuando quieras.', 'temaislabeya' ); ?></p>
		</div>
		<ul class="islabeya-seller__list">
			<li><?php esc_html_e( 'Tu tienda y tus productos dejan de verse en IslaBeya.', 'temaislabeya' ); ?></li>
			<li><?php esc_html_e( 'Tus productos pasan a borrador y se restauran si vuelves a vender.', 'temaislabeya' ); ?></li>
			<li><?php esc_html_e( 'Tu cuenta, tus compras y tu historial siguen igual.', 'temaislabeya' ); ?></li>
			<li><?php esc_html_e( 'Solo puedes dejar de vender sin pedidos pendientes de completar.', 'temaislabeya' ); ?></li>
		</ul>
		<?php islabeya_seller_stop_button(); ?>
	</section>
<?php endif; ?>
