<?php
/**
 * Sistema de diseño del rediseño: variables, fuentes, estilos base e iconos.
 *
 * Cada componente encola sus propios archivos solo en las plantillas que lo usan,
 * con islabeya_asset_version() como versión (RA-4).
 *
 * @see RF-200, DT-02, DT-04, DT-05, RA-3, RA-4
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Versión de un archivo del tema: su fecha de modificación (RA-4).
 *
 * @param string $relative_path Ruta desde la raíz del tema, sin barra inicial.
 * @return string Versión para la URL del archivo.
 */
function islabeya_asset_version( $relative_path ) {
	$mtime = @filemtime( get_template_directory() . '/' . $relative_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- un archivo ausente no debe romper la página.
	return $mtime ? (string) $mtime : wp_get_theme( get_template() )->get( 'Version' );
}

/**
 * Encola las variables, las fuentes y los estilos base en todas las páginas públicas.
 * Prioridad 5: van antes que los estilos de componentes, que dependen de las variables.
 *
 * @see RF-200, DT-02, DT-04
 */
function islabeya_enqueue_design_system() {
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'islabeya-tokens', $uri . '/assets/css/tokens.css', array(), islabeya_asset_version( 'assets/css/tokens.css' ) );
	wp_enqueue_style( 'islabeya-fonts', $uri . '/assets/css/fonts.css', array(), islabeya_asset_version( 'assets/css/fonts.css' ) );
	wp_enqueue_style( 'islabeya-base', $uri . '/assets/css/base.css', array( 'islabeya-tokens', 'islabeya-fonts' ), islabeya_asset_version( 'assets/css/base.css' ) );

	// Diálogos y avisos: los usan la cabecera (cerrar sesión) y el carrito lateral en todas las páginas (RF-222).
	wp_enqueue_style( 'islabeya-dialogs', $uri . '/assets/css/dialogs.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/dialogs.css' ) );
	wp_enqueue_script(
		'islabeya-core',
		$uri . '/assets/js/core.js',
		array(),
		islabeya_asset_version( 'assets/js/core.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	// Textos de la REF (app.html, toast) que usan core.js y product-card.js.
	wp_localize_script(
		'islabeya-core',
		'islabeyaCoreCfg',
		array(
			'added'  => __( 'Añadido al carrito', 'temaislabeya' ),
			'favOn'  => __( 'Guardado en favoritos', 'temaislabeya' ),
			'favOff' => __( 'Quitado de favoritos', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_design_system', 5 );

/**
 * Precarga las 2 fuentes de la primera pantalla: texto (Poppins 400) y títulos (Montserrat 800).
 *
 * @see DT-04
 */
function islabeya_preload_fonts() {
	foreach ( array( 'poppins/poppins-latin-400-normal.woff2', 'montserrat/montserrat-latin-800-normal.woff2' ) as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_template_directory_uri() . '/assets/fonts/' . $font )
		);
	}
}
add_action( 'wp_head', 'islabeya_preload_fonts', 1 );

/**
 * Región de avisos breves: existe vacía desde la carga para que los lectores de pantalla
 * anuncien lo que islabeyaCore.toast() escriba después (RF-222.CA1).
 *
 * @see RF-222
 */
function islabeya_print_toast_region() {
	echo '<div id="islabeya-toast-region" role="status" aria-live="polite"></div>';
	echo '<template id="islabeya-toast-icon">';
	islabeya_icon( 'check' );
	echo '</template>';
}
add_action( 'wp_footer', 'islabeya_print_toast_region', 5 );

/**
 * Las páginas que no pintan avisos (portada, páginas de texto) sacan aquí los pendientes tras una redirección.
 */
function islabeya_print_pending_notices() {
	if ( function_exists( 'wc_print_notices' ) && WC()->session ) {
		wc_print_notices();
	}
}
add_action( 'wp_footer', 'islabeya_print_pending_notices', 1 );
remove_action( 'wp_footer', 'woocommerce_demo_store' ); // Ningún aviso de WooCommerce a la vista (decisión del dueño).

/**
 * Imprime un icono del sprite (glifos de Font Awesome 6.5.2 Free usados por la REF).
 *
 * Los iconos son decorativos: el texto accesible lo pone el control que los contiene.
 * Los regulares llevan el sufijo "-regular" (heart-regular, trash-can-regular).
 *
 * @param string $name  Identificador del símbolo en assets/icons/sprite.svg.
 * @param string $classes Clases adicionales.
 * @see DT-05
 */
function islabeya_icon( $name, $classes = '' ) {
	$href = get_template_directory_uri() . '/assets/icons/sprite.svg?ver=' . islabeya_asset_version( 'assets/icons/sprite.svg' ) . '#' . $name;
	printf(
		'<svg class="%s" viewBox="%s" aria-hidden="true" focusable="false"><use href="%s"></use></svg>',
		esc_attr( trim( 'islabeya-icon ' . $classes ) ),
		esc_attr( islabeya_icon_viewbox( $name ) ),
		esc_url( $href )
	);
}

/**
 * Devuelve el viewBox de un glifo del sprite. Con él, el icono mide 1em de alto y su anchura natural, como en
 * Font Awesome; en una caja de ancho fijo queda centrado igual que el glifo de la fuente en la REF.
 *
 * @param string $name Símbolo.
 * @return string
 */
function islabeya_icon_viewbox( $name ) {
	static $boxes = null;
	if ( null === $boxes ) {
		$boxes  = array();
		$sprite = (string) file_get_contents( get_template_directory() . '/assets/icons/sprite.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- archivo local del tema.
		preg_match_all( '/<symbol id="([^"]+)" viewBox="([^"]+)"/', $sprite, $rows, PREG_SET_ORDER );
		foreach ( $rows as $row ) {
			$boxes[ $row[1] ] = $row[2];
		}
	}
	return $boxes[ $name ] ?? '0 0 512 512';
}

/** Páginas que no pintan nada de WooCommerce: textos (plantilla por defecto sin shortcode), Nosotros, Contacto y FAQ. */
function islabeya_es_pagina_informativa() {
	if ( ! is_page() || is_cart() || is_checkout() || is_account_page() || is_page( 'registro' ) ) { // El registro pinta avisos de WooCommerce.
		return false;
	}
	$plantilla = (string) get_page_template_slug();
	if ( '' === $plantilla ) {
		return false === strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), '[' );
	}
	return in_array( $plantilla, array( 'template-about-us.php', 'template-contact.php', 'template-faq.php' ), true );
}

/** Fuera lo que la página no usa: emojis (toda la web), selectWoo (acceso sin sesión) y estilos de WooCommerce (informativas). */
function islabeya_aligera_assets() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );
	if ( is_account_page() && ! is_user_logged_in() ) {
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
	if ( islabeya_es_pagina_informativa() ) {
		foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_aligera_assets', 100 );
