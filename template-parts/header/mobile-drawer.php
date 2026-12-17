<?php
/**
 * Menú móvil: cajón lateral derecho (REF: <!-- MENÚ MÓVIL -->).
 *
 * Sin JS se abre con :target (#islabeya-drawer) y se cierra con el enlace de la X (Art. VII).
 * Con JS lo abre header.js con islabeyaCore.openDialog(): foco atrapado, Escape, retorno del foco
 * y bloqueo del desplazamiento (RF-202.CA1 y CA2).
 *
 * @see RF-202, DV-17
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user       = $args['user'];
$islabeya_categories = islabeya_header_categories();
$islabeya_stores     = islabeya_header_stores();
?>
<div id="islabeya-drawer" class="islabeya-drawer" data-open="false" data-islabeya-keep>
	<a class="islabeya-drawer__backdrop" href="#" data-islabeya-dialog-close="" tabindex="-1" aria-hidden="true"></a>
	<nav class="islabeya-drawer__panel" aria-label="<?php esc_attr_e( 'Menú', 'temaislabeya' ); ?>" data-islabeya-dialog-box>
		<div class="islabeya-drawer__head">
			<a class="islabeya-drawer__close" href="#" role="button" data-islabeya-dialog-close="" aria-label="<?php esc_attr_e( 'Cerrar menú', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></a>
			<?php if ( $islabeya_user ) : ?>
				<div class="islabeya-drawer__user">
					<span class="islabeya-avatar islabeya-avatar--lg"><?php islabeya_user_avatar( $islabeya_user ); ?></span>
					<span class="islabeya-drawer__user-text">
						<?php /* translators: %s: nombre del usuario. */ ?>
						<span class="islabeya-drawer__hello"><?php echo esc_html( sprintf( __( 'Hola, %s', 'temaislabeya' ), islabeya_user_first_name( $islabeya_user ) ) ); ?></span>
						<span class="islabeya-drawer__email" title="<?php echo esc_attr( $islabeya_user->user_email ); ?>"><?php echo esc_html( $islabeya_user->user_email ); ?></span>
					</span>
				</div>
			<?php else : ?>
				<span class="islabeya-drawer__invite"><?php esc_html_e( 'Inicia sesión para comprar, guardar favoritos y seguir tus pedidos.', 'temaislabeya' ); ?></span>
				<a class="islabeya-btn islabeya-btn--block" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><?php esc_html_e( 'Iniciar sesión', 'temaislabeya' ); ?></a>
			<?php endif; ?>
		</div>

		<div class="islabeya-drawer__body">
			<a class="islabeya-drawer__row" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'house' ); ?><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></span></a>

			<?php
			if ( $islabeya_user ) :
				$islabeya_favs = islabeya_wishlist_count();
				?>
				<div class="islabeya-drawer__sep" role="presentation"></div>
				<a class="islabeya-drawer__row" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'user' ); ?><?php esc_html_e( 'Mi cuenta', 'temaislabeya' ); ?></span></a>
				<a class="islabeya-drawer__row" data-islabeya-cart-open href="<?php echo esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) ); ?>">
					<span class="islabeya-drawer__label"><?php islabeya_icon( 'cart-shopping' ); ?><?php esc_html_e( 'Carrito', 'temaislabeya' ); ?></span>
					<?php echo islabeya_drawer_cart_count_html( islabeya_printable_cart_count() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en la función. ?>
				</a>
				<a class="islabeya-drawer__row" href="<?php echo esc_url( islabeya_wishlist_url() ); ?>">
					<span class="islabeya-drawer__label"><?php islabeya_icon( 'heart' ); ?><?php esc_html_e( 'Favoritos', 'temaislabeya' ); ?></span>
					<span class="islabeya-drawer__count islabeya-drawer__count--soft islabeya-drawer__count--fav"<?php echo $islabeya_favs ? '' : ' hidden'; ?>><?php echo esc_html( $islabeya_favs ); ?></span>
				</a>
				<div class="islabeya-drawer__sep" role="presentation"></div>
				<a class="islabeya-drawer__row" href="<?php echo esc_url( islabeya_url( 'orders' ) ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'bag-shopping' ); ?><?php esc_html_e( 'Mis compras', 'temaislabeya' ); ?></span></a>
				<?php $islabeya_panel = islabeya_seller_link(); ?>
				<?php if ( $islabeya_panel ) : ?>
					<a class="islabeya-drawer__row" href="<?php echo esc_url( $islabeya_panel['url'] ); ?>" aria-label="<?php echo esc_attr( $islabeya_panel['aria'] ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'store' ); ?><?php echo esc_html( $islabeya_panel['label'] ); ?></span></a>
				<?php endif; ?>
			<?php else : ?>
				<?php // DV-03: sin sesión también se compra, así que el carrito está en el menú. ?>
				<div class="islabeya-drawer__sep" role="presentation"></div>
				<a class="islabeya-drawer__row" data-islabeya-cart-open href="<?php echo esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) ); ?>">
					<span class="islabeya-drawer__label"><?php islabeya_icon( 'cart-shopping' ); ?><?php esc_html_e( 'Carrito', 'temaislabeya' ); ?></span>
					<?php echo islabeya_drawer_cart_count_html( islabeya_printable_cart_count() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en la función. ?>
				</a>
			<?php endif; ?>

			<a class="islabeya-drawer__row" href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'location-dot' ); ?><?php esc_html_e( 'Rastrea tu envío', 'temaislabeya' ); ?></span></a>
			<div class="islabeya-drawer__sep" role="presentation"></div>

			<button type="button" class="islabeya-drawer__row islabeya-drawer__toggle" aria-expanded="false" aria-controls="islabeya-drawer-cats">
				<span class="islabeya-drawer__label"><?php islabeya_icon( 'table-cells-large' ); ?><?php esc_html_e( 'Categorías', 'temaislabeya' ); ?></span>
				<?php islabeya_icon( 'chevron-down', 'islabeya-drawer__chevron' ); ?>
			</button>
			<div id="islabeya-drawer-cats" class="islabeya-drawer__sub" data-open="false">
				<div>
					<?php foreach ( $islabeya_categories as $islabeya_cat ) : ?>
						<a class="islabeya-drawer__subrow" href="<?php echo esc_url( $islabeya_cat['url'] ); ?>"><?php islabeya_icon( $islabeya_cat['icon'] ); ?><?php echo esc_html( $islabeya_cat['name'] ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>

			<a class="islabeya-drawer__row" href="<?php echo esc_url( islabeya_url( 'offers' ) ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'tags' ); ?><?php esc_html_e( 'Ofertas', 'temaislabeya' ); ?></span></a>

			<button type="button" class="islabeya-drawer__row islabeya-drawer__toggle" aria-expanded="false" aria-controls="islabeya-drawer-stores">
				<span class="islabeya-drawer__label"><?php islabeya_icon( 'store' ); ?><?php esc_html_e( 'Tiendas', 'temaislabeya' ); ?></span>
				<?php islabeya_icon( 'chevron-down', 'islabeya-drawer__chevron' ); ?>
			</button>
			<div id="islabeya-drawer-stores" class="islabeya-drawer__sub" data-open="false">
				<div>
					<?php foreach ( $islabeya_stores as $islabeya_store ) : ?>
						<a class="islabeya-drawer__subrow" href="<?php echo esc_url( $islabeya_store['url'] ); ?>"><span class="islabeya-drawer__storelogo" aria-hidden="true"><?php echo $islabeya_store['logo'] ? '<img src="' . esc_url( $islabeya_store['logo'] ) . '" alt="" width="24" height="24" loading="lazy" decoding="async">' : esc_html( $islabeya_store['initial'] ); ?></span><?php echo esc_html( $islabeya_store['name'] ); ?><span class="islabeya-drawer__subcount"><?php echo esc_html( islabeya_store_count_text( $islabeya_store['count'] ) ); ?></span></a>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( $islabeya_user ) : ?>
				<div class="islabeya-drawer__sep" role="presentation"></div>
				<a class="islabeya-drawer__row islabeya-drawer__row--logout islabeya-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="islabeya-drawer__label"><?php islabeya_icon( 'right-from-bracket' ); ?><?php esc_html_e( 'Cerrar sesión', 'temaislabeya' ); ?></span></a>
			<?php endif; ?>
		</div>
	</nav>
</div>
