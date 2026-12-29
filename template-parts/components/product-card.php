<?php
/**
 * Tarjeta de producto (REF: article.ib-pcard).
 *
 * Toda la tarjeta lleva al producto: el enlace del nombre se extiende sobre ella (sin JS). El corazón,
 * la tienda y el botón del carrito quedan por encima.
 *
 * Args: 'product' (WC_Product, por defecto el global), 'heading' (h2 o h3, por defecto h3).
 *
 * @see RF-212, DV-01, DV-03, DV-09, DV-13, DV-15, DV-18, ACLARAR-123
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_product = $args['product'] ?? ( $GLOBALS['product'] ?? null );
if ( ! $islabeya_product instanceof WC_Product ) {
	return;
}
$islabeya_heading  = $args['heading'] ?? 'h3';
$islabeya_heading  = in_array( $islabeya_heading, array( 'h2', 'h3' ), true ) ? $islabeya_heading : 'h3';
$islabeya_id       = $islabeya_product->get_id();
$islabeya_name     = $islabeya_product->get_name();
$islabeya_url      = $islabeya_product->get_permalink();
$islabeya_off      = islabeya_product_discount_pct( $islabeya_product );
$islabeya_sold_out = ! $islabeya_product->is_in_stock();
$islabeya_delivery = islabeya_delivery_info( $islabeya_product );
$islabeya_consulta = 'consulta' === $islabeya_delivery['mode'] ? islabeya_consulta_info( $islabeya_product ) : null; // Solo consulta: sin carrito, botón de WhatsApp.
$islabeya_classes  = array( 'islabeya-pcard' );
if ( has_term( 'combos', 'product_cat', $islabeya_id ) ) {
	$islabeya_classes[] = 'islabeya-pcard--combos'; // La REF no recorta ni refleja las imágenes de combos.
}
if ( $islabeya_consulta ) {
	$islabeya_classes[] = 'islabeya-pcard--consulta'; // Pieza: sin recorte ni reflejo.
}

// Precio: rango de variables como "Desde" (DV-13, RF-013.CA2); el anterior solo en productos simples.
$islabeya_before = '';
$islabeya_price  = '';
if ( '' !== $islabeya_product->get_price() ) {
	if ( $islabeya_product->is_type( 'variable' ) ) {
		$islabeya_min   = $islabeya_product->get_variation_price( 'min', true );
		$islabeya_price = wc_price( $islabeya_min );
		if ( $islabeya_min !== $islabeya_product->get_variation_price( 'max', true ) ) {
			/* translators: %s: precio mínimo. */
			$islabeya_price = sprintf( __( 'Desde %s', 'temaislabeya' ), $islabeya_price );
		}
	} else {
		$islabeya_price = wc_price( wc_get_price_to_display( $islabeya_product ) );
		if ( $islabeya_off ) {
			$islabeya_before = wc_price( wc_get_price_to_display( $islabeya_product, array( 'price' => $islabeya_product->get_regular_price() ) ) );
		}
	}
}

// Tienda del vendedor (Dokan).
$islabeya_store = array();
if ( function_exists( 'dokan_get_store_info' ) ) {
	$islabeya_vendor = (int) get_post_field( 'post_author', $islabeya_id );
	$islabeya_info   = dokan_get_store_info( $islabeya_vendor );
	if ( ! empty( $islabeya_info['store_name'] ) ) {
		$islabeya_logo  = ! empty( $islabeya_info['gravatar'] ) ? wp_get_attachment_image_url( (int) $islabeya_info['gravatar'], 'thumbnail' ) : '';
		$islabeya_store = array(
			'name' => $islabeya_info['store_name'],
			'url'  => dokan_get_store_url( $islabeya_vendor ),
			'logo' => $islabeya_logo,
		);
	}
}

// Botón del carrito con el controlador nativo de WooCommerce (C-4); sin JS es un enlace normal (Art. VII).
$islabeya_simple_add = $islabeya_product->is_type( 'simple' ) && $islabeya_product->is_purchasable() && ! $islabeya_sold_out;
$islabeya_cta_class  = 'islabeya-btn islabeya-btn--secondary islabeya-pcard__cta';
if ( $islabeya_simple_add && $islabeya_product->supports( 'ajax_add_to_cart' ) ) {
	$islabeya_cta_class .= ' add_to_cart_button ajax_add_to_cart';
}
?>
<article class="<?php echo esc_attr( implode( ' ', $islabeya_classes ) ); ?>" data-product-id="<?php echo esc_attr( $islabeya_id ); ?>">
	<div class="islabeya-pcard__media">
		<?php
		// Sin imagen, la REF deja el fondo gris: sin el marcador de WooCommerce.
		if ( $islabeya_product->get_image_id() ) {
			// Las primeras tarjetas de un listado son candidatas a LCP: sin lazy y la primera fila con prioridad alta.
			$islabeya_card_n   = isset( $GLOBALS['islabeya_card_n'] ) ? (int) $GLOBALS['islabeya_card_n'] : 0; // Contador por petición (un static se pierde en cada include).
			$islabeya_img_attr = array(
				'class'             => 'islabeya-pcard__img',
				'decoding'          => 'async',
				'data-islabeya-alt' => $islabeya_name,
				// WordPress no difiere las de la portada ni da el ancho real de la tarjeta: se dicen aquí.
				'loading'           => 'lazy',
				'sizes'             => '(max-width: 699px) 45vw, 240px',
			);
			if ( ( islabeya_is_listing() || islabeya_is_wishlist_page() ) && $islabeya_card_n < 4 ) {
				$islabeya_img_attr['loading']       = 'eager';
				$islabeya_img_attr['fetchpriority'] = $islabeya_card_n < 2 ? 'high' : 'auto';
			}
			$GLOBALS['islabeya_card_n'] = $islabeya_card_n + 1;
			echo $islabeya_product->get_image( in_array( 'islabeya-pcard--combos', $islabeya_classes, true ) ? 'medium_large' : 'islabeya_card', $islabeya_img_attr ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce.
		}

		if ( $islabeya_off ) :
			?>
			<span class="islabeya-pcard__off">-<?php echo esc_html( $islabeya_off ); ?>%</span>
		<?php endif; ?>
		<?php if ( islabeya_is_day_deal( $islabeya_product ) ) : ?>
			<span class="islabeya-pcard__deal"><?php esc_html_e( 'Oferta del día', 'temaislabeya' ); ?></span>
		<?php endif; ?>
		<?php if ( $islabeya_consulta ) : ?>
			<span class="islabeya-pcard__consulta"><?php esc_html_e( 'Consulta', 'temaislabeya' ); ?></span>
		<?php endif; ?>
		<?php if ( $islabeya_sold_out && ! $islabeya_consulta ) : ?>
			<span class="islabeya-pcard__soldout"><?php esc_html_e( 'Agotado', 'temaislabeya' ); ?></span>
		<?php endif; ?>
		<?php
		if ( is_user_logged_in() && function_exists( 'YITH_WCWL' ) ) :
			$islabeya_fav = YITH_WCWL()->is_product_in_wishlist( $islabeya_id );
			// shortcut: sin JS el formulario GET pierde los parámetros de la URL actual (orden, filtros); con JS no se envía.
			?>
			<form class="islabeya-pcard__fav-form" method="get" action="<?php echo esc_url( strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- solo la ruta, escapada con esc_url. ?>">
				<input type="hidden" name="<?php echo $islabeya_fav ? 'remove_from_wishlist' : 'add_to_wishlist'; ?>" value="<?php echo esc_attr( $islabeya_id ); ?>">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $islabeya_fav ? 'remove_from_wishlist' : 'add_to_wishlist' ) ); ?>">
				<button type="submit" class="islabeya-pcard__fav islabeya-touch" aria-pressed="<?php echo $islabeya_fav ? 'true' : 'false'; ?>"
					aria-label="<?php echo $islabeya_fav ? esc_attr__( 'Quitar de favoritos', 'temaislabeya' ) : esc_attr__( 'Agregar a favoritos', 'temaislabeya' ); ?>"
					data-add-nonce="<?php echo esc_attr( wp_create_nonce( 'add_to_wishlist' ) ); ?>"
					data-remove-nonce="<?php echo esc_attr( wp_create_nonce( 'remove_from_wishlist' ) ); ?>">
					<?php islabeya_icon( 'heart', 'islabeya-pcard__fav-fill' ); ?>
					<?php islabeya_icon( 'heart-regular', 'islabeya-pcard__fav-line' ); ?>
				</button>
			</form>
		<?php endif; ?>
	</div>

	<div class="islabeya-pcard__body">
		<<?php echo esc_html( $islabeya_heading ); ?> class="islabeya-pcard__name">
			<a class="islabeya-pcard__link" href="<?php echo esc_url( $islabeya_url ); ?>"><?php echo esc_html( $islabeya_name ); ?></a>
		</<?php echo esc_html( $islabeya_heading ); ?>>

		<?php
		// Motos: el dato con el que se comparan, de atributos ya cargados con el producto.
		$islabeya_tipo = $islabeya_product->get_attribute( 'Tipo' );
		if ( false !== stripos( $islabeya_tipo, 'moto' ) ) :
			$islabeya_attr = false !== stripos( $islabeya_tipo, 'gasolina' ) ? 'Cilindrada' : 'Autonomía';
			$islabeya_dato = $islabeya_product->get_attribute( $islabeya_attr );
			if ( '' !== $islabeya_dato ) :
				?>
				<p class="islabeya-pcard__envio-aviso"><?php echo esc_html( $islabeya_attr ); ?>: <span style="display:inline-block"><?php echo esc_html( $islabeya_dato ); ?></span></p>
				<?php
			endif;
		endif;
		?>

		<?php if ( $islabeya_delivery['badge'] ) : ?>
			<span class="islabeya-pcard__free islabeya-pcard__free--pickup" title="<?php echo esc_attr( $islabeya_delivery['disponibilidad']['texto'] ? $islabeya_delivery['disponibilidad']['texto'] : $islabeya_delivery['card'] ); ?>"><?php islabeya_icon( 'box' ); ?><span><?php echo esc_html( $islabeya_delivery['card'] ); ?></span><?php echo $islabeya_delivery['disponibilidad']['texto'] ? '<span class="islabeya-sr-only">. ' . esc_html( $islabeya_delivery['disponibilidad']['texto'] ) . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?></span>
		<?php elseif ( $islabeya_delivery['free_pill'] ) : ?>
			<span class="islabeya-pcard__free"><?php islabeya_icon( 'truck-fast' ); ?><?php esc_html_e( 'Envío gratis', 'temaislabeya' ); ?></span>
		<?php endif; ?>
		<?php if ( $islabeya_delivery['cabecera'] ) : ?>
			<span class="islabeya-pcard__free islabeya-pcard__free--cabecera"><?php islabeya_icon( 'location-dot' ); ?><span><?php esc_html_e( 'Recoger en cabecera', 'temaislabeya' ); ?></span><span class="islabeya-sr-only">. <?php esc_html_e( 'Se entrega en la cabecera de tu provincia', 'temaislabeya' ); ?></span></span>
		<?php endif; ?>

		<?php if ( $islabeya_before ) : ?>
			<del class="islabeya-pcard__before"><span class="islabeya-sr-only"><?php esc_html_e( 'Precio anterior:', 'temaislabeya' ); ?></span><?php echo wp_kses_post( $islabeya_before ); ?></del>
		<?php endif; ?>
		<?php if ( $islabeya_price ) : ?>
			<?php if ( $islabeya_consulta ) : ?>
				<span class="islabeya-pcard__refl"><?php esc_html_e( 'Precio de referencia', 'temaislabeya' ); ?></span>
			<?php endif; ?>
			<span class="islabeya-pcard__prow">
				<span class="islabeya-pcard__price"><?php echo wp_kses_post( $islabeya_price ); ?></span>
				<?php if ( $islabeya_off ) : ?>
					<span class="islabeya-pcard__offtxt"><?php echo esc_html( $islabeya_off ); ?>% OFF</span>
				<?php endif; ?>
			</span>
		<?php endif; ?>

		<?php if ( $islabeya_consulta ) : ?>
			<?php if ( $islabeya_consulta['envio_usd'] > 0 ) : ?>
				<p class="islabeya-pcard__envio"><?php echo islabeya_consulta_envio_html( $islabeya_consulta ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?></p>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $islabeya_store ) : ?>
			<a class="islabeya-pcard__store" href="<?php echo esc_url( $islabeya_store['url'] ); ?>">
				<span class="islabeya-pcard__sav<?php echo $islabeya_store['logo'] ? ' islabeya-pcard__sav--logo' : ''; ?>" aria-hidden="true">
					<?php if ( $islabeya_store['logo'] ) : ?>
						<img src="<?php echo esc_url( $islabeya_store['logo'] ); ?>" alt="" width="20" height="20" loading="lazy" decoding="async">
						<?php
					else :
						echo esc_html( mb_strtoupper( mb_substr( $islabeya_store['name'], 0, 1 ) ) );
					endif;
					?>
				</span>
				<span class="islabeya-pcard__seller"><?php esc_html_e( 'Vendido por', 'temaislabeya' ); ?> <strong><?php echo esc_html( $islabeya_store['name'] ); ?></strong></span>
			</a>
		<?php endif; ?>

		<div class="islabeya-pcard__ctarow">
			<?php if ( $islabeya_consulta ) : ?>
				<?php if ( $islabeya_consulta['wa'] ) : ?>
					<a class="islabeya-btn islabeya-pcard__cta islabeya-pcard__wa" href="<?php echo esc_url( $islabeya_consulta['wa'] ); ?>" target="_blank" rel="noopener nofollow">
						<?php islabeya_icon( 'whatsapp' ); ?>
						<span class="islabeya-pcard__ctal"><?php esc_html_e( 'Consultar', 'temaislabeya' ); ?></span>
						<?php /* translators: %s: producto. */ ?>
						<span class="islabeya-sr-only"><?php echo esc_html( sprintf( __( 'por WhatsApp: disponibilidad de %s (se abre en una pestaña nueva)', 'temaislabeya' ), $islabeya_name ) ); ?></span>
					</a>
				<?php endif; ?>
			<?php elseif ( $islabeya_sold_out ) : ?>
				<span class="<?php echo esc_attr( $islabeya_cta_class ); ?> islabeya-pcard__cta--off" aria-disabled="true"><?php esc_html_e( 'Agotado', 'temaislabeya' ); ?></span>
			<?php else : ?>
				<a class="<?php echo esc_attr( $islabeya_cta_class ); ?>" href="<?php echo esc_url( $islabeya_product->add_to_cart_url() ); ?>" rel="nofollow"
					data-product_id="<?php echo esc_attr( $islabeya_id ); ?>" data-quantity="1">
					<?php islabeya_cart_icon( 'islabeya-pcard__ctai' ); ?>
					<?php if ( $islabeya_simple_add ) : ?>
						<span class="islabeya-pcard__ctal"><?php esc_html_e( 'Añadir', 'temaislabeya' ); ?></span> <span class="islabeya-pcard__ctax"><?php esc_html_e( 'al carrito', 'temaislabeya' ); ?></span>
					<?php else : ?>
						<span class="islabeya-pcard__ctal"><?php esc_html_e( 'Elegir', 'temaislabeya' ); ?></span> <span class="islabeya-pcard__ctax"><?php esc_html_e( 'opciones', 'temaislabeya' ); ?></span>
					<?php endif; ?>
					<span class="islabeya-sr-only">: <?php echo esc_html( $islabeya_name ); ?></span>
				</a>
				<a class="islabeya-btn islabeya-pcard__cta islabeya-pcard__incart" data-islabeya-cart-open href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Ir al carrito', 'temaislabeya' ); ?>" hidden>
					<?php islabeya_cart_icon( 'islabeya-pcard__ctai' ); ?>
					<span class="islabeya-pcard__ctal"><?php esc_html_e( 'Carrito', 'temaislabeya' ); ?></span>
				</a>
				<?php /* translators: %s: producto. */ ?>
				<button type="button" class="islabeya-btn islabeya-btn--secondary islabeya-pcard__del" data-islabeya-cart-remove="<?php echo esc_attr( $islabeya_id ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Quitar %s del carrito', 'temaislabeya' ), $islabeya_name ) ); ?>" hidden><?php islabeya_icon( 'trash-can-regular' ); ?></button>

			<?php endif; ?>
		</div>
	</div>
</article>
