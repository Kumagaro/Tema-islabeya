<?php
/**
 * Formulario del checkout (RF-224, T045): migas y título, columna «Tu pedido» y tarjeta «Finaliza tu compra» con
 * tres pasos numerados (1 Datos de contacto, 2 Entrega, 3 Método de pago). Sin JS los pasos se ven abiertos uno
 * debajo de otro y el formulario se envía entero (Art. VII); checkout-pasos.js muestra un paso a la vez.
 * El cupón va fuera de form.checkout (HTML válido, RF-040.CA3): ver islabeya_checkout_cupon_columna_derecha().
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- ganchos y variables de las plantillas de WooCommerce.

$islabeya_has_delivery = 'none' !== islabeya_checkout_modo(); // Sin paso 2 si todas las líneas son R1 (RF-041.CA9).
$islabeya_count        = WC()->cart->get_cart_contents_count();
?>
<div class="islabeya-checkout">
	<div class="islabeya-checkout-head">
		<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<span aria-hidden="true">›</span>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Carrito', 'temaislabeya' ); ?></a>
			<span aria-hidden="true">›</span>
			<span class="islabeya-crumbs__current" aria-current="page"><?php esc_html_e( 'Finalizar compra', 'temaislabeya' ); ?></span>
		</nav>
		<div class="islabeya-checkout-head__text">
			<h1 class="islabeya-checkout-head__title"><?php esc_html_e( 'Finalizar compra', 'temaislabeya' ); ?></h1>
			<?php /* translators: %d: número de productos. */ ?>
			<span class="islabeya-checkout-head__count"><?php echo esc_html( islabeya_checkout_texto_productos( $islabeya_count ) ); ?></span>
		</div>
	</div>

	<?php do_action( 'woocommerce_before_checkout_form', $checkout ); // Avisos y recordatorio de acceso (RF-040.CA2). ?>

	<?php // País, provincia y municipio: datos del tema para checkout-pasos.js (sin AJAX ni caché de WooCommerce). ?>
	<script type="application/json" id="islabeya-geo"><?php echo islabeya_checkout_geo_json(); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON con JSON_HEX_TAG. ?></script>

	<div class="islabeya-checkout__layout">
		<section class="islabeya-checkout-products" aria-labelledby="islabeya-pedido-titulo">
			<details class="islabeya-checkout-products__details" open>
				<summary class="islabeya-checkout-products__summary">
					<?php /* translators: %s: número de productos con su unidad. */ ?>
					<span class="islabeya-checkout-products__label"><?php echo esc_html( sprintf( __( 'Ver tu pedido (%s)', 'temaislabeya' ), islabeya_checkout_texto_productos( $islabeya_count ) ) ); ?></span>
					<span class="islabeya-checkout-products__total"><?php echo wp_kses_post( WC()->cart->get_total() ); ?></span>
				</summary>
				<h2 class="islabeya-checkout-products__title" id="islabeya-pedido-titulo"><?php esc_html_e( 'Tu pedido', 'temaislabeya' ); ?></h2>
				<?php islabeya_checkout_lista_productos(); ?>
				<?php // Importes y cupón (D-xxx de pasos-checkout-v2): WooCommerce refresca .woocommerce-checkout-review-order-table con cada recálculo. ?>
				<div id="order_review" class="woocommerce-checkout-review-order">
					<?php wc_get_template( 'checkout/review-order.php' ); ?>
				</div>
				<a class="islabeya-checkout-products__more" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Seguir comprando', 'temaislabeya' ); ?></a>
			</details>
		</section>

		<form name="checkout" method="post" class="checkout woocommerce-checkout islabeya-checkout-3pasos isla-form islabeya-checkout-card" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Datos para tu compra', 'temaislabeya' ); ?>">
			<div class="islabeya-checkout-card__head">
				<h2 class="islabeya-checkout-card__title"><?php esc_html_e( 'Finaliza tu compra', 'temaislabeya' ); ?></h2>
				<span class="islabeya-checkout-card__hint"><?php esc_html_e( 'Los campos con', 'temaislabeya' ); ?> <span class="islabeya-checkout-required" aria-hidden="true">*</span> <?php esc_html_e( 'son obligatorios.', 'temaislabeya' ); ?></span>
			</div>

			<?php // Pasos: sin JS son enlaces a cada sección; con JS (checkout-pasos.js) los pasos ya completados son botones para volver. ?>
			<?php
			$islabeya_steps = array( __( 'Datos de contacto', 'temaislabeya' ) );
			if ( $islabeya_has_delivery ) {
				$islabeya_steps[] = __( 'Entrega', 'temaislabeya' );
			}
			$islabeya_steps[] = __( 'Método de pago', 'temaislabeya' );
			?>
			<nav class="islabeya-checkout-stepper" aria-label="<?php esc_attr_e( 'Pasos de la compra', 'temaislabeya' ); ?>">
				<ol class="islabeya-checkout-stepper__list">
					<?php foreach ( $islabeya_steps as $islabeya_i => $islabeya_title ) : ?>
						<li class="islabeya-checkout-stepper__item">
							<a class="islabeya-checkout-stepper__link" href="#islabeya-step-<?php echo esc_attr( $islabeya_i + 1 ); ?>" data-step="<?php echo esc_attr( $islabeya_i + 1 ); ?>"><span class="islabeya-checkout-stepper__num" aria-hidden="true"><?php echo esc_html( $islabeya_i + 1 ); ?></span> <span class="islabeya-checkout-stepper__text"><?php echo esc_html( $islabeya_title ); ?></span></a>
						</li>
					<?php endforeach; ?>
				</ol>
			</nav>
			<?php // Alerta agrupada y aviso de paso para lectores de pantalla: las rellena checkout-pasos.js (sin JS no se usan). ?>
			<div class="islabeya-checkout-alert" id="islabeya-checkout-alert" role="alert" hidden>
				<?php islabeya_icon( 'triangle-exclamation', 'islabeya-checkout-alert__icon' ); ?>
				<div class="islabeya-checkout-alert__text">
					<span class="islabeya-checkout-alert__title"><?php esc_html_e( 'Faltan datos para completar tu compra', 'temaislabeya' ); ?></span>
					<ul class="islabeya-checkout-alert__list"></ul>
				</div>
			</div>
			<div class="islabeya-sr-only" id="islabeya-checkout-anuncio" aria-live="polite"></div>
			<template id="islabeya-field-error-tpl"><span class="islabeya-field-error"><?php islabeya_icon( 'circle-exclamation' ); ?><span></span></span></template>

			<?php if ( $checkout->get_checkout_fields() ) : ?>

				<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

				<fieldset class="islabeya-checkout-step islabeya-checkout-step--billing is-active" id="islabeya-step-1" data-step="1">
					<legend class="islabeya-checkout-step__header">
						<span class="islabeya-checkout-step__num">1</span>
						<h3 class="islabeya-checkout-step__title"><?php esc_html_e( 'Datos de contacto', 'temaislabeya' ); ?></h3>
					</legend>
					<div class="islabeya-checkout-step__body">
						<?php do_action( 'woocommerce_checkout_billing' ); ?>
					</div>
					<div class="islabeya-checkout-step__actions">
						<button type="button" class="islabeya-btn islabeya-checkout-btn islabeya-checkout-btn--next" data-step="1"><?php esc_html_e( 'Continuar', 'temaislabeya' ); ?></button>
					</div>
				</fieldset>

				<?php if ( $islabeya_has_delivery ) : ?>
					<fieldset class="islabeya-checkout-step islabeya-checkout-step--shipping" id="islabeya-step-2" data-step="2">
						<legend class="islabeya-checkout-step__header">
							<span class="islabeya-checkout-step__num">2</span>
							<h3 class="islabeya-checkout-step__title"><?php esc_html_e( 'Entrega', 'temaislabeya' ); ?></h3>
						</legend>
						<div class="islabeya-checkout-step__body">
							<?php do_action( 'woocommerce_checkout_shipping' ); ?>
						</div>
						<div class="islabeya-checkout-step__actions">
							<button type="button" class="islabeya-link-button islabeya-checkout-btn islabeya-checkout-btn--back" data-step="2"><?php esc_html_e( 'Volver', 'temaislabeya' ); ?></button>
							<button type="button" class="islabeya-btn islabeya-checkout-btn islabeya-checkout-btn--next" data-step="2"><?php esc_html_e( 'Continuar', 'temaislabeya' ); ?></button>
						</div>
					</fieldset>
				<?php endif; ?>

				<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

			<?php endif; ?>

			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
			<?php woocommerce_checkout_payment(); // Paso «Método de pago», resumen y «Confirmar pedido» (payment.php). ?>
			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
		</form>
		<?php // El cupón se envía con este formulario vacío, fuera de form.checkout (sus controles lo referencian con form=). ?>
		<form id="islabeya-coupon-form" method="post" action="<?php echo esc_url( wc_get_checkout_url() ); ?>"></form>
	</div>
</div>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
