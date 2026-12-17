<?php
/**
 * Menú de cuenta de la cabecera (escritorio). Solo con sesión.
 * Sin JS, el botón es un enlace a "Mi cuenta"; con JS abre el desplegable (patrón de divulgación).
 *
 * @see RF-201.CA1, RF-222
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user  = $args['user'];
$islabeya_name  = islabeya_user_first_name( $islabeya_user );
$islabeya_panel = islabeya_seller_link(); // Mi tienda, o «(en revisión)» / «(desactivada)» (WP-V).
?>
<div class="islabeya-account islabeya-desk-only">
	<a class="islabeya-account__toggle" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>" aria-expanded="false" aria-controls="islabeya-account-menu">
		<span class="islabeya-avatar islabeya-avatar--md" aria-hidden="true"><?php islabeya_user_avatar( $islabeya_user ); ?></span>
		<?php /* translators: %s: nombre del usuario. */ ?>
		<span class="islabeya-account__hello"><?php echo esc_html( sprintf( __( 'Hola, %s', 'temaislabeya' ), $islabeya_name ) ); ?></span>
		<span class="islabeya-sr-only"><?php esc_html_e( ': mi cuenta', 'temaislabeya' ); ?></span>
	</a>
	<div id="islabeya-account-menu" class="islabeya-account__menu" hidden>
		<div class="islabeya-account__head">
			<span class="islabeya-account__name"><?php echo esc_html( $islabeya_name ); ?></span>
			<span class="islabeya-account__email" title="<?php echo esc_attr( $islabeya_user->user_email ); ?>"><?php echo esc_html( $islabeya_user->user_email ); ?></span>
			<?php if ( islabeya_is_seller( $islabeya_user->ID ) ) : ?>
				<span class="islabeya-account__seller"><?php esc_html_e( 'Cuenta de vendedor', 'temaislabeya' ); ?></span>
			<?php endif; ?>
		</div>
		<a class="islabeya-account__item" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><?php islabeya_icon( 'user' ); ?><?php esc_html_e( 'Mi cuenta', 'temaislabeya' ); ?></a>
		<a class="islabeya-account__item" href="<?php echo esc_url( islabeya_url( 'orders' ) ); ?>"><?php islabeya_icon( 'bag-shopping' ); ?><?php esc_html_e( 'Mis compras', 'temaislabeya' ); ?></a>
		<?php if ( $islabeya_panel ) : ?>
			<a class="islabeya-account__item islabeya-account__item--panel" href="<?php echo esc_url( $islabeya_panel['url'] ); ?>" aria-label="<?php echo esc_attr( $islabeya_panel['aria'] ); ?>"><?php islabeya_icon( 'store' ); ?><?php echo esc_html( $islabeya_panel['label'] ); ?></a>
		<?php endif; ?>
		<a class="islabeya-account__item islabeya-account__item--logout islabeya-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php islabeya_icon( 'right-from-bracket' ); ?><?php esc_html_e( 'Cerrar sesión', 'temaislabeya' ); ?></a>
	</div>
</div>
