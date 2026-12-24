<?php
/**
 * Rendimiento con efecto en SEO: solo se cargan los scripts y estilos de Dokan, Opti Behavior, WhatsApp chat, YITH y
 * de edición de wp-includes en las páginas que los necesitan; y las páginas públicas no salen con cabeceras no-store
 * ni con cookie de sesión PHP (la de un plugin externo impide la caché de página de Kinsta).
 *
 * @see docs/pasos-seo-1.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reglas: fragmento de la ruta del recurso => tipos de página donde sí se carga (vacío: en ninguna).
 * Tipos: panel, product, cart, checkout. Editable con el filtro `islabeya_seo_asset_rules`.
 *
 * @return array<string,string[]>
 */
function islabeya_seo_asset_rules() {
	return apply_filters(
		'islabeya_seo_asset_rules',
		array(
			'/plugins/dokan-lite/'                => array( 'panel' ),
			'/plugins/dokan-pro/'                 => array( 'panel' ),
			'/plugins/yith-woocommerce-wishlist/' => array(),
			'/plugins/opti-behavior'              => array( 'product', 'cart', 'checkout' ),
			'/plugins/wp-whatsapp-chat/'          => array(), // El tema ya imprime su botón de WhatsApp.
			'/plugins/ninja-whatsapp'             => array(),
		)
	);
}

/**
 * Tipo de la página actual para las reglas.
 *
 * @return string[]
 */
function islabeya_seo_asset_context() {
	$ctx = array();
	if ( ( function_exists( 'islabeya_is_dokan_panel' ) && islabeya_is_dokan_panel() ) || ( function_exists( 'dokan_is_seller_dashboard' ) && dokan_is_seller_dashboard() ) ) {
		$ctx[] = 'panel';
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		$ctx[] = 'product';
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		$ctx[] = 'cart';
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$ctx[] = 'checkout';
	}
	return $ctx;
}

/**
 * Quita de la cola los recursos de plugins que esta página no necesita, y los scripts de edición de wp-includes que
 * ningún otro script de la cola necesita (si se quitan los plugins, sus dependencias dejan de cargarse solas).
 */
function islabeya_seo_trim_assets() {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	$ctx   = islabeya_seo_asset_context();
	$rules = islabeya_seo_asset_rules();
	foreach ( array( wp_scripts(), wp_styles() ) as $deps ) {
		foreach ( $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) ? (string) $deps->registered[ $handle ]->src : '';
			foreach ( $rules as $needle => $where ) {
				if ( false !== strpos( $src, $needle ) && ! array_intersect( $where, $ctx ) ) {
					$deps->dequeue( $handle );
					break;
				}
			}
		}
	}
	// Scripts de edición cargados a mano en la portada pública: solo se quitan si nada de la cola depende de ellos.
	$scripts = wp_scripts();
	$needed  = array();
	$walk    = static function ( $handle ) use ( &$walk, &$needed, $scripts ) {
		foreach ( isset( $scripts->registered[ $handle ] ) ? $scripts->registered[ $handle ]->deps : array() as $dep ) {
			if ( ! isset( $needed[ $dep ] ) ) {
				$needed[ $dep ] = true;
				$walk( $dep );
			}
		}
	};
	// Dokan encola jQuery UI sortable en ficha y listado; sus dependencias (mouse, core) caen con él si nadie más las pide.
	$drop = array( 'backbone', 'wp-backbone', 'customize-base', 'customize-models', 'customize-views', 'imgareaselect', 'moment', 'jquery-ui-datepicker', 'jquery-ui-sortable', 'jquery-ui-mouse', 'jquery-ui-core' );
	$trim = ! in_array( 'panel', $ctx, true ) && ! is_user_logged_in();
	foreach ( $scripts->queue as $handle ) {
		if ( ! $trim || ! in_array( $handle, $drop, true ) ) {
			$walk( $handle );
		}
	}
	if ( $trim ) {
		foreach ( $drop as $handle ) {
			if ( ! isset( $needed[ $handle ] ) ) {
				$scripts->dequeue( $handle );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_seo_trim_assets', 9999 );
add_action( 'wp_print_scripts', 'islabeya_seo_trim_assets', 1 );
add_action( 'wp_print_footer_scripts', 'islabeya_seo_trim_assets', 1 );

/**
 * Quita lo que un visitante no usa: jQuery Migrate (salvo carrito, pago, cuenta, acceso y panel), dashicons
 * (solo los pide la barra de administración) y, en la portada, los estilos de WooCommerce y de sus bloques, que el tema
 * ya reescribe. Si otro recurso depende de alguno, WordPress lo vuelve a cargar solo.
 */
function islabeya_perf_trim_public() {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		wp_styles()->dequeue( 'dashicons' );
		$jquery = wp_scripts()->registered['jquery'] ?? null;
		if ( $jquery && ! islabeya_seo_is_private() ) {
			$jquery->deps = array_diff( $jquery->deps, array( 'jquery-migrate' ) );
		}
	}
	// La ficha conserva woocommerce-general: la fuente de las estrellas de las reseñas sale de ahí.
	$is_listing = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
	$is_single  = function_exists( 'is_product' ) && is_product();
	if ( is_front_page() || $is_listing || $is_single ) {
		foreach ( array( 'wc-blocks-style', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general' ) as $handle ) {
			if ( ! $is_single || 'woocommerce-general' !== $handle ) {
				wp_styles()->dequeue( $handle );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_perf_trim_public', 9999 );
add_action( 'wp_print_styles', 'islabeya_perf_trim_public', 1 ); // WooCommerce Blocks encola su CSS tarde.
add_action( 'wp_footer', 'islabeya_perf_trim_public', 1 );

/**
 * ¿Página pública que puede cachearse? Visitante, GET y fuera de carrito, pago, cuenta, seguimiento, acceso y panel.
 *
 * @return bool
 */
function islabeya_seo_is_public_cacheable() {
	return ! is_user_logged_in() && ! is_admin() && ! is_feed() && ! is_search()
		&& isset( $_SERVER['REQUEST_METHOD'] ) && in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- solo se compara.
		&& ! islabeya_seo_is_private();
}

/**
 * Un plugin que abre sesión PHP (session_start) envía PHPSESSID y `Cache-Control: no-store`: en páginas públicas se
 * quitan esas cabeceras para que la caché de página funcione. El arreglo de fondo es desactivar la sesión en ese plugin.
 */
function islabeya_seo_strip_session_headers() {
	if ( headers_sent() || ! apply_filters( 'islabeya_seo_strip_phpsessid', true ) || ! islabeya_seo_is_public_cacheable() ) {
		return;
	}
	$cookies = array();
	$session = false;
	foreach ( headers_list() as $header ) {
		if ( 0 === stripos( $header, 'Set-Cookie:' ) ) {
			if ( false !== stripos( $header, 'PHPSESSID=' ) ) {
				$session = true;
			} else {
				$cookies[] = $header;
			}
		}
	}
	if ( ! $session ) {
		return;
	}
	header_remove( 'Set-Cookie' );
	foreach ( $cookies as $cookie ) {
		header( $cookie, false );
	}
	header_remove( 'Cache-Control' );
	header_remove( 'Expires' );
	header_remove( 'Pragma' );
}
add_action( 'template_redirect', 'islabeya_seo_strip_session_headers', 999 );
