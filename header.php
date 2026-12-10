<?php
/**
 * Cabecera del sitio (REF: <!-- HEADER -->).
 *
 * Solo llama a wp_head(): título, descripción, Open Graph, canónica y datos estructurados son de Yoast (DT-06, RNF-205).
 *
 * @see RF-201, RF-202, RF-203, DT-06
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// Panel del vendedor (WP-H1): lleva su propia estructura (template-dokan-panel.php), sin la cabecera del sitio.
if ( islabeya_dokan_shell_enabled() ) {
	return;
}

$islabeya_user = is_user_logged_in() ? wp_get_current_user() : null;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="islabeya-skip" href="#islabeya-contenido"><?php esc_html_e( 'Saltar al contenido', 'temaislabeya' ); ?></a>
<?php
if ( ! $islabeya_user ) {
	get_template_part( 'template-parts/header/guest-tip' );
}
?>
<header id="islabeya-header" class="islabeya-header">
	<div class="islabeya-header__row">
		<a class="islabeya-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'IslaBeya, ir al inicio', 'temaislabeya' ); ?>">
			<?php islabeya_logo(); ?>
		</a>
		<?php get_template_part( 'template-parts/header/search' ); ?>
		<div class="islabeya-header__icons">
			<button type="button" class="islabeya-hicon islabeya-header__search-toggle islabeya-mob-only" aria-label="<?php esc_attr_e( 'Buscar', 'temaislabeya' ); ?>" data-label-close="<?php esc_attr_e( 'Cerrar búsqueda', 'temaislabeya' ); ?>" aria-expanded="false" aria-controls="islabeya-search">
				<span class="islabeya-header__search-icons" aria-hidden="true">
					<?php islabeya_icon( 'magnifying-glass', 'islabeya-header__search-icon-open' ); ?>
					<?php islabeya_icon( 'xmark', 'islabeya-header__search-icon-close' ); ?>
				</span>
			</button>
			<?php
			echo islabeya_header_cart_html( islabeya_printable_cart_count() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en la función.

			if ( $islabeya_user ) :
				$islabeya_favs        = islabeya_wishlist_count();
				$islabeya_on_wishlist = function_exists( 'yith_wcwl_is_wishlist_page' ) && yith_wcwl_is_wishlist_page();
				/* translators: %d: número de favoritos. */
				$islabeya_fav_label = sprintf( _n( 'Favoritos, %d guardado', 'Favoritos, %d guardados', $islabeya_favs, 'temaislabeya' ), $islabeya_favs );
				?>
				<a class="islabeya-hicon islabeya-hfav islabeya-desk-flex" href="<?php echo esc_url( islabeya_wishlist_url() ); ?>" data-count="<?php echo esc_attr( $islabeya_favs ); ?>" aria-label="<?php echo esc_attr( $islabeya_fav_label ); ?>"<?php echo $islabeya_on_wishlist ? ' aria-current="page"' : ''; ?>>
					<?php islabeya_icon( $islabeya_on_wishlist ? 'heart' : 'heart-regular', 'islabeya-hicon__heart' ); ?>
					<?php if ( $islabeya_favs ) : ?>
						<span class="islabeya-hbadge"><?php echo esc_html( $islabeya_favs ); ?></span>
					<?php endif; ?>
				</a>
				<?php
				get_template_part( 'template-parts/header/account-menu', null, array( 'user' => $islabeya_user ) );
			else :
				?>
				<a class="islabeya-btn islabeya-header__login islabeya-desk-only" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>">
					<?php islabeya_icon( 'user' ); ?>
					<?php esc_html_e( 'Iniciar sesión', 'temaislabeya' ); ?>
				</a>
			<?php endif; ?>
			<a class="islabeya-hicon islabeya-mob-only" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>" aria-label="<?php echo $islabeya_user ? esc_attr__( 'Mi cuenta', 'temaislabeya' ) : esc_attr__( 'Iniciar sesión', 'temaislabeya' ); ?>">
				<span class="islabeya-avatar islabeya-avatar--sm<?php echo $islabeya_user ? '' : ' islabeya-avatar--guest'; ?>">
					<?php
					if ( $islabeya_user ) {
						islabeya_user_avatar( $islabeya_user );
					} else {
						islabeya_icon( 'user' );
					}
					?>
				</span>
			</a>
			<a class="islabeya-hicon islabeya-header__menu-toggle islabeya-mob-only" href="#islabeya-drawer" role="button" aria-label="<?php esc_attr_e( 'Abrir menú', 'temaislabeya' ); ?>" aria-expanded="false" aria-controls="islabeya-drawer">
				<?php islabeya_icon( 'bars' ); ?>
			</a>
		</div>
	</div>

	<nav class="islabeya-header__nav" aria-label="<?php esc_attr_e( 'Principal', 'temaislabeya' ); ?>">
		<span class="islabeya-header__navspace" aria-hidden="true"></span>
		<div class="islabeya-header__links">
			<a class="islabeya-header__link" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<a class="islabeya-header__link" href="<?php echo esc_url( islabeya_url( 'shop' ) ); ?>" data-islabeya-menu="islabeya-mega-menu" aria-expanded="false" aria-controls="islabeya-mega-menu">
				<?php esc_html_e( 'Categorías', 'temaislabeya' ); ?><?php islabeya_icon( 'chevron-down', 'islabeya-header__chevron' ); ?>
			</a>
			<a class="islabeya-header__link" href="<?php echo esc_url( islabeya_url( 'stores' ) ); ?>" data-islabeya-menu="islabeya-stores-menu" aria-expanded="false" aria-controls="islabeya-stores-menu">
				<?php esc_html_e( 'Tiendas', 'temaislabeya' ); ?><?php islabeya_icon( 'chevron-down', 'islabeya-header__chevron' ); ?>
			</a>
			<a class="islabeya-header__link" href="<?php echo esc_url( islabeya_url( 'offers' ) ); ?>"><?php esc_html_e( 'Ofertas', 'temaislabeya' ); ?></a>
		</div>
		<a class="islabeya-header__link islabeya-header__track" href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>">
			<?php islabeya_icon( 'location-dot' ); ?><span><?php esc_html_e( 'Rastrea tu envío', 'temaislabeya' ); ?></span>
		</a>
	</nav>

	<?php get_template_part( 'template-parts/header/mega-menu' ); ?>
	<?php get_template_part( 'template-parts/header/stores-menu' ); ?>
</header>
<?php get_template_part( 'template-parts/header/mobile-drawer', null, array( 'user' => $islabeya_user ) ); ?>
<div id="islabeya-contenido" class="islabeya-skip-target" tabindex="-1"></div>
