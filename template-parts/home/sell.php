<?php
/**
 * Portada: "Vende tus productos en IslaBeya" (REF: section.ib-sell). Textos fijos de la REF; la mención de
 * las familias en Cuba está permitida aquí, en la portada (DV-06). "Empezar a vender" abre el registro de vendedor.
 *
 * @see RF-210, DV-01, DV-06, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_steps = array(
	array( __( 'Crea tu cuenta', 'temaislabeya' ), __( 'Regístrate como vendedor', 'temaislabeya' ) ),
	array( __( 'Publica tus productos', 'temaislabeya' ), __( 'Precio, stock y variantes en un solo lugar', 'temaislabeya' ) ),
	array( __( 'Vende y recibe tus pagos', 'temaislabeya' ), __( 'Transacciones seguras', 'temaislabeya' ) ),
);
?>
<section id="vender" class="islabeya-sell" aria-labelledby="islabeya-h-sell">
	<div class="islabeya-sell__top">
		<div class="islabeya-sell__copy">
			<span class="islabeya-sell__eyebrow"><?php islabeya_icon( 'store' ); ?><?php esc_html_e( 'Para vendedores', 'temaislabeya' ); ?></span>
			<h2 id="islabeya-h-sell" class="islabeya-sell__h"><?php esc_html_e( 'Vende tus productos', 'temaislabeya' ); ?> <span><?php esc_html_e( 'en IslaBeya', 'temaislabeya' ); ?></span></h2>
			<p class="islabeya-sell__p"><?php esc_html_e( 'Abre tu tienda en nuestra plataforma, publica tu catálogo y llega a clientes que compran para sus familias en Cuba.', 'temaislabeya' ); ?></p>
			<ul class="islabeya-sell__pts">
				<li><?php islabeya_icon( 'circle-check' ); ?><?php esc_html_e( 'Gestiona precios, stock y variantes', 'temaislabeya' ); ?></li>
				<li><?php islabeya_icon( 'circle-check' ); ?><?php esc_html_e( 'Los cobros los gestiona IslaBeya', 'temaislabeya' ); ?></li>
				<li><?php islabeya_icon( 'circle-check' ); ?><?php esc_html_e( 'Tu tienda con logo y página propia', 'temaislabeya' ); ?></li>
			</ul>
			<?php // shortcut: el registro actual solo lee el rol por POST; F4 (RF-218) lo preselecciona con ?role=seller. ?>
			<a class="islabeya-btn islabeya-sell__cta" href="<?php echo esc_url( add_query_arg( 'role', 'seller', islabeya_url( 'register' ) ) ); ?>"><?php esc_html_e( 'Empezar a vender', 'temaislabeya' ); ?><?php islabeya_icon( 'arrow-right' ); ?></a>
		</div>
		<div class="islabeya-sell__art" aria-hidden="true">
			<div class="islabeya-sell__card">
				<div class="islabeya-sell__card-hd"><span class="islabeya-sell__av"><?php islabeya_icon( 'store' ); ?></span><span class="islabeya-sell__card-t"><b><?php esc_html_e( 'Tu tienda', 'temaislabeya' ); ?></b><small><i></i><?php esc_html_e( 'Abierta', 'temaislabeya' ); ?></small></span></div>
				<div class="islabeya-sell__rows">
					<?php foreach ( array( array( 'box', __( 'En venta', 'temaislabeya' ) ), array( 'solar-panel', __( 'En venta', 'temaislabeya' ) ), array( 'blender', __( 'Borrador', 'temaislabeya' ) ) ) as $islabeya_k => $islabeya_row ) : ?>
						<div class="islabeya-sell__row"><span class="islabeya-sell__th"><?php islabeya_icon( $islabeya_row[0] ); ?></span><span class="islabeya-sell__ln"><em></em><em></em></span><span class="islabeya-sell__chip<?php echo 2 === $islabeya_k ? ' islabeya-sell__chip--draft' : ''; ?>"><?php echo esc_html( $islabeya_row[1] ); ?></span></div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="islabeya-sell__toast"><span class="islabeya-sell__toast-ico"><?php islabeya_icon( 'bag-shopping' ); ?></span><span><b><?php esc_html_e( 'Nuevo pedido', 'temaislabeya' ); ?></b><small><?php esc_html_e( 'Te avisamos al momento', 'temaislabeya' ); ?></small></span></div>
		</div>
	</div>
	<ol class="islabeya-sell__steps">
		<?php foreach ( $islabeya_steps as $islabeya_k => $islabeya_step ) : ?>
			<li><span class="islabeya-sell__n" aria-hidden="true"><?php echo esc_html( $islabeya_k + 1 ); ?></span><span class="islabeya-sell__st"><b><?php echo esc_html( $islabeya_step[0] ); ?></b><small><?php echo esc_html( $islabeya_step[1] ); ?></small></span></li>
		<?php endforeach; ?>
	</ol>
</section>
