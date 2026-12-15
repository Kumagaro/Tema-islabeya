<?php
/**
 * Pantalla de acceso a pantalla completa: panel de marca a un lado y formulario al otro
 * (REF: CUENTA: INICIAR SESIÓN / CREAR CUENTA; RF-217, RF-218, RF-219).
 *
 * Args: 'screen' (login|register|recover|reset).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_screen = $args['screen'] ?? 'login';
$islabeya_seller = islabeya_auth_state()['seller'];

// Textos del panel (REF: authTitle, authText y authPerks). Recuperar, «Revisa tu correo» y «Crea una contraseña nueva» comparten los de «recover».
if ( 'login' === $islabeya_screen ) {
	$islabeya_title = 'Bienvenido a IslaBeya';
	$islabeya_text  = 'Entra a tu cuenta para seguir tus pedidos, guardar favoritos y comprar más rápido.';
} elseif ( 'created' === $islabeya_screen ) {
	$islabeya_title = 'Vende tus productos en IslaBeya';
	$islabeya_text  = 'Publica tus productos, gestiona tu stock y recibe pagos seguros.';
} elseif ( 'register' !== $islabeya_screen ) {
	$islabeya_title = 'Recupera el acceso a tu cuenta';
	$islabeya_text  = 'Te enviaremos un enlace a tu correo para crear una nueva contraseña.';
} elseif ( $islabeya_seller ) {
	$islabeya_title = 'Vende tus productos en IslaBeya';
	$islabeya_text  = 'Publica tus productos, gestiona tu stock y recibe pagos seguros.';
} else {
	$islabeya_title = 'Crea tu cuenta en IslaBeya';
	$islabeya_text  = 'Compra en todas las tiendas y recibe tus productos donde estés.';
}
$islabeya_perks = in_array( $islabeya_screen, array( 'register', 'created' ), true ) && ( $islabeya_seller || 'created' === $islabeya_screen )
	? array(
		'store'             => 'Publica tus productos en minutos',
		'table-cells-large' => 'Gestiona precio, stock y variantes',
		'shield-halved'     => 'Recibe tus pagos de forma segura',
	)
	: array(
		'truck-fast'    => 'Rastrea tus envíos en tiempo real',
		'heart'         => 'Guarda favoritos y compra más rápido',
		'shield-halved' => 'Pagos seguros en cada compra',
	);
?>
<main class="islabeya-auth" id="islabeya-contenido">
	<div class="islabeya-auth__panel">
		<a class="islabeya-auth__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'IslaBeya, ir al inicio', 'temaislabeya' ); ?>"><?php islabeya_logo(); ?></a>
		<div class="islabeya-auth__intro">
			<h2 class="islabeya-auth__title"><?php echo esc_html( $islabeya_title ); ?></h2>
			<p class="islabeya-auth__text"><?php echo esc_html( $islabeya_text ); ?></p>
		</div>
		<ul class="islabeya-auth__perks">
			<?php foreach ( $islabeya_perks as $islabeya_icon => $islabeya_perk ) : ?>
				<li><span class="islabeya-auth__perk-icon"><?php islabeya_icon( $islabeya_icon ); ?></span><?php echo esc_html( $islabeya_perk ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<div class="islabeya-auth__form">
		<?php
		if ( 'reset' === $islabeya_screen ) {
			wc_get_template( 'myaccount/form-reset-password.php', islabeya_auth_state()['reset'] );
		} else {
			get_template_part( 'template-parts/auth/form', $islabeya_screen );
		}
		// «Nueva contraseña» no tenía salida: vuelve a iniciar sesión. El registro ya lleva sus términos en la casilla.
		if ( 'reset' === $islabeya_screen ) :
			?>
			<p class="islabeya-auth__switch"><a class="islabeya-auth__link" href="<?php echo esc_url( islabeya_auth_url( 'login' ) ); ?>">Volver a iniciar sesión</a></p>
		<?php endif; ?>
		<?php if ( 'register' !== $islabeya_screen ) : ?>
			<p class="islabeya-auth__switch"><a class="islabeya-auth__link" href="<?php echo esc_url( islabeya_url( 'terms' ) ); ?>" target="_blank" rel="noopener">Términos y condiciones<span class="islabeya-sr-only"> (se abre en otra pestaña)</span></a> · <a class="islabeya-auth__link" href="<?php echo esc_url( islabeya_url( 'privacy' ) ); ?>" target="_blank" rel="noopener">Política de privacidad<span class="islabeya-sr-only"> (se abre en otra pestaña)</span></a></p>
		<?php endif; ?>
	</div>
</main>
