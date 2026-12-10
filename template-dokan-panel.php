<?php
/**
 * Panel del vendedor de Dokan (WP-H1): documento propio, sin la cabecera ni el pie del sitio.
 *
 * Barra superior, menú lateral (cajón en móvil), migas, título único y el contenido de Dokan, que se pinta en un
 * búfer para quedarse con su <h1> (si lo trae) como título de la página. La plantilla la elige
 * islabeya_dokan_panel_template() (inc/dokan-panel.php) y no se usa si el administrador activa el diseño «latest»
 * de Dokan. Las acciones de Dokan (dokan_dashboard_wrap_start, dokan_dashboard_content_before…) siguen en las
 * plantillas de contenido.
 *
 * @see docs/pasos-wph1-panel.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user    = is_user_logged_in() ? wp_get_current_user() : null;
$islabeya_nav     = islabeya_dsh_nav();
$islabeya_store   = islabeya_dsh_store();
$islabeya_here    = '';
$islabeya_is_home = false;
foreach ( $islabeya_nav as $islabeya_item ) {
	if ( $islabeya_item['current'] ) {
		$islabeya_here    = $islabeya_item['title'];
		$islabeya_is_home = 'dashboard' === $islabeya_item['key'];
	}
}
$islabeya_panel_url = function_exists( 'dokan_get_navigation_url' ) ? dokan_get_navigation_url( '' ) : home_url( '/' );

// El contenido de Dokan, en un búfer. La edición de producto es una plantilla completa de Dokan (llama a
// get_header() y get_footer(), que en el panel no pintan nada).
ob_start();
if ( get_query_var( 'edit' ) && is_singular( 'product' ) ) {
	if ( current_user_can( 'dokan_edit_product' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
		include apply_filters( 'dokan_get_product_edit_template', dokan_locate_template( 'products/edit-product-single.php' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
	} else {
		dokan_get_template_part( 'global/no-permission' );
	}
} else {
	while ( have_posts() ) {
		the_post();
		the_content();
	}
}
list( $islabeya_title, $islabeya_content ) = islabeya_dsh_split_title( ob_get_clean(), $islabeya_here ? $islabeya_here : get_the_title() );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'islabeya-dsh-body' ); ?>>
<?php wp_body_open(); ?>
<a class="islabeya-dsh-skip" href="#islabeya-dsh-main"><?php esc_html_e( 'Saltar al contenido', 'temaislabeya' ); ?></a>

<header class="islabeya-dsh-top">
	<div class="islabeya-dsh-top__row">
		<?php if ( $islabeya_nav ) : ?>
			<a class="islabeya-dsh-iconbtn islabeya-dsh-top__menu" href="#islabeya-dsh-drawer" role="button" aria-label="<?php esc_attr_e( 'Abrir menú del panel', 'temaislabeya' ); ?>" aria-expanded="false" aria-controls="islabeya-dsh-drawer"><?php islabeya_icon( 'bars' ); ?></a>
		<?php endif; ?>
		<a class="islabeya-dsh-top__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'IslaBeya, volver al sitio', 'temaislabeya' ); ?>"><?php islabeya_logo(); ?></a>
		<?php if ( $islabeya_store['name'] ) : ?>
			<p class="islabeya-dsh-top__store">
				<span class="islabeya-dsh-top__eyebrow"><?php esc_html_e( 'Panel del vendedor', 'temaislabeya' ); ?></span>
				<span class="islabeya-dsh-top__name"><?php echo esc_html( $islabeya_store['name'] ); ?></span>
			</p>
		<?php endif; ?>

		<div class="islabeya-dsh-top__actions">
			<?php if ( $islabeya_store['url'] ) : ?>
				<a class="islabeya-btn islabeya-btn--secondary islabeya-dsh-top__view" href="<?php echo esc_url( $islabeya_store['url'] ); ?>" target="_blank" rel="noopener"><?php islabeya_icon( 'store' ); ?><?php esc_html_e( 'Ver mi tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
			<?php endif; ?>
			<a class="islabeya-dsh-top__back" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver al sitio', 'temaislabeya' ); ?></a>
			<?php if ( $islabeya_user ) : ?>
				<div class="islabeya-dsh-user">
					<button type="button" class="islabeya-dsh-user__toggle" aria-expanded="false" aria-controls="islabeya-dsh-usermenu">
						<span class="islabeya-dsh-avatar"><?php islabeya_user_avatar( $islabeya_user ); ?></span>
						<span class="islabeya-dsh-user__name"><?php echo esc_html( islabeya_user_first_name( $islabeya_user ) ); ?></span>
						<?php islabeya_icon( 'chevron-down', 'islabeya-dsh-user__chev' ); ?>
						<span class="islabeya-sr-only"><?php esc_html_e( 'Menú de usuario', 'temaislabeya' ); ?></span>
					</button>
					<div id="islabeya-dsh-usermenu" class="islabeya-dsh-user__menu" hidden>
						<a href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><?php islabeya_icon( 'user' ); ?><?php esc_html_e( 'Mi cuenta', 'temaislabeya' ); ?></a>
						<a class="islabeya-logout is-danger" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php islabeya_icon( 'right-from-bracket' ); ?><?php esc_html_e( 'Cerrar sesión', 'temaislabeya' ); ?></a>
					</div>
				</div>
			<?php else : ?>
				<a class="islabeya-btn islabeya-dsh-top__login" href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><?php esc_html_e( 'Iniciar sesión', 'temaislabeya' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</header>

<div class="islabeya-dsh-layout<?php echo $islabeya_nav ? '' : ' islabeya-dsh-layout--solo'; ?>">
	<?php if ( $islabeya_nav ) : ?>
		<div class="islabeya-dsh-side">
			<?php get_template_part( 'template-parts/dashboard/nav', null, array( 'items' => $islabeya_nav ) ); ?>
		</div>
	<?php endif; ?>

	<main id="islabeya-dsh-main" class="islabeya-dsh-main" tabindex="-1">
		<div class="islabeya-dsh-main__inner">
			<nav class="islabeya-dsh-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'IslaBeya', 'temaislabeya' ); ?></a>
				<span aria-hidden="true">›</span>
				<?php if ( $islabeya_is_home ) : ?>
					<span aria-current="page"><?php esc_html_e( 'Mi tienda', 'temaislabeya' ); ?></span>
				<?php else : ?>
					<a href="<?php echo esc_url( $islabeya_panel_url ); ?>"><?php esc_html_e( 'Mi tienda', 'temaislabeya' ); ?></a>
					<span aria-hidden="true">›</span>
					<span aria-current="page"><?php echo esc_html( $islabeya_title ); ?></span>
				<?php endif; ?>
			</nav>
			<h1 class="islabeya-dsh-h1"><?php echo esc_html( $islabeya_title ); ?></h1>
			<?php echo $islabeya_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por Dokan y WordPress. ?>
		</div>
	</main>
</div>

<?php if ( $islabeya_nav ) : ?>
	<div id="islabeya-dsh-drawer" class="islabeya-dsh-drawer" data-open="false" data-islabeya-keep>
		<a class="islabeya-dsh-drawer__backdrop" href="#" data-islabeya-dialog-close="" tabindex="-1" aria-hidden="true"></a>
		<div class="islabeya-dsh-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menú del panel', 'temaislabeya' ); ?>" data-islabeya-dialog-box>
			<div class="islabeya-dsh-drawer__head">
				<p class="islabeya-dsh-drawer__store">
					<span class="islabeya-dsh-top__eyebrow"><?php esc_html_e( 'Panel del vendedor', 'temaislabeya' ); ?></span>
					<span class="islabeya-dsh-drawer__name"><?php echo esc_html( $islabeya_store['name'] ); ?></span>
				</p>
				<a class="islabeya-dsh-iconbtn islabeya-dsh-drawer__close" href="#" role="button" data-islabeya-dialog-close="" aria-label="<?php esc_attr_e( 'Cerrar menú del panel', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></a>
			</div>
			<div class="islabeya-dsh-drawer__body">
				<?php get_template_part( 'template-parts/dashboard/nav', null, array( 'items' => $islabeya_nav ) ); ?>
				<div class="islabeya-dsh-drawer__links">
					<?php if ( $islabeya_store['url'] ) : ?>
						<a href="<?php echo esc_url( $islabeya_store['url'] ); ?>" target="_blank" rel="noopener"><?php islabeya_icon( 'store' ); ?><?php esc_html_e( 'Ver mi tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
					<?php endif; ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver al sitio', 'temaislabeya' ); ?></a>
					<?php if ( $islabeya_user ) : ?>
						<a href="<?php echo esc_url( islabeya_url( 'account' ) ); ?>"><?php islabeya_icon( 'user' ); ?><?php esc_html_e( 'Mi cuenta', 'temaislabeya' ); ?></a>
						<a class="islabeya-logout is-danger" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php islabeya_icon( 'right-from-bracket' ); ?><?php esc_html_e( 'Cerrar sesión', 'temaislabeya' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
