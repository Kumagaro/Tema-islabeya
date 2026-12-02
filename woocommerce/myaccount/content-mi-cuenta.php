<?php
/**
 * Mi cuenta con sesión (REF: MI CUENTA; RF-220): migas, título, menú lateral y la pestaña activa.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_view = islabeya_account_view();
?>
<div class="islabeya-acct__bar">
	<nav class="islabeya-acct__crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
		<span aria-hidden="true">›</span>
		<span aria-current="page"><?php esc_html_e( 'Mi cuenta', 'temaislabeya' ); ?></span>
	</nav>
	<h1 class="islabeya-acct__h1"><?php esc_html_e( 'Mi cuenta', 'temaislabeya' ); ?></h1>
</div>
<div class="islabeya-acct__layout">
	<?php get_template_part( 'template-parts/account/side' ); ?>
	<div class="islabeya-acct__main">
		<?php
		wc_print_notices();
		if ( 'orders' === $islabeya_view ) {
			wc_get_template( 'myaccount/orders.php' );
		} elseif ( 'view-order' === $islabeya_view ) {
			wc_get_template( 'myaccount/view-order.php' );
		} else {
			get_template_part( 'template-parts/account/' . ( 'edit-address' === $islabeya_view ? 'direccion' : ( 'seguridad' === $islabeya_view ? 'seguridad' : 'datos' ) ) );
		}
		?>
	</div>
</div>
