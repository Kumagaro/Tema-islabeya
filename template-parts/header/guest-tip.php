<?php
/**
 * Aviso para visitantes sin sesión (REF: .ib-tip). Se pinta en el servidor solo sin sesión (DT-16)
 * y lo muestra guest-tip.js. No se imprime en las páginas de acceso (plantillas a pantalla completa).
 *
 * El texto se anuncia una vez por visita desde la región oculta (islabeya_tip_announced, RF-203.CA2).
 *
 * @see RF-203, DT-16, DV-01 (G4)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="islabeya-tip" class="islabeya-tip" data-open="false" hidden>
	<p class="islabeya-tip__title"><?php esc_html_e( 'Crea tu cuenta o inicia sesión para una mejor experiencia', 'temaislabeya' ); ?></p>
	<p class="islabeya-tip__text"><?php esc_html_e( 'Compra, guarda tus favoritos y sigue tus pedidos.', 'temaislabeya' ); ?></p>
	<div class="islabeya-tip__row">
		<a class="islabeya-tip__join" href="<?php echo esc_url( islabeya_url( 'register' ) ); ?>"><?php esc_html_e( 'Crear cuenta', 'temaislabeya' ); ?></a>
		<a class="islabeya-tip__login" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><?php esc_html_e( 'Iniciar sesión', 'temaislabeya' ); ?></a>
		<button type="button" class="islabeya-tip__close" aria-label="<?php esc_attr_e( 'Cerrar aviso', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></button>
	</div>
	<p class="islabeya-sr-only" role="status" data-islabeya-tip-announce></p>
</div>
