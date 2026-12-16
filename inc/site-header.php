<?php
/**
 * Datos y piezas de la cabecera, el menú móvil y el pie del rediseño.
 *
 * Nada de lo que depende del visitante se imprime en HTML cacheable (RA-16):
 * - el contador del carrito llega por los fragmentos de WooCommerce (RF-201.CA2, DV-03);
 * - favoritos, cuenta y avatar solo se pintan con sesión (Kinsta no cachea esas páginas, DT-16).
 *
 * @see RF-201, RF-202, RF-211, DT-06, DT-16
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Iconos de categoría: lista cerrada con los de la REF (RF-206.CA1).
 *
 * @return array<string,string> Símbolo del sprite => nombre para el administrador.
 */
function islabeya_category_icons() {
	return array(
		'box'             => __( 'Caja', 'temaislabeya' ),
		'car-battery'     => __( 'Batería', 'temaislabeya' ),
		'basket-shopping' => __( 'Cesta', 'temaislabeya' ),
		'blender'         => __( 'Batidora', 'temaislabeya' ),
		'house'           => __( 'Casa', 'temaislabeya' ),
		'solar-panel'     => __( 'Panel solar', 'temaislabeya' ),
		'trowel-bricks'   => __( 'Ladrillos', 'temaislabeya' ),
		'motorcycle'      => __( 'Moto', 'temaislabeya' ),
	);
}

/**
 * Imprime el logo (símbolo en línea de template-parts/components/logo-defs.php).
 *
 * @param string $classes Clases del <svg>.
 */
function islabeya_logo( $classes = '' ) {
	printf(
		'<svg class="%s" viewBox="0 0 882 494" aria-hidden="true" focusable="false"><use href="#islabeya-logo-path"></use></svg>',
		esc_attr( trim( 'islabeya-logo ' . $classes ) )
	);
}

/**
 * El SVG del logo va una sola vez, justo tras <body>, antes que la pantalla de carga.
 */
function islabeya_print_logo_defs() {
	get_template_part( 'template-parts/components/logo-defs' );
}
add_action( 'wp_body_open', 'islabeya_print_logo_defs', 1 );

/**
 * Direcciones del sitio que usan la cabecera, el cajón y el pie.
 *
 * @param string $key shop|offers|stores|tracking|account|orders|register|returns|privacy|terms.
 * @return string URL.
 */
function islabeya_url( $key ) {
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

	switch ( $key ) {
		case 'shop':
			return $shop;
		case 'offers':
			return add_query_arg( 'oferta', '1', $shop ); // DT-10.
		case 'stores':
			$page_id = function_exists( 'dokan_get_option' ) ? (int) dokan_get_option( 'store_listing', 'dokan_pages' ) : 0;
			return $page_id ? get_permalink( $page_id ) : home_url( '/store-listing/' );
		case 'account':
			return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
		case 'orders':
			return function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : islabeya_url( 'account' );
		case 'register':
			return islabeya_page_url( 'registro' );
		case 'privacy':
			return get_privacy_policy_url() ? get_privacy_policy_url() : islabeya_page_url( 'privacy-policy' );
		case 'tracking':
			return islabeya_page_url( 'order-tracking' );
		case 'returns':
			return islabeya_page_url( 'politica-de-devoluciones' );
		case 'terms':
			return islabeya_page_url( 'terminos-y-condiciones-compradores' );
	}
	return home_url( '/' );
}

/**
 * URL de una página por su slug, o la portada si no existe.
 *
 * @param string $slug Slug de la página.
 * @return string URL.
 */
function islabeya_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' );
}

/**
 * Categorías padre de WooCommerce para el menú, con su icono y subtítulo (RF-206.CA1, ACLARAR-99).
 *
 * @return array<int,array{name:string,url:string,icon:string,sub:string}>
 */
function islabeya_header_categories() {
	// La lista de la portada (Personalizador) manda, en su orden y aunque alguna esté vacía, como en la REF.
	// Sin lista: las categorías padre con productos.
	$chosen = islabeya_home_category_ids();
	$terms  = get_terms(
		$chosen
			? array(
				'taxonomy'   => 'product_cat',
				'include'    => $chosen,
				'orderby'    => 'include',
				'hide_empty' => false,
			)
			: array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
				'orderby'    => 'menu_order',
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$icons = islabeya_category_icons();
	$items = array();
	foreach ( $terms as $term ) {
		$icon    = get_term_meta( $term->term_id, 'islabeya_cat_icon', true );
		$items[] = array(
			'name' => $term->name,
			'url'  => get_term_link( $term ),
			'icon' => isset( $icons[ $icon ] ) ? $icon : 'box',
			'sub'  => (string) get_term_meta( $term->term_id, 'islabeya_cat_subtitle', true ),
		);
	}
	return $items;
}

/**
 * Tiendas de Dokan con al menos un producto publicado y disponible (en stock o por encargo), por nombre.
 * Sin límite de número: el menú se desplaza si hay muchas. Las tiendas retiradas (RF-058) no salen.
 * Una sola consulta agregada y un transient de 1 hora que se borra al guardar productos (DT-10).
 *
 * @return array<int,array{name:string,url:string,initial:string,sub:string,count:int,logo:string}>
 */
function islabeya_header_stores() {
	$cached = get_transient( 'islabeya_counts_stores' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( ! function_exists( 'dokan_is_user_seller' ) ) {
		return array();
	}

	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- consulta agregada, cacheada abajo.
	$counts = $wpdb->get_results(
		"SELECT p.post_author, COUNT(*) AS n, SUM( s.meta_value IN ( 'instock', 'onbackorder' ) ) AS available
		FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_stock_status'
		WHERE p.post_type = 'product' AND p.post_status = 'publish'
		GROUP BY p.post_author
		HAVING available > 0"
	);

	$stores = array();
	foreach ( $counts as $row ) {
		$seller = get_userdata( (int) $row->post_author );
		if ( ! $seller || ! dokan_is_user_seller( $seller->ID ) || ! dokan_is_seller_enabled( $seller->ID ) || in_array( $seller->user_nicename, ISLABEYA_RETIRED_STORES, true ) ) {
			continue;
		}
		$info  = dokan_get_store_info( $seller->ID );
		$name  = ! empty( $info['store_name'] ) ? $info['store_name'] : $seller->display_name;
		$count = (int) $row->n;
		// Subtítulo "Tipo · Ciudad" como en la REF ("Combos y despensa · Villa Clara"); ACLARAR-121, opción b.
		$city     = isset( $info['address']['city'] ) ? (string) $info['address']['city'] : '';
		$stores[] = array(
			'id'      => (int) $seller->ID,
			'name'    => $name,
			'url'     => dokan_get_store_url( $seller->ID ),
			'initial' => mb_strtoupper( mb_substr( $name, 0, 1 ) ),
			'sub'     => implode( ' · ', array_filter( array( islabeya_store_type( $seller->ID ), $city ) ) ),
			'count'   => $count,
			// Logo de la tienda (tarjetas de la portada, RF-208).
			'logo'    => ! empty( $info['gravatar'] ) ? (string) wp_get_attachment_image_url( (int) $info['gravatar'], 'thumbnail' ) : '',
		);
	}

	usort(
		$stores,
		static function ( $a, $b ) {
			return strcoll( remove_accents( $a['name'] ), remove_accents( $b['name'] ) );
		}
	);
	set_transient( 'islabeya_counts_stores', $stores, HOUR_IN_SECONDS );
	return $stores;
}

/**
 * Borra la lista de tiendas cacheada cuando cambia un producto o una tienda.
 */
function islabeya_flush_header_stores() {
	delete_transient( 'islabeya_counts_stores' );
}
add_action( 'save_post_product', 'islabeya_flush_header_stores' );
add_action( 'woocommerce_product_set_stock_status', 'islabeya_flush_header_stores' ); // Una tienda se queda sin nada disponible al venderse.
add_action( 'dokan_store_profile_saved', 'islabeya_flush_header_stores' );

/**
 * Texto del número de productos de una tienda (REF: countTxt).
 *
 * @param int $count Productos publicados.
 * @return string
 */
function islabeya_store_count_text( $count ) {
	if ( ! $count ) {
		return __( 'Próximamente', 'temaislabeya' );
	}
	/* translators: %d: número de productos. */
	return sprintf( _n( '%d producto', '%d productos', $count, 'temaislabeya' ), $count );
}

/**
 * Avatar del usuario: foto propia (meta islabeya_avatar_id) o inicial del nombre.
 *
 * @param WP_User $user Usuario.
 */
function islabeya_user_avatar( $user ) {
	$photo_id = (int) get_user_meta( $user->ID, 'islabeya_avatar_id', true );
	$photo    = $photo_id ? wp_get_attachment_image(
		$photo_id,
		'full',
		false,
		array(
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	) : '';
	if ( $photo ) {
		echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- etiqueta img de WordPress.
		return;
	}
	printf( '<span class="islabeya-avatar__initial">%s</span>', esc_html( mb_strtoupper( mb_substr( islabeya_user_first_name( $user ), 0, 1 ) ) ) );
}

/**
 * Nombre para el saludo ("Hola, María").
 *
 * @param WP_User $user Usuario.
 * @return string
 */
function islabeya_user_first_name( $user ) {
	return $user->first_name ? $user->first_name : $user->display_name;
}

/**
 * ¿Es vendedor de Dokan? (distintivo "Cuenta de vendedor").
 *
 * @param int $user_id Usuario.
 * @return bool
 */
function islabeya_is_seller( $user_id ) {
	// Quien dejó de vender vuelve a ser comprador a todos los efectos (WP-V); su rol seller y sus datos se conservan.
	return function_exists( 'dokan_is_user_seller' ) && dokan_is_user_seller( $user_id ) && 'stopped' !== islabeya_seller_status( $user_id );
}

/**
 * Número de favoritos (YITH Wishlist), solo con sesión (RF-201.CA2).
 *
 * @return int
 */
function islabeya_wishlist_count() {
	return ( is_user_logged_in() && function_exists( 'yith_wcwl_count_all_products' ) ) ? (int) yith_wcwl_count_all_products() : 0;
}

/**
 * URL de la lista de favoritos.
 *
 * @return string
 */
function islabeya_wishlist_url() {
	return function_exists( 'YITH_WCWL' ) ? YITH_WCWL()->get_wishlist_url() : islabeya_url( 'account' );
}

/**
 * Número de productos del carrito que se puede imprimir en el HTML.
 * Visitantes: 0 en el HTML (cacheable); el real llega por fragmentos (RA-16).
 *
 * @return int
 */
function islabeya_printable_cart_count() {
	return ( is_user_logged_in() && function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * Botón del carrito de la cabecera (escritorio). También es el fragmento que lo actualiza.
 *
 * @param int $count Productos en el carrito.
 * @return string HTML.
 */
function islabeya_header_cart_html( $count ) {
	$count = (int) $count;
	/* translators: %d: número de productos en el carrito. */
	$label = sprintf( _n( 'Carrito, %d producto', 'Carrito, %d productos', $count, 'temaislabeya' ), $count );
	$path  = '<path d="M2.5 3.5h2.4l2.4 11.1a1.6 1.6 0 0 0 1.6 1.3h8.7a1.6 1.6 0 0 0 1.6-1.2l1.8-7.4H5.6"></path>';
	$fill  = '<path class="islabeya-hcart__fill" d="M5.6 7.3H21l-1.8 7.4a1.6 1.6 0 0 1-1.6 1.2H8.9a1.6 1.6 0 0 1-1.6-1.3Z"></path>'; // Visible en carrito y checkout (CSS), como la REF.
	$svg   = '<svg class="islabeya-hcart__icon" width="26" height="26" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $fill . $path . '<circle cx="9.6" cy="20" r="1.5"></circle><circle cx="17.6" cy="20" r="1.5"></circle></svg>';
	$badge = $count ? '<span class="islabeya-hbadge">' . esc_html( $count ) . '</span>' : '';

	return '<a class="islabeya-hicon islabeya-hcart islabeya-desk-flex" aria-haspopup="dialog" href="' . esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) ) . '" aria-label="' . esc_attr( $label ) . '">' . $svg . $badge . '</a>';
}

/**
 * Contador del carrito en el menú móvil. También es fragmento.
 *
 * @param int $count Productos en el carrito.
 * @return string HTML.
 */
function islabeya_drawer_cart_count_html( $count ) {
	$count = (int) $count;
	return '<span class="islabeya-drawer__count islabeya-drawer__count--cart"' . ( $count ? '' : ' hidden' ) . '>' . esc_html( $count ) . '</span>';
}

/**
 * Fragmentos del carrito de WooCommerce para la cabecera y el menú móvil (C-4, DV-03).
 *
 * @param array $fragments Fragmentos.
 * @return array
 */
function islabeya_header_cart_fragments( $fragments ) {
	$count = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;

	$fragments['a.islabeya-hcart']                  = islabeya_header_cart_html( $count );
	$fragments['span.islabeya-drawer__count--cart'] = islabeya_drawer_cart_count_html( $count );
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'islabeya_header_cart_fragments' );

/**
 * ¿La página usa la cabecera y el pie del sitio? Las plantillas a pantalla completa
 * (acceso y registro actuales) llevan su propia cabecera hasta F3 y F4.
 *
 * @return bool
 */
function islabeya_uses_site_chrome() {
	// El panel del vendedor (WP-H1) lleva su propia estructura, sin cabecera, pie, buscador ni carrito lateral.
	if ( islabeya_dokan_shell_enabled() ) {
		return false;
	}
	// Mi cuenta con sesión lleva la cabecera y el pie del sitio (T054); el acceso (sin sesión) va a pantalla completa.
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return is_user_logged_in();
	}
	foreach ( array( 'page-lost-password.php', 'page-mi-cuenta.php', 'page-registro.php', 'my-account.php' ) as $template ) {
		if ( is_page_template( $template ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Encola la cabecera, el pie y el aviso para visitantes, con versión filemtime (RA-4).
 */
function islabeya_enqueue_site_chrome() {
	if ( ! islabeya_uses_site_chrome() ) {
		return;
	}
	$uri   = get_template_directory_uri();
	$defer = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);

	wp_enqueue_style( 'islabeya-header', $uri . '/assets/css/header.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/header.css' ) );
	wp_enqueue_style( 'islabeya-footer', $uri . '/assets/css/footer.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/footer.css' ) );
	wp_enqueue_script( 'islabeya-header', $uri . '/assets/js/header.js', array( 'islabeya-core' ), islabeya_asset_version( 'assets/js/header.js' ), $defer );

	if ( ! is_user_logged_in() ) {
		wp_enqueue_script( 'islabeya-guest-tip', $uri . '/assets/js/guest-tip.js', array( 'islabeya-header' ), islabeya_asset_version( 'assets/js/guest-tip.js' ), $defer );
	}

	// WooCommerce 7.8+ ya no encola los fragmentos en todas las páginas; el contador los necesita (RF-201.CA2).
	// WooCommerce lo registra después (prioridad 10); la cola se resuelve al imprimir, así que basta con pedirlo.
	if ( function_exists( 'WC' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_site_chrome', 6 );

/**
 * Diálogo "¿Quieres cerrar sesión?" (REF: CERRAR SESIÓN), solo con sesión.
 *
 * @see RF-222
 */
function islabeya_print_logout_dialog() {
	if ( ! is_user_logged_in() || ! ( islabeya_uses_site_chrome() || islabeya_dokan_shell_enabled() ) ) {
		return;
	}
	get_template_part(
		'template-parts/components/dialog',
		null,
		array(
			'id'        => 'islabeya-logout-dialog',
			'icon'      => 'right-from-bracket',
			'icon_tone' => 'danger',
			'icon_size' => 36,
			'title'     => __( '¿Quieres cerrar sesión?', 'temaislabeya' ),
			'text'      => __( 'Tendrás que volver a iniciar sesión para ver tu cuenta y tus pedidos.', 'temaislabeya' ),
			'actions'   => array(
				array(
					'label'   => __( 'Cancelar', 'temaislabeya' ),
					'variant' => 'secondary',
				),
				array(
					'label'   => __( 'Cerrar sesión', 'temaislabeya' ),
					'variant' => 'danger',
					'value'   => 'confirm',
				),
			),
		)
	);
}
add_action( 'wp_footer', 'islabeya_print_logout_dialog', 6 );
