<?php
/**
 * Pedido recibido — tarjeta de la REF (coDone, RF-216, T047). Sin direcciones, teléfono ni correo en pantalla
 * (Art. VIII.10); sin clave válida del pedido solo un mensaje neutro.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/thankyou.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.1.0
 *
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- ganchos y variables de las plantillas de WooCommerce.
$islabeya_order = islabeya_done_key_ok( $order ) ? $order : false;
?>
<div class="woocommerce-order islabeya-done">

	<?php if ( ! $islabeya_order ) : ?>

		<section class="islabeya-done__card">
			<h1 class="islabeya-done__title"><?php esc_html_e( 'No podemos mostrar este pedido.', 'temaislabeya' ); ?></h1>
			<div class="islabeya-done__actions">
				<a class="islabeya-btn islabeya-done__btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Seguir comprando', 'temaislabeya' ); ?></a>
			</div>
		</section>

	<?php else : ?>
		<?php
		do_action( 'woocommerce_before_thankyou', $islabeya_order->get_id() );
		$islabeya_extra = islabeya_done_gateway_output( $islabeya_order );
		$islabeya_shop  = home_url( '/' );
		?>

		<?php if ( $islabeya_order->has_status( 'failed' ) ) : ?>

			<section class="islabeya-done__card" role="alert">
				<span class="islabeya-done__icon islabeya-done__icon--error"><?php islabeya_icon( 'circle-exclamation' ); ?></span>
				<h1 class="islabeya-done__title"><?php esc_html_e( 'El pago no se pudo completar', 'temaislabeya' ); ?></h1>
				<p class="islabeya-done__text">
					<?php
					/* translators: %s: número de pedido. */
					printf( wp_kses( __( 'Tu pedido <strong>%s</strong> sigue sin pagar. Puedes intentarlo de nuevo con el mismo método u otro.', 'temaislabeya' ), array( 'strong' => array() ) ), esc_html( $islabeya_order->get_order_number() ) );
					?>
				</p>
				<?php echo $islabeya_extra ? '<div class="islabeya-done__extra">' . $islabeya_extra . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- salida de las pasarelas. ?>
				<div class="islabeya-done__actions">
					<a class="islabeya-btn islabeya-done__btn" href="<?php echo esc_url( $islabeya_order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Intentar de nuevo', 'temaislabeya' ); ?></a>
					<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $islabeya_shop ); ?>"><?php esc_html_e( 'Seguir comprando', 'temaislabeya' ); ?></a>
				</div>
			</section>

		<?php else : ?>
			<?php
			$islabeya_name     = $islabeya_order->get_billing_first_name();
			$islabeya_delivery = islabeya_done_delivery( $islabeya_order );
			ob_start();
			$islabeya_blocks      = islabeya_entrega_render_pedido( $islabeya_order ); // Bloques por forma de entrega (snapshot del pedido); sin él, el texto de siempre.
			$islabeya_blocks_html = ob_get_clean();
			?>

			<section class="islabeya-done__card" role="status">
				<span class="islabeya-done__icon"><?php islabeya_icon( 'check' ); ?></span>
				<h1 class="islabeya-done__title">
					<?php
					/* translators: %s: nombre de pila. */
					echo esc_html( $islabeya_name ? sprintf( __( '¡Gracias por tu compra, %s!', 'temaislabeya' ), $islabeya_name ) : __( '¡Gracias por tu compra!', 'temaislabeya' ) );
					?>
				</h1>
				<p class="islabeya-done__text">
					<?php
					/* translators: %s: número de pedido. */
					printf( wp_kses( __( 'Registramos tu pedido <strong>%s</strong>. Te enviaremos la confirmación y el seguimiento a tu correo.', 'temaislabeya' ), array( 'strong' => array() ) ), esc_html( $islabeya_order->get_order_number() ) );
					?>
				</p>

				<?php echo $islabeya_blocks_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en islabeya_entrega_render_pedido(). ?>

				<dl class="islabeya-done__summary">
					<dt><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></dt>
					<dd><?php echo esc_html( islabeya_checkout_texto_productos( $islabeya_order->get_item_count() ) ); ?></dd>
					<?php if ( ! $islabeya_blocks ) : ?>
					<dt><?php esc_html_e( 'Entrega', 'temaislabeya' ); ?></dt>
					<dd>
						<?php echo esc_html( $islabeya_delivery['text'] ); ?>
						<?php if ( $islabeya_delivery['eta'] ) : ?>
							<span class="islabeya-done__note"><?php islabeya_icon( 'calendar' ); ?><?php echo esc_html( $islabeya_delivery['eta'] ); ?></span>
						<?php endif; ?>
						<?php if ( $islabeya_delivery['coverage'] ) : ?>
							<span class="islabeya-done__note"><?php echo esc_html( $islabeya_delivery['coverage'] ); ?></span>
						<?php endif; ?>
					</dd>
					<?php endif; ?>
					<dt><?php esc_html_e( 'Pago', 'temaislabeya' ); ?></dt>
					<dd><?php echo esc_html( wp_strip_all_tags( $islabeya_order->get_payment_method_title() ) ); ?></dd>
					<dt class="islabeya-done__total"><?php esc_html_e( 'Total', 'temaislabeya' ); ?></dt>
					<dd class="islabeya-done__total"><?php echo wp_kses_post( $islabeya_order->get_formatted_order_total() ); ?></dd>
				</dl>

				<?php echo $islabeya_extra ? '<div class="islabeya-done__extra">' . $islabeya_extra . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- salida de las pasarelas. ?>

				<div class="islabeya-done__actions">
					<a class="islabeya-btn islabeya-done__btn" href="<?php echo esc_url( $islabeya_shop ); ?>"><?php esc_html_e( 'Seguir comprando', 'temaislabeya' ); ?></a>
					<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>"><?php esc_html_e( 'Rastrear mi pedido', 'temaislabeya' ); ?></a>
				</div>
			</section>

		<?php endif; ?>

	<?php endif; ?>

</div>
