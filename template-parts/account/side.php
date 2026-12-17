<?php
/**
 * Menú de la cuenta (REF: aside «Menú de la cuenta»): avatar con inicial (o foto de T055), nombre, correo, tipo de
 * cuenta, pestañas y «Cerrar sesión» (con el diálogo de confirmación de la cabecera).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user    = wp_get_current_user();
$islabeya_name    = trim( $islabeya_user->first_name . ' ' . $islabeya_user->last_name );
$islabeya_name    = '' !== $islabeya_name ? $islabeya_name : $islabeya_user->display_name;
$islabeya_current = 'view-order' === islabeya_account_view() ? 'orders' : islabeya_account_view();
?>
<aside class="islabeya-acct__side" aria-label="<?php esc_attr_e( 'Menú de la cuenta', 'temaislabeya' ); ?>">
	<div class="islabeya-acct__who">
		<span class="islabeya-acct__avwrap">
			<span class="islabeya-avatar islabeya-acct__avatar"><?php islabeya_user_avatar( $islabeya_user ); ?></span>
			<?php
			/** Botón de la cámara hacia la foto de Datos personales (inc/avatar.php, T055). */
			do_action( 'islabeya_account_avatar_actions', $islabeya_user );
			?>
		</span>
		<span class="islabeya-acct__ident">
			<span class="islabeya-acct__name"><?php echo esc_html( $islabeya_name ); ?></span>
			<span class="islabeya-acct__email" title="<?php echo esc_attr( $islabeya_user->user_email ); ?>"><?php echo esc_html( $islabeya_user->user_email ); ?></span>
			<span class="islabeya-pill islabeya-acct__badge"><?php echo esc_html( islabeya_is_seller( $islabeya_user->ID ) ? __( 'Cuenta de vendedor', 'temaislabeya' ) : __( 'Cuenta de comprador', 'temaislabeya' ) ); ?></span>
		</span>
	</div>
	<nav class="islabeya-acct__nav" aria-label="<?php esc_attr_e( 'Secciones de la cuenta', 'temaislabeya' ); ?>">
		<ul>
			<?php foreach ( islabeya_account_tabs() as $islabeya_endpoint => $islabeya_tab ) : ?>
				<li>
					<a href="<?php echo esc_url( islabeya_account_url( $islabeya_endpoint ) ); ?>"<?php echo $islabeya_endpoint === $islabeya_current ? ' aria-current="page"' : ''; ?>>
						<?php islabeya_icon( $islabeya_tab['icon'] ); ?>
						<?php echo esc_html( $islabeya_tab['label'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
			<?php $islabeya_panel = islabeya_seller_link(); ?>
			<?php if ( $islabeya_panel && 'active' === $islabeya_panel['status'] ) : // Entrada al panel de Dokan: no es un endpoint de la cuenta (en revisión o desactivada lo dice la pestaña de la tienda). ?>
				<li>
					<a href="<?php echo esc_url( $islabeya_panel['url'] ); ?>" aria-label="<?php echo esc_attr( $islabeya_panel['aria'] ); ?>">
						<?php islabeya_icon( 'store' ); ?>
						<?php esc_html_e( 'Mi tienda', 'temaislabeya' ); ?>
					</a>
				</li>
			<?php endif; ?>
		</ul>
	</nav>
	<a class="islabeya-acct__logout islabeya-logout" href="<?php echo esc_url( wc_logout_url( home_url( '/' ) ) ); ?>"><?php islabeya_icon( 'right-from-bracket' ); ?><?php esc_html_e( 'Cerrar sesión', 'temaislabeya' ); ?></a>
</aside>
