<?php
/**
 * Panel del vendedor de Dokan (WP-B): enlace de entrada desde el sitio y aislamiento de las hojas globales.
 *
 * - «Mi tienda» (cabecera, cajón, Mi cuenta y pie) solo con sesión de vendedor; «Vender en IslaBeya» (pie) para
 *   visitantes y compradores. Nada de esto se imprime sin sesión salvo el enlace de venta, igual para todos (DT-16).
 * - El panel sigue siendo el original de Dokan hasta su rediseño (WP-H): aquí solo se evita que las reglas globales
 *   del tema antiguo (styles.css: `* {margin:0;padding:0}`, `ul {list-style:none!important}`, h2/h3/p,
 *   `.woocommerce-*{width:90%!important}`) lo deformen. Ganchos para el rediseño: docs/pasos-wpb-panel-enlace.md.
 *
 * @see docs/inventario-pantallas.md (hallazgo 1, WP-B)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿La página es el panel del vendedor de Dokan? Misma condición con la que Dokan pone `dokan-dashboard` en <body>
 * (el panel y la edición de producto de la tienda).
 *
 * @return bool
 */
function islabeya_is_dokan_panel() {
	if ( ! function_exists( 'dokan_get_option' ) ) {
		return false;
	}
	$page_id = (int) dokan_get_option( 'dashboard', 'dokan_pages' );
	return $page_id && ( is_page( $page_id ) || ( get_query_var( 'edit' ) && is_singular( 'product' ) ) );
}

/**
 * Dirección del panel del vendedor para quien lo es (rol `seller` de Dokan con su capacidad); '' para el resto.
 * El personal de tienda (vendor_staff) y los administradores sin rol de vendedor no la reciben.
 *
 * @return string
 */
function islabeya_seller_panel_url() {
	$user = is_user_logged_in() ? wp_get_current_user() : null;
	if ( ! $user || ! function_exists( 'dokan_is_user_seller' ) || ! function_exists( 'dokan_get_navigation_url' ) ) {
		return '';
	}
	$can_sell = current_user_can( 'dokandar' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
	if ( ! $can_sell || ! in_array( 'seller', (array) $user->roles, true ) || ! dokan_is_user_seller( $user->ID, true ) ) {
		return '';
	}
	return (string) dokan_get_navigation_url( '' );
}

/**
 * Dirección del registro de vendedor (pantalla `?tipo=vendedor` de inc/auth.php).
 *
 * @return string
 */
function islabeya_sell_url() {
	return add_query_arg( 'tipo', 'vendedor', islabeya_url( 'register' ) );
}

/**
 * En el panel, fuera las hojas del tema antiguo: styles.css (reglas globales), tienda-dokan.css y card-productos.css
 * (de la tienda pública y las tarjetas de antes). Se quitan tras encolarlas (functions.php, add_assets()).
 */
function islabeya_dokan_panel_isolate() {
	if ( ! islabeya_is_dokan_panel() ) {
		return;
	}
	foreach ( array( 'temaislabeya_style_main', 'temaislabeya_tienda-dokan', 'temaislabeya_card-productos' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_dokan_panel_isolate', 100 );

// WP-H1: el panel con su propia estructura (barra superior, menú lateral, contenido), sin cabecera ni pie del sitio.
// Mapa de plantillas y huecos: docs/pasos-wph1-panel.md.

/**
 * ¿El panel usa la estructura del tema? Siempre: en el panel se fuerza el diseño «legacy» de Dokan (ver
 * islabeya_dokan_force_legacy()), sea cual sea lo guardado en Dokan > Apariencia (en producción vale «latest»).
 *
 * @return bool
 */
function islabeya_dokan_shell_enabled() {
	return islabeya_is_dokan_panel();
}

/**
 * Solo en el panel y sin tocar la BD: diseño y editor de producto «legacy» (pantallas PHP que rediseña el tema).
 * Actúa tras `wp` (is_page necesita la consulta); fuera del panel la opción queda como está.
 *
 * @param mixed $value Opción dokan_appearance.
 * @return mixed
 */
function islabeya_dokan_force_legacy( $value ) {
	if ( did_action( 'wp' ) && islabeya_is_dokan_panel() ) {
		$value                          = is_array( $value ) ? $value : array();
		$value['vendor_layout_style']   = 'legacy';
		$value['vendor_product_editor'] = 'legacy';
	}
	return $value;
}
add_filter( 'option_dokan_appearance', 'islabeya_dokan_force_legacy' );

/**
 * Con «latest» Dokan engancha (en init, antes de saber la página) su plantilla React y sus scripts: se quitan en el
 * panel, donde manda el diseño del tema.
 */
function islabeya_dokan_drop_react_layout() {
	if ( ! islabeya_is_dokan_panel() || ! function_exists( 'dokan_get_container' ) ) {
		return;
	}
	$layout = dokan_get_container()->get( \WeDevs\Dokan\Shortcodes\FullWidthVendorLayout::class );
	remove_action( 'wp_enqueue_scripts', array( $layout, 'enqueue_vendor_dashboard_assets' ) );
	remove_filter( 'template_include', array( $layout, 'rewrite_vendor_dashboard_template' ) );
}
add_action( 'wp', 'islabeya_dokan_drop_react_layout' );

/**
 * Dokan 5 manda los ítems del menú (productos, pedidos, retiros) a su panel React (/dashboard/new/#products). El
 * rediseño del tema es sobre las pantallas clásicas de PHP (plantillas dokan/*), así que en el panel el menú y las
 * direcciones de Dokan se quedan con las URL clásicas (/dashboard/products/). Solo en el panel: en wp-admin Dokan no
 * muestra su aviso de «plantillas modificadas».
 *
 * @param bool $clear Si el ítem puede pasar a la ruta React.
 * @return bool
 */
function islabeya_dokan_panel_classic_routes( $clear ) {
	return islabeya_dokan_shell_enabled() ? false : $clear;
}
add_filter( 'dokan_is_dashboard_nav_dependency_resolved', 'islabeya_dokan_panel_classic_routes' );

/**
 * Plantilla propia del panel (prioridad 100: Dokan cambia la suya a 99 en la edición de producto).
 *
 * @param string $template Plantilla elegida.
 * @return string
 */
function islabeya_dokan_panel_template( $template ) {
	return islabeya_dokan_shell_enabled() ? get_theme_file_path( 'template-dokan-panel.php' ) : $template;
}
add_filter( 'template_include', 'islabeya_dokan_panel_template', 100 );

/**
 * Hojas y script del panel: solo aquí, después de las de Dokan (así las reglas del tema ganan sin parches).
 */
function islabeya_dokan_panel_assets() {
	if ( ! islabeya_dokan_shell_enabled() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-dokan-dashboard', $uri . '/assets/css/dokan-dashboard.css', array( 'islabeya-base', 'islabeya-dialogs', 'dokan-style' ), islabeya_asset_version( 'assets/css/dokan-dashboard.css' ) );
	wp_enqueue_script(
		'islabeya-dokan-dashboard',
		$uri . '/assets/js/dokan-dashboard.js',
		array( 'islabeya-core' ),
		islabeya_asset_version( 'assets/js/dokan-dashboard.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_dokan_panel_assets', 101 );

/**
 * El panel es privado: fuera de los buscadores.
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_dokan_panel_robots( $robots ) {
	return islabeya_dokan_shell_enabled() ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'islabeya_dokan_panel_robots' );

/**
 * Iconos del menú lateral (glifos de la REF, DT-05) por clave de Dokan; el resto usa un punto.
 *
 * @return array<string,string>
 */
function islabeya_dsh_icons() {
	return apply_filters(
		'islabeya_dokan_panel_icons',
		array(
			'dashboard' => 'house',
			'products'  => 'box',
			'orders'    => 'bag-shopping',
			'withdraw'  => 'wallet',
			'settings'  => 'settings',
		)
	);
}

/**
 * Menú lateral del panel con los ítems reales de Dokan (dokan_get_dashboard_nav(), con sus filtros y permisos).
 * Misma lógica de «activo» que Dokan (WeDevs\Dokan\Dashboard\Templates\Main::dashboard_side_navigation()).
 *
 * @return array<int,array{key:string,title:string,url:string,icon:string,current:string,count:int,target:string,sub:array}>
 */
function islabeya_dsh_nav() {
	global $wp;
	if ( ! function_exists( 'dokan_get_dashboard_nav' ) ) {
		return array();
	}

	$parts = explode( '/', (string) $wp->request );
	unset( $parts[0] );
	$active = $parts ? implode( '/', $parts ) : 'dashboard';
	if ( 'new-product' === $active || ( get_query_var( 'edit' ) && is_singular( 'product' ) ) ) {
		$active = 'products';
	}
	$active = apply_filters( 'dokan_dashboard_nav_active', $active, (string) $wp->request, $parts ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
	$bits   = explode( '/', (string) $active );
	$main   = $bits[0];
	$subkey = isset( $bits[1] ) ? $bits[1] : '';
	$icons  = islabeya_dsh_icons();
	$names  = array(
		'dashboard' => __( 'Inicio', 'temaislabeya' ),
		'products'  => __( 'Productos', 'temaislabeya' ),
		'orders'    => __( 'Pedidos', 'temaislabeya' ),
		'withdraw'  => __( 'Retiros', 'temaislabeya' ),
		'settings'  => __( 'Ajustes', 'temaislabeya' ),
	);
	$items  = array();

	foreach ( dokan_get_dashboard_nav() as $key => $item ) {
		if ( isset( $item['is_switched_on'] ) && ! $item['is_switched_on'] ) {
			continue;
		}
		$slug  = rawurlencode_deep( apply_filters( 'dokan_dashboard_nav_menu_key', $key ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
		$title = ! empty( $item['menu_manager_title'] ) ? $item['menu_manager_title'] : ( isset( $item['title'] ) ? $item['title'] : '' );
		if ( isset( $names[ $key ] ) && empty( $item['menu_manager_title'] ) ) {
			$title = $names[ $key ]; // Mismo vocabulario que el resto del tema (Dokan traduce «Withdraw» como «Retirada»).
		}
		$url = isset( $item['url'] ) ? $item['url'] : dokan_get_navigation_url( $slug );
		if ( 'dashboard' === $key ) {
			$url = remove_query_arg( 'path', $url ); // El inicio es el del tema, no la analítica React.
		}
		$entry = array(
			'key'     => (string) $key,
			'title'   => trim( wp_strip_all_tags( (string) $title ) ),
			'url'     => $url,
			'icon'    => isset( $icons[ $key ] ) ? $icons[ $key ] : 'circle-dot',
			'current' => ( $main === $slug || 0 === stripos( $main, (string) $slug ) ) ? 'page' : '',
			'count'   => ! empty( $item['counts'] ) ? (int) $item['counts'] : 0,
			'target'  => isset( $item['target'] ) ? (string) $item['target'] : '_self',
			'sub'     => array(),
		);
		if ( ! empty( $item['submenu'] ) ) {
			foreach ( $item['submenu'] as $sub_key => $sub ) {
				if ( isset( $sub['is_switched_on'] ) && ! $sub['is_switched_on'] ) {
					continue;
				}
				$sub_slug       = rawurlencode_deep( apply_filters( 'dokan_dashboard_nav_submenu_key', $sub_key, $key ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
				$sub_title      = ! empty( $sub['menu_manager_title'] ) ? $sub['menu_manager_title'] : ( isset( $sub['title'] ) ? $sub['title'] : '' );
				$entry['sub'][] = array(
					'title'   => trim( wp_strip_all_tags( (string) $sub_title ) ),
					'url'     => isset( $sub['url'] ) ? $sub['url'] : dokan_get_navigation_url( "{$key}/{$sub_key}" ),
					'current' => ( $entry['current'] && $subkey && ( $subkey === $sub_slug || 0 === stripos( $subkey, (string) $sub_slug ) ) ) ? 'page' : '',
				);
			}
			// Con un hijo activo el padre solo lo contiene.
			foreach ( $entry['sub'] as $sub ) {
				if ( $sub['current'] && $entry['current'] ) {
					$entry['current'] = 'true';
				}
			}
		}
		$items[] = $entry;
	}
	return $items;
}

/**
 * Datos de la tienda del vendedor para la barra superior y el cajón (el personal de tienda ve la de su dueño).
 *
 * @return array{name:string,url:string}
 */
function islabeya_dsh_store() {
	$seller = function_exists( 'dokan_get_current_user_id' ) ? dokan_get_current_user_id() : 0;
	$info   = $seller ? dokan_get_store_info( $seller ) : array();
	$user   = $seller ? get_userdata( $seller ) : false;
	$name   = ! empty( $info['store_name'] ) ? $info['store_name'] : ( $user ? $user->display_name : '' );
	return array(
		'id'   => (int) $seller,
		'name' => (string) $name,
		'url'  => $seller ? dokan_get_store_url( $seller ) : '',
	);
}

/**
 * Separa el título de lo que pinta Dokan: el primer <h1> sale del contenido y pasa a ser el único h1 de la
 * página; si no hay ninguno, vale el del menú. Otros <h1> se bajan a <h2>.
 *
 * @param string $html     Contenido de Dokan.
 * @param string $fallback Título si el contenido no trae h1.
 * @return array{0:string,1:string} Título y contenido.
 */
function islabeya_dsh_split_title( $html, $fallback ) {
	$title = '';
	$html  = preg_replace_callback(
		'~<h1\b([^>]*)>(.*?)</h1>~is',
		static function ( $m ) use ( &$title ) {
			if ( '' === $title ) {
				$title = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[2] ) ) );
				return '';
			}
			return '<h2' . $m[1] . '>' . $m[2] . '</h2>';
		},
		(string) $html
	);
	return array( '' !== $title ? $title : $fallback, $html );
}
