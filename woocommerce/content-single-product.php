<?php
/**
 * Ficha de producto (REF: <!-- DETALLE DE PRODUCTO -->): migas, galería y compra; "Características",
 * "Descripción" y "Valoraciones" (DV-12); "Información del vendedor" solo en tiendas externas, sin teléfono
 * (CA7); y "También te puede interesar". Sin "Compra protegida" (DV-20). Sin SKU ni extracto (CA1).
 *
 * @see RF-214, DV-08, DV-09, DV-12 a DV-15, DV-20, DT-11, T039
 *
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

do_action( 'woocommerce_before_single_product' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce (avisos).

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress.
	return;
}

$islabeya_id       = $product->get_id();
$islabeya_cats     = wc_get_product_terms( $islabeya_id, 'product_cat' );
$islabeya_cat      = $islabeya_cats ? $islabeya_cats[0] : null;
$islabeya_store    = islabeya_product_store( $product );
$islabeya_off      = islabeya_product_discount_pct( $product );
$islabeya_delivery = islabeya_delivery_info( $product );
$islabeya_consulta = 'consulta' === $islabeya_delivery['mode'] ? islabeya_consulta_info( $product ) : null;
$islabeya_desc     = $product->get_description();

$islabeya_soldout = ! $islabeya_consulta && ! $product->is_in_stock();
$islabeya_wa_url  = $islabeya_consulta ? $islabeya_consulta['wa'] : '';
if ( $islabeya_soldout ) {
	/* translators: %s: producto. */
	$islabeya_wa_url = islabeya_kits_wa_url( sprintf( __( 'Hola, quiero consultar la disponibilidad de: %s.', 'temaislabeya' ), $product->get_name() ) );
}
$islabeya_buyable     = ! $islabeya_consulta && ! $islabeya_soldout && $product->is_purchasable();

// Precio: anterior tachado, actual y "X% OFF" (simples); "Desde" en variables hasta elegir (DV-13).
$islabeya_before = '';
if ( $product->is_type( 'variable' ) ) {
	$islabeya_min   = $product->get_variation_price( 'min', true );
	$islabeya_price = wc_price( $islabeya_min );
	if ( $islabeya_min !== $product->get_variation_price( 'max', true ) ) {
		/* translators: %s: precio mínimo. */
		$islabeya_price = sprintf( __( 'Desde %s', 'temaislabeya' ), $islabeya_price );
	}
} else {
	$islabeya_price = '' !== $product->get_price() ? wc_price( wc_get_price_to_display( $product ) ) : '';
	if ( $islabeya_off ) {
		$islabeya_before = wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) );
	}
}
?>
<main id="product-<?php the_ID(); ?>" <?php wc_product_class( 'islabeya-product', $product ); ?>>
	<div class="islabeya-listbar islabeya-pbar" data-islabeya-listbar>
		<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<?php if ( $islabeya_cat ) : ?>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( get_term_link( $islabeya_cat ) ); ?>"><?php echo esc_html( $islabeya_cat->name ); ?></a>
			<?php endif; ?>
			<span aria-hidden="true">›</span>
			<span class="islabeya-crumbs__current" aria-current="page"><?php the_title(); ?></span>
		</nav>
		<a class="islabeya-pbar__close" href="<?php echo esc_url( $islabeya_cat ? get_term_link( $islabeya_cat ) : wc_get_page_permalink( 'shop' ) ); ?>" aria-label="<?php esc_attr_e( 'Cerrar detalle del producto', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></a>
	</div>

	<section class="islabeya-pmain" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
		<?php woocommerce_show_product_images(); ?>

		<div class="islabeya-pbuy">
			<div class="islabeya-pbuy__top">
				<span class="islabeya-pbuy__cat"><?php echo $islabeya_cat ? esc_html( $islabeya_cat->name ) : ''; ?></span>
				<?php
				if ( is_user_logged_in() && function_exists( 'YITH_WCWL' ) ) :
					$islabeya_fav = YITH_WCWL()->is_product_in_wishlist( $islabeya_id );
					?>
					<form class="islabeya-pcard__fav-form islabeya-pbuy__fav-form" method="get" action="<?php echo esc_url( get_permalink() ); ?>">
						<input type="hidden" name="<?php echo $islabeya_fav ? 'remove_from_wishlist' : 'add_to_wishlist'; ?>" value="<?php echo esc_attr( $islabeya_id ); ?>">
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $islabeya_fav ? 'remove_from_wishlist' : 'add_to_wishlist' ) ); ?>">
						<button type="submit" class="islabeya-pcard__fav islabeya-pbuy__fav" aria-pressed="<?php echo $islabeya_fav ? 'true' : 'false'; ?>"
							aria-label="<?php echo $islabeya_fav ? esc_attr__( 'Quitar de favoritos', 'temaislabeya' ) : esc_attr__( 'Agregar a favoritos', 'temaislabeya' ); ?>"
							data-add-nonce="<?php echo esc_attr( wp_create_nonce( 'add_to_wishlist' ) ); ?>"
							data-remove-nonce="<?php echo esc_attr( wp_create_nonce( 'remove_from_wishlist' ) ); ?>">
							<?php islabeya_icon( 'heart', 'islabeya-pcard__fav-fill' ); ?>
							<?php islabeya_icon( 'heart-regular', 'islabeya-pcard__fav-line' ); ?>
						</button>
					</form>
				<?php endif; ?>
			</div>
			<h1 class="islabeya-pbuy__name"><?php the_title(); ?></h1>
			<?php if ( $islabeya_store ) : ?>
				<span class="islabeya-pbuy__store">
					<span class="islabeya-pcard__sav<?php echo $islabeya_store['logo'] ? ' islabeya-pcard__sav--logo' : ''; ?>" aria-hidden="true">
						<?php if ( $islabeya_store['logo'] ) : ?>
							<img src="<?php echo esc_url( $islabeya_store['logo'] ); ?>" alt="" width="20" height="20" decoding="async">
						<?php else : ?>
							<?php echo esc_html( mb_strtoupper( mb_substr( $islabeya_store['name'], 0, 1 ) ) ); ?>
						<?php endif; ?>
					</span>
					<span><?php esc_html_e( 'Vendido por', 'temaislabeya' ); ?> <a href="<?php echo esc_url( $islabeya_store['url'] ); ?>"><?php echo esc_html( $islabeya_store['name'] ); ?></a></span>
				</span>
			<?php endif; ?>

			<?php if ( $islabeya_consulta ) : ?>
				<span class="islabeya-pbuy__refl"><?php esc_html_e( 'Precio de referencia', 'temaislabeya' ); ?></span>
			<?php endif; ?>
			<div class="islabeya-pbuy__prices">
				<?php if ( $islabeya_before ) : ?>
					<del class="islabeya-pbuy__before"><?php echo wp_kses_post( $islabeya_before ); ?></del>
				<?php endif; ?>
				<span class="islabeya-pbuy__row">
					<span class="islabeya-pbuy__price" data-islabeya-price><?php echo wp_kses_post( $islabeya_price ); ?></span>
					<?php if ( $islabeya_off ) : ?>
						<span class="islabeya-pbuy__off"><?php echo esc_html( $islabeya_off ); ?>% OFF</span>
					<?php endif; ?>
				</span>
			</div>

			<?php if ( $islabeya_consulta ) : ?>
				<div class="islabeya-pbuy__ship">
					<?php if ( $islabeya_consulta['envio_usd'] > 0 ) : ?>
						<span class="islabeya-pbuy__ship-main"><?php islabeya_icon( 'truck-fast' ); ?><span><?php echo islabeya_consulta_envio_html( $islabeya_consulta ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?></span></span>
					<?php endif; ?>
					<span><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_consulta['aviso'] ); ?></span>
				</div>
				<?php if ( $islabeya_consulta['wa'] ) : ?>
					<a class="islabeya-btn islabeya-btn--block islabeya-pbuy__wa" href="<?php echo esc_url( $islabeya_consulta['wa'] ); ?>" target="_blank" rel="noopener nofollow" aria-label="<?php esc_attr_e( 'Consultar disponibilidad por WhatsApp (se abre en una pestaña nueva)', 'temaislabeya' ); ?>"><?php islabeya_icon( 'whatsapp' ); ?><span><?php esc_html_e( 'Consultar', 'temaislabeya' ); ?></span></a>
				<?php endif; ?>
			<?php elseif ( $islabeya_delivery['badge'] ) : ?>
				<?php
				get_template_part(
					'template-parts/product/pickup-box',
					null,
					array(
						'product'  => $product,
						'delivery' => $islabeya_delivery,
					)
				);
				?>
			<?php else : ?>
			<div class="islabeya-pbuy__ship">
				<span class="islabeya-pbuy__ship-main"><?php islabeya_icon( $islabeya_delivery['ship']['icon'] ); ?><?php echo esc_html( $islabeya_delivery['ship']['text'] ); ?></span>
				<?php if ( $islabeya_delivery['note'] ) : ?>
					<span><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_delivery['note'] ); ?></span>
				<?php endif; ?>
				<?php if ( $islabeya_delivery['store'] ) : ?>
					<span><?php islabeya_icon( 'store' ); ?><?php echo esc_html( $islabeya_delivery['store'] ); ?></span>
				<?php endif; ?>
				<?php echo islabeya_delivery_eta_html( $islabeya_delivery['days'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
				<?php if ( $islabeya_delivery['days']['min'] >= 60 ) : // Solo el plazo de importación (2-3 meses). ?>
					<span class="islabeya-pbuy__origen"><?php echo esc_html( has_term( 'motos', 'product_cat', $islabeya_id ) ? __( 'Lo traemos en avión desde Panamá cuando haces tu pedido. El plazo de entrega se debe solo a los atrasos para importar a Cuba.', 'temaislabeya' ) : __( 'Lo traemos desde Panamá cuando haces tu pedido. Viaja en avión o en barco, por la vía más rápida que haya para entrar a Cuba.', 'temaislabeya' ) ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( $islabeya_delivery['cabecera'] ) { get_template_part( 'template-parts/product/cabecera-box' ); } ?>
			<?php endif; ?>

			<?php
			if ( $islabeya_soldout ) :
				?>
				<p class="islabeya-buy__qty"><span class="islabeya-buy__stock islabeya-buy__stock--out"><?php esc_html_e( 'Agotado', 'temaislabeya' ); ?></span></p>
				<?php if ( $islabeya_wa_url ) : ?>
					<a class="islabeya-btn islabeya-btn--block islabeya-pbuy__wa islabeya-pbuy__wa--agotado" href="<?php echo esc_url( $islabeya_wa_url ); ?>" target="_blank" rel="noopener nofollow" aria-label="<?php esc_attr_e( 'Consultar disponibilidad por WhatsApp (se abre en una pestaña nueva)', 'temaislabeya' ); ?>"><?php islabeya_icon( 'whatsapp' ); ?><span><?php esc_html_e( 'Consultar', 'temaislabeya' ); ?></span></a>
				<?php endif; ?>
				<?php if ( $islabeya_cat ) : ?>
					<?php /* translators: %s: categoría. */ ?>
					<a class="islabeya-pbuy__catlink" href="<?php echo esc_url( get_term_link( $islabeya_cat ) ); ?>"><?php echo esc_html( sprintf( __( 'Ver más en %s', 'temaislabeya' ), $islabeya_cat->name ) ); ?></a>
				<?php endif; ?>
				<?php
			else :
				woocommerce_template_single_add_to_cart();
			endif;
			// Datos estructurados del producto (spec 002): WooCommerce los genera en un gancho que esta plantilla no usa.
			if ( isset( WC()->structured_data ) ) {
				WC()->structured_data->generate_product_data();
			}
			?>

			<?php if ( ! $islabeya_consulta ) : ?>
			<ul class="islabeya-pbuy__trust">
				<li><?php islabeya_icon( 'credit-card' ); ?><span><strong><?php esc_html_e( 'Pagos seguros', 'temaislabeya' ); ?></strong> <?php esc_html_e( 'con tarjeta de crédito o débito.', 'temaislabeya' ); ?></span></li>
				<li><?php islabeya_icon( 'truck-fast' ); ?><span><a href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>"><?php esc_html_e( 'Sigue tu pedido', 'temaislabeya' ); ?></a> <?php esc_html_e( 'en la página de rastreo.', 'temaislabeya' ); ?></span></li>
			</ul>
			<?php endif; ?>
		</div>
	</section>

	<div class="islabeya-pdetails">
		<div class="islabeya-pdetails__main">
			<section class="islabeya-pcard-box" aria-labelledby="islabeya-h-specs">
				<h2 id="islabeya-h-specs" class="islabeya-pcard-box__title"><?php esc_html_e( 'Características', 'temaislabeya' ); ?></h2>
				<dl class="islabeya-specs">
					<?php foreach ( islabeya_product_specs( $product ) as $islabeya_row ) : ?>
						<dt><?php echo esc_html( $islabeya_row[0] ); ?></dt>
						<dd><?php echo esc_html( $islabeya_row[1] ); ?></dd>
					<?php endforeach; ?>
				</dl>
			</section>
			<?php if ( $islabeya_desc ) : ?>
				<section class="islabeya-pcard-box islabeya-pcard-box--desc" aria-labelledby="islabeya-h-desc">
					<h2 id="islabeya-h-desc" class="islabeya-pcard-box__title"><?php esc_html_e( 'Descripción', 'temaislabeya' ); ?></h2>
					<div class="islabeya-pdesc"><?php echo wp_kses_post( wpautop( do_shortcode( $islabeya_desc ) ) ); ?></div>
				</section>
			<?php endif; ?>
			<?php do_action( 'islabeya_product_after_desc', $product ); // Enlace al armador en las piezas solares. ?>
			<?php
			if ( ! $islabeya_consulta && ( comments_open() || get_comments_number() ) ) { // Las piezas de solo consulta no llevan valoraciones.
				comments_template();
			}
			?>
		</div>

		<?php if ( $islabeya_store ) : ?>
			<?php get_template_part( 'template-parts/product/vendor-card', null, array( 'store' => $islabeya_store, 'delivery' => $islabeya_delivery, 'product' => $product ) ); ?>
		<?php endif; ?>
	</div>

	<?php
	$islabeya_related = array_filter( array_map( 'wc_get_product', wc_get_related_products( $islabeya_id, 10 ) ) );
	if ( $islabeya_related ) :
		?>
		<section class="islabeya-rail islabeya-prel" aria-labelledby="islabeya-h-rel">
			<h2 id="islabeya-h-rel" class="islabeya-prel__title"><?php esc_html_e( 'También te puede', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'interesar', 'temaislabeya' ); ?></strong></h2>
			<div class="islabeya-scroller" data-islabeya-scroller>
				<ul class="islabeya-rail__track" data-islabeya-scroller-track>
					<?php foreach ( $islabeya_related as $islabeya_rel ) : ?>
						<li class="islabeya-rail__item"><?php get_template_part( 'template-parts/components/product-card', null, array( 'product' => $islabeya_rel ) ); ?></li>
					<?php endforeach; ?>
				</ul>
				<button type="button" class="islabeya-float islabeya-float--prev" data-islabeya-scroll="-1" aria-label="<?php esc_attr_e( 'Ver productos anteriores', 'temaislabeya' ); ?>" hidden><?php islabeya_icon( 'chevron-left' ); ?></button>
				<button type="button" class="islabeya-float islabeya-float--next" data-islabeya-scroll="1" aria-label="<?php esc_attr_e( 'Ver más productos', 'temaislabeya' ); ?>" hidden><?php islabeya_icon( 'chevron-right' ); ?></button>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $islabeya_buyable || $islabeya_wa_url ) : // Barra de compra en móvil: la muestra product.js al pasar los botones. ?>
		<div class="islabeya-buybar" data-islabeya-buybar hidden>
			<?php echo $product->get_image( 'woocommerce_gallery_thumbnail', array( 'class' => 'islabeya-buybar__img', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?>
			<div class="islabeya-buybar__info">
				<span class="islabeya-buybar__name"><?php the_title(); ?></span>
				<?php if ( $islabeya_consulta ) : ?>
					<span class="islabeya-buybar__ref"><?php esc_html_e( 'Precio de referencia', 'temaislabeya' ); ?></span>
				<?php endif; ?>
				<span class="islabeya-buybar__price" data-islabeya-price><?php echo wp_kses_post( $islabeya_price ); ?></span>
			</div>
			<?php if ( $islabeya_buyable ) : ?>
				<?php $islabeya_key = $product->is_sold_individually() && $product->is_type( 'simple' ) ? islabeya_cart_line_key( $islabeya_id ) : ''; ?>
				<button type="button" class="islabeya-btn" data-islabeya-buybar-buy data-islabeya-incart="no"<?php echo $islabeya_key ? ' hidden' : ''; ?>><?php esc_html_e( 'Comprar', 'temaislabeya' ); ?></button>
				<?php
				if ( $product->is_sold_individually() ) {
					get_template_part( 'template-parts/product/incart', null, array( 'product' => $product, 'key' => $islabeya_key, 'compact' => true ) );
				}
				?>
			<?php else : ?>
				<a class="islabeya-btn" href="<?php echo esc_url( $islabeya_wa_url ); ?>" target="_blank" rel="noopener nofollow" aria-label="<?php esc_attr_e( 'Consultar disponibilidad por WhatsApp (se abre en una pestaña nueva)', 'temaislabeya' ); ?>"><?php islabeya_icon( 'whatsapp' ); ?><span><?php esc_html_e( 'Consultar', 'temaislabeya' ); ?></span></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</main>
<?php
do_action( 'woocommerce_after_single_product' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
