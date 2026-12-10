<?php
/**
 * Mi cuenta (T054; RF-220, DV-17, D14, DT-13): Datos personales, Dirección de entrega, Seguridad y Mis compras.
 *
 * - Todo funciona sin JS: cada pestaña es un *endpoint* de WooCommerce y cada formulario un POST con nonce de
 *   WooCommerce; account.js solo mejora (diálogo de «guardado», municipios por provincia, botón de guardar).
 * - Los errores salen del servidor con los textos de la REF y se pintan con los componentes de T051 (inc/auth.php).
 * - «Seguridad» es el *endpoint* `seguridad`; sus reglas de reescritura se regeneran en una migración (inc/migrations.php).
 * - Un cliente solo ve sus pedidos (D14, P-058): el detalle de un pedido ajeno o inexistente es un 404 idéntico.
 * - El carnet y el número de casa no se guardan en el perfil (RF-041.CA10): solo viven en cada pedido.
 * - Sin indexar y sin caché: ya lo hace inc/auth.php para toda página de Mi cuenta (islabeya_is_auth_page()).
 *
 * @see RF-220, DV-17, D14, DT-13, T054
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_ACCOUNT_ENDPOINT = 'seguridad';
const ISLABEYA_ACCOUNT_PW_FAILS = 5;

// El *endpoint* se registra con los de WooCommerce (add_rewrite_endpoint en WC_Query::add_endpoints()).
add_filter(
	'woocommerce_get_query_vars',
	static function ( $vars ) {
		$vars[ ISLABEYA_ACCOUNT_ENDPOINT ] = ISLABEYA_ACCOUNT_ENDPOINT;
		return $vars;
	}
);

/**
 * ¿Es una página de Mi cuenta con sesión iniciada?
 *
 * @return bool
 */
function islabeya_is_account_area() {
	return function_exists( 'is_account_page' ) && is_user_logged_in() && is_account_page();
}

/**
 * Pestañas del menú, en el orden de la REF y «Mis compras» la cuarta (RF-220.CA2).
 *
 * @return array<string,array{label:string,icon:string}> Por *endpoint*.
 */
function islabeya_account_tabs() {
	$tabs = array(
		'edit-account' => array(
			'label' => __( 'Datos personales', 'temaislabeya' ),
			'icon'  => 'user',
		),
		'edit-address' => array(
			'label' => __( 'Dirección de entrega', 'temaislabeya' ),
			'icon'  => 'location-dot',
		),
		'seguridad'    => array(
			'label' => __( 'Seguridad', 'temaislabeya' ),
			'icon'  => 'lock',
		),
		'orders'       => array(
			'label' => __( 'Mis compras', 'temaislabeya' ),
			'icon'  => 'bag-shopping',
		),
	);
	$sell = islabeya_seller_tab(); // «Vender en IslaBeya» / estado de la tienda (inc/seller-conversion.php, WP-V).
	if ( $sell ) {
		$tabs[ ISLABEYA_SELLER_ENDPOINT ] = $sell;
	}
	return $tabs;
}

/**
 * Vista que se pinta: `view-order`, `orders`, `edit-address`, `seguridad` o `edit-account` (la de /mi-cuenta/ y la de
 * cualquier otro *endpoint* de WooCommerce que ya no tiene pantalla propia).
 *
 * @return string
 */
function islabeya_account_view() {
	global $wp;
	foreach ( array( 'view-order', 'orders', 'edit-address', ISLABEYA_ACCOUNT_ENDPOINT, ISLABEYA_SELLER_ENDPOINT ) as $var ) {
		if ( isset( $wp->query_vars[ $var ] ) ) {
			return $var;
		}
	}
	return 'edit-account';
}

/**
 * Dirección de una pestaña.
 *
 * @param string $endpoint Endpoint.
 * @return string
 */
function islabeya_account_url( $endpoint ) {
	return wc_get_account_endpoint_url( $endpoint );
}

/**
 * Título de la página (pestaña activa) para el `<title>`.
 *
 * @param string $title Título previo.
 * @return string
 */
function islabeya_account_document_title( $title ) {
	if ( ! islabeya_is_account_area() ) {
		return $title;
	}
	$view = islabeya_account_view();
	$tabs = islabeya_account_tabs();
	$name = 'view-order' === $view ? $tabs['orders']['label'] : ( $tabs[ $view ]['label'] ?? $tabs['edit-account']['label'] );
	return $name . ' | ' . __( 'Mi cuenta', 'temaislabeya' ) . ' | ' . get_bloginfo( 'name' );
}
add_filter( 'pre_get_document_title', 'islabeya_account_document_title', 99 );

/**
 * ¿Puede este usuario ver el pedido? Solo el suyo y no un subpedido de vendedor (D14, P-058).
 *
 * @param mixed $order   Pedido (o false).
 * @param int   $user_id Usuario con sesión.
 * @return bool
 */
function islabeya_account_can_view_order( $order, $user_id ) {
	return $order instanceof WC_Order
		&& (int) $user_id > 0
		&& (int) $order->get_customer_id() === (int) $user_id
		&& ! $order->get_parent_id()
		&& ! $order->has_status( 'checkout-draft' );
}

/**
 * Detalle de un pedido ajeno, inexistente o no numérico: 404 sin distinguir los casos y sin datos.
 */
function islabeya_account_guard_order() {
	global $wp, $wp_query;
	if ( ! islabeya_is_account_area() || ! isset( $wp->query_vars['view-order'] ) ) {
		return;
	}
	$raw   = $wp->query_vars['view-order'];
	$order = is_string( $raw ) && ctype_digit( $raw ) ? wc_get_order( absint( $raw ) ) : false;
	if ( islabeya_account_can_view_order( $order, get_current_user_id() ) ) {
		return;
	}
	$wp_query->set_404();
	add_filter( 'do_redirect_guess_404_permalink', '__return_false' ); // Sin esto WordPress redirige a /mi-cuenta/ y no es un 404.
	status_header( 404 );
	nocache_headers();
}
add_action( 'template_redirect', 'islabeya_account_guard_order', 2 );

/**
 * Hojas y script de la cuenta. Los campos, la alerta y el ojo de la contraseña son los de T051 (auth.css y auth.js,
 * que islabeya_enqueue_auth() carga también aquí). El detalle de un pedido usa la tarjeta del seguimiento y de la
 * confirmación (RF-224, DV-17).
 */
function islabeya_enqueue_account() {
	if ( ! islabeya_is_account_area() ) {
		return;
	}
	$uri  = get_template_directory_uri();
	$view = islabeya_account_view();
	wp_enqueue_style( 'islabeya-account', $uri . '/assets/css/account.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/account.css' ) );
	wp_enqueue_script(
		'islabeya-account',
		$uri . '/assets/js/account.js',
		array( 'islabeya-core' ),
		islabeya_asset_version( 'assets/js/account.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	if ( 'edit-account' === $view ) {
		islabeya_enqueue_phone_prefix();
	}
	if ( 'edit-address' === $view ) {
		islabeya_enqueue_select(); // Provincia y municipio de la dirección de entrega.
	}
	if ( 'view-order' === $view ) {
		wp_enqueue_style( 'islabeya-checkout', $uri . '/assets/css/checkout.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/checkout.css' ) );
		wp_enqueue_style( 'islabeya-order-done', $uri . '/assets/css/order-done.css', array( 'islabeya-checkout' ), islabeya_asset_version( 'assets/css/order-done.css' ) );
		wp_enqueue_style( 'islabeya-tracking', $uri . '/assets/css/tracking.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/tracking.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_account', 20 );

/**
 * Teléfono guardado (E.164) partido en país y número nacional, para el selector de prefijo.
 *
 * @param string $e164 Teléfono (+5351234567).
 * @return array{country:string,national:string}
 */
function islabeya_account_phone_parts( $e164 ) {
	$digits = preg_replace( '/\D+/', '', (string) $e164 );
	$best   = '';
	$len    = 0;
	foreach ( islabeya_phone_countries() as $iso => $country ) { // Los 8 de la REF primero: +1 es US.
		$dial = ltrim( $country['dial'], '+' );
		if ( strlen( $dial ) > $len && 0 === strpos( $digits, $dial ) ) {
			$best = $iso;
			$len  = strlen( $dial );
		}
	}
	return '' === $best
		? array(
			'country'  => islabeya_visitor_country(),
			'national' => $digits,
		)
		: array(
			'country'  => $best,
			'national' => substr( $digits, $len ),
		);
}

/**
 * Valor de un campo: el escrito (si el envío falló) o el guardado.
 *
 * @param string $key     Campo.
 * @param string $fallback Valor guardado.
 * @return string
 */
function islabeya_account_value( $key, $fallback = '' ) {
	$values = islabeya_auth_state()['values'];
	return isset( $values[ $key ] ) ? (string) $values[ $key ] : (string) $fallback;
}

/**
 * Alerta agrupada de un formulario (misma forma que la de crear cuenta, T051).
 *
 * @param array $errors Errores por campo.
 * @param array $labels Campo => texto «tu nombre», para los que faltan.
 * @param array $values Valores escritos.
 * @return array{title:string,text:string}
 */
function islabeya_account_alert( $errors, $labels, $values ) {
	$miss = array();
	foreach ( $labels as $key => $label ) {
		if ( isset( $errors[ $key ] ) && '' === trim( (string) ( $values[ $key ] ?? '' ) ) ) {
			$miss[] = $label;
		}
	}
	if ( $miss ) {
		return array(
			'title' => 'Faltan campos por completar',
			'text'  => 'Para guardar completa ' . islabeya_auth_join( $miss ) . '.',
		);
	}
	return array(
		'title' => 'Revisa los datos ingresados',
		'text'  => (string) reset( $errors ),
	);
}

/**
 * Guarda el resultado de un envío con errores para que la vista lo pinte.
 *
 * @param array $errors Errores por campo.
 * @param array $labels Campo => texto para «faltan».
 * @param array $values Valores escritos.
 */
function islabeya_account_fail( $errors, $labels, $values ) {
	islabeya_auth_state(
		array(
			'errors' => $errors,
			'alert'  => islabeya_account_alert( $errors, $labels, $values ),
		)
	);
}

/**
 * Redirige a una pestaña con el aviso de «guardado» (PRG: recargar no repite el envío).
 *
 * @param string $endpoint Endpoint.
 * @param string $saved    datos|direccion|seguridad.
 */
function islabeya_account_saved_redirect( $endpoint, $saved ) {
	wp_safe_redirect( add_query_arg( 'guardado', $saved, islabeya_account_url( $endpoint ) ) );
	exit;
}

/** Datos personales: nombre, apellidos, correo y teléfono (E.164 compuesto aquí, como en el registro). */
function islabeya_account_save_datos() {
	$user   = wp_get_current_user();
	$values = array(
		'first_name'    => trim( sanitize_text_field( islabeya_auth_post( 'first_name' ) ) ),
		'last_name'     => trim( sanitize_text_field( islabeya_auth_post( 'last_name' ) ) ),
		'email'         => trim( islabeya_auth_post( 'email' ) ),
		'phone'         => trim( sanitize_text_field( islabeya_auth_post( 'phone' ) ) ),
		'phone_country' => strtoupper( sanitize_text_field( islabeya_auth_post( 'phone_country' ) ) ),
	);
	islabeya_auth_state( array( 'values' => $values ) );

	if ( ! wp_verify_nonce( islabeya_auth_post( 'save-account-details-nonce' ), 'save_account_details' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}

	$errors = array();
	if ( '' === $values['first_name'] ) {
		$errors['first_name'] = 'Ingresa tu nombre.';
	}
	if ( '' === $values['last_name'] ) {
		$errors['last_name'] = 'Ingresa tus apellidos.';
	}
	$mail = islabeya_auth_email_error( $values['email'] );
	if ( '' !== $mail ) {
		$errors['email'] = $mail;
	} elseif ( email_exists( $values['email'] ) && (int) email_exists( $values['email'] ) !== $user->ID ) {
		$errors['email'] = 'Ya existe una cuenta con ese correo electrónico.';
	}
	$e164 = '';
	if ( '' !== $values['phone'] ) {
		$e164 = islabeya_phone_e164( $values['phone_country'], $values['phone'] );
		if ( '' === $e164 ) {
			$errors['phone'] = 'Escribe un teléfono válido con su prefijo.';
		}
	}
	if ( $errors ) {
		islabeya_account_fail(
			$errors,
			array(
				'first_name' => 'tu nombre',
				'last_name'  => 'tus apellidos',
				'email'      => 'tu correo electrónico',
			),
			$values
		);
		return;
	}

	$done = wp_update_user(
		array(
			'ID'           => $user->ID,
			'first_name'   => $values['first_name'],
			'last_name'    => $values['last_name'],
			'display_name' => trim( $values['first_name'] . ' ' . $values['last_name'] ),
			'user_email'   => sanitize_email( $values['email'] ),
		)
	);
	if ( is_wp_error( $done ) ) {
		islabeya_auth_state(
			array(
				'alert' => array(
					'title' => 'No pudimos guardar tus datos',
					'text'  => 'Revisa los datos e inténtalo de nuevo.',
				),
			)
		);
		return;
	}
	if ( '' === $e164 ) {
		delete_user_meta( $user->ID, 'billing_phone' );
	} else {
		update_user_meta( $user->ID, 'billing_phone', $e164 );
	}
	do_action( 'woocommerce_save_account_details', $user->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de WooCommerce.
	islabeya_account_saved_redirect( 'edit-account', 'datos' );
}

/**
 * Errores de la dirección con la provincia y el municipio del catálogo (AU-19, RF-041.CA8): la misma regla y el mismo
 * texto que el checkout.
 *
 * @param array $values shipping_state, shipping_city, shipping_address_1 y shipping_address_2.
 * @return array<string,string> Por campo.
 */
function islabeya_account_address_errors( $values ) {
	$errors = array();
	if ( '' === $values['shipping_state'] ) {
		$errors['shipping_state'] = 'Elige tu provincia.';
	}
	if ( '' === $values['shipping_city'] ) {
		$errors['shipping_city'] = 'Elige tu municipio.';
	}
	if ( '' === $values['shipping_address_1'] ) {
		$errors['shipping_address_1'] = 'Ingresa la dirección.';
	}
	if ( '' !== $values['shipping_state'] && '' !== $values['shipping_city'] && ! islabeya_checkout_municipio_term( $values['shipping_state'], $values['shipping_city'] ) ) {
		$root = islabeya_checkout_provincia_term( $values['shipping_state'] );
		$errors[ $root ? 'shipping_city' : 'shipping_state' ] = 'Elige una provincia y un municipio de la lista.';
	}
	foreach ( array( 'shipping_address_1', 'shipping_address_2' ) as $key ) {
		if ( mb_strlen( $values[ $key ] ) > 200 && ! isset( $errors[ $key ] ) ) {
			$errors[ $key ] = 'Usa como máximo 200 caracteres.';
		}
	}
	return $errors;
}

/** Dirección de entrega (RF-220): lo que rellena el checkout. Sin carnet ni número de casa (RF-041.CA10). */
function islabeya_account_save_direccion() {
	$user   = wp_get_current_user();
	$values = array(
		'shipping_state'     => trim( sanitize_text_field( islabeya_auth_post( 'shipping_state' ) ) ),
		'shipping_city'      => trim( sanitize_text_field( islabeya_auth_post( 'shipping_city' ) ) ),
		'shipping_address_1' => trim( sanitize_text_field( islabeya_auth_post( 'shipping_address_1' ) ) ),
		'shipping_address_2' => trim( sanitize_text_field( islabeya_auth_post( 'shipping_address_2' ) ) ),
	);
	islabeya_auth_state( array( 'values' => $values ) );

	if ( ! wp_verify_nonce( islabeya_auth_post( 'woocommerce-edit-address-nonce' ), 'woocommerce-edit_address' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}
	$errors = islabeya_account_address_errors( $values );
	if ( $errors ) {
		islabeya_account_fail(
			$errors,
			array(
				'shipping_state'     => 'tu provincia',
				'shipping_city'      => 'tu municipio',
				'shipping_address_1' => 'la dirección',
			),
			$values
		);
		return;
	}

	$city = islabeya_checkout_municipio_term( $values['shipping_state'], $values['shipping_city'] );
	$root = get_term( $city->parent, 'provincia' ); // Nombre del catálogo, no el escrito.
	update_user_meta( $user->ID, 'shipping_country', 'CU' );
	update_user_meta( $user->ID, 'shipping_state', $root->name );
	update_user_meta( $user->ID, 'shipping_city', $city->name );
	update_user_meta( $user->ID, 'shipping_postcode', islabeya_checkout_cp_municipio( $city ) );
	update_user_meta( $user->ID, 'shipping_address_1', $values['shipping_address_1'] );
	update_user_meta( $user->ID, 'shipping_address_2', $values['shipping_address_2'] );
	do_action( 'woocommerce_customer_save_address', $user->ID, 'shipping' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de WooCommerce.
	islabeya_account_saved_redirect( 'edit-address', 'direccion' );
}

/** Cambio de contraseña: la actual, la política de T050 y el cierre de sesión en los demás dispositivos. */
function islabeya_account_save_seguridad() {
	$user  = wp_get_current_user();
	$cur   = islabeya_auth_post( 'password_current' );
	$new   = islabeya_auth_post( 'password_1' );
	$again = islabeya_auth_post( 'password_2' );
	islabeya_auth_state( array( 'values' => array() ) ); // Las contraseñas no se vuelven a pintar.

	if ( ! wp_verify_nonce( islabeya_auth_post( 'save-account-details-nonce' ), 'save_account_details' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}

	$tries  = 'islabeya_pwtry_' . $user->ID;
	$errors = array();
	if ( (int) get_transient( $tries ) >= ISLABEYA_ACCOUNT_PW_FAILS ) {
		$errors['password_current'] = 'Has hecho demasiados intentos. Vuelve a probar en unos minutos.';
	} elseif ( '' === $cur ) {
		$errors['password_current'] = 'Ingresa tu contraseña actual.';
	} elseif ( ! wp_check_password( $cur, $user->user_pass, $user->ID ) ) {
		set_transient( $tries, (int) get_transient( $tries ) + 1, 15 * MINUTE_IN_SECONDS );
		$errors['password_current'] = 'La contraseña actual no es correcta.';
	}
	if ( '' === $new ) {
		$errors['password_1'] = 'Ingresa una nueva contraseña.';
	} elseif ( islabeya_password_policy_failed( $new ) ) {
		$errors['password_1'] = 'La nueva contraseña no cumple los requisitos.';
	} elseif ( $new === $cur ) {
		$errors['password_1'] = 'La nueva contraseña debe ser distinta a la actual.';
	}
	if ( '' === $again ) {
		$errors['password_2'] = 'Repite la nueva contraseña.';
	} elseif ( $again !== $new ) {
		$errors['password_2'] = 'Las contraseñas no coinciden.';
	}
	if ( $errors ) {
		islabeya_account_fail(
			$errors,
			array(
				'password_current' => 'tu contraseña actual',
				'password_1'       => 'una nueva contraseña',
				'password_2'       => 'la confirmación de la contraseña',
			),
			array(
				'password_current' => $cur,
				'password_1'       => $new,
				'password_2'       => $again,
			)
		);
		return;
	}

	// Sesión actual: "recordarme" se deduce de lo que dura (por defecto 2 días; con «recordarme», más).
	$sessions = WP_Session_Tokens::get_instance( $user->ID );
	$session  = (array) $sessions->get( wp_get_session_token() );
	$remember = isset( $session['expiration'], $session['login'] )
		&& ( $session['expiration'] - $session['login'] ) > apply_filters( 'auth_cookie_expiration', 2 * DAY_IN_SECONDS, $user->ID, false ) + MINUTE_IN_SECONDS; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- filtro de WordPress.

	wp_update_user(
		array(
			'ID'        => $user->ID,
			'user_pass' => $new,
		)
	);
	delete_transient( $tries );
	// Se cierran todas las sesiones (otros dispositivos) y se abre una nueva para este navegador: sigue dentro.
	$sessions->destroy_all();
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, $remember );
	islabeya_account_saved_redirect( ISLABEYA_ACCOUNT_ENDPOINT, 'seguridad' );
}

/** Reparte los POST de la cuenta (wp_loaded, prioridad 10: antes que los de WooCommerce, que no se usan aquí). */
function islabeya_account_handle_post() {
	if ( 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) || ! is_user_logged_in() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- cada manejador verifica su nonce.
	$form = isset( $_POST['islabeya_account'] ) && is_string( $_POST['islabeya_account'] ) ? sanitize_key( wp_unslash( $_POST['islabeya_account'] ) ) : '';
	if ( 'datos' === $form ) {
		islabeya_account_save_datos();
	} elseif ( 'direccion' === $form ) {
		islabeya_account_save_direccion();
	} elseif ( 'seguridad' === $form ) {
		islabeya_account_save_seguridad();
	}
}
add_action( 'wp_loaded', 'islabeya_account_handle_post', 10 );

/**
 * Aviso de «guardado» de la URL (REF: DATOS GUARDADOS): título y texto; null si no hay.
 *
 * @return array{title:string,text:string}|null
 */
function islabeya_account_saved() {
	$texts = array(
		'datos'      => array( '¡Datos guardados!', 'Tus datos personales se actualizaron correctamente.' ),
		'direccion'  => array( '¡Dirección guardada!', 'La usaremos para rellenar tus compras automáticamente.' ),
		'seguridad'  => array( '¡Contraseña actualizada!', 'Usa tu nueva contraseña la próxima vez que inicies sesión.' ),
		'foto'       => array( 'Tu nueva foto de perfil', 'Ya se ve en tu cuenta y en la cabecera.' ),
		'logo'       => array( 'Tu nuevo logo', 'Ya se ve en tu tienda.' ),
		'quitada'    => array( 'Imagen quitada', 'La borramos de tu cuenta.' ),
		// Tienda (WP-V, inc/seller-conversion.php).
		'tienda'     => array( '¡Tu tienda está abierta!', 'Ya puedes publicar tus productos desde tu panel de vendedor.' ),
		'solicitud'  => array( 'Recibimos tu solicitud', 'Revisaremos tu tienda y te avisaremos por correo cuando puedas vender.' ),
		'reactivada' => array( '¡Tu tienda volvió!', 'Tus productos se publicaron de nuevo.' ),
		'baja'       => array( 'Dejaste de vender', 'Tu tienda ya no se ve en IslaBeya y no borramos nada. Puedes reactivarla cuando quieras.' ),
	);
	$key = isset( $_GET['guardado'] ) && is_string( $_GET['guardado'] ) ? sanitize_key( wp_unslash( $_GET['guardado'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige un texto.
	if ( ! isset( $texts[ $key ] ) ) {
		return null;
	}
	return array(
		'title' => $texts[ $key ][0],
		'text'  => $texts[ $key ][1],
	);
}

/** Diálogo de «guardado» (REF: DATOS GUARDADOS); con JS sustituye al aviso en línea. */
function islabeya_account_print_saved_dialog() {
	$saved = islabeya_is_account_area() ? islabeya_account_saved() : null;
	if ( ! $saved ) {
		return;
	}
	get_template_part(
		'template-parts/components/dialog',
		null,
		array(
			'id'        => 'islabeya-saved-dialog',
			'role'      => 'dialog',
			'icon'      => 'circle-check',
			'icon_tone' => 'success',
			'title'     => $saved['title'],
			'text'      => $saved['text'],
			'actions'   => array(
				array(
					'label' => __( 'Aceptar', 'temaislabeya' ),
				),
			),
		)
	);
}
add_action( 'wp_footer', 'islabeya_account_print_saved_dialog', 6 );
