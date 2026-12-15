<?php
/**
 * Comprador -> vendedor -> comprador (WP-V): abrir una tienda desde Mi cuenta, esperar la aprobación, dejar de vender y
 * volver a vender. Solo Dokan Lite.
 *
 * - Estado de la tienda en una sola función (`islabeya_seller_status()`): none (comprador que puede abrir tienda), pending
 *   (solicitud en revisión), active, stopped (la persona dejó de vender), disabled (desactivada por el administrador) y na
 *   (administración, personal de tienda o sin sesión).
 * - Abrir tienda: el mismo perfil de tienda que el registro de vendedor (dokan_profile_settings, dirección web única,
 *   logo con inc/avatar.php) y el aviso `dokan_new_seller_created` (correo de Dokan al administrador). Añade el rol
 *   `seller` sin quitar `customer`: la cuenta y el historial de compras no cambian.
 * - Aprobación: la que el administrador fije en Dokan (Selling Options, «New Seller Enable Selling Status»).
 * - Dejar de vender: bloqueado con pedidos sin completar; si no, la tienda se desactiva (`dokan_enable_selling` = no), los
 *   productos pasan a borrador guardando su estado anterior (`_islabeya_prev_status`) y no se borra nada. Volver a
 *   vender los restaura. Al activarse una tienda manda el correo el de Dokan Pro («Your account is activated»); Dokan Lite
 *   no trae ninguno y solo entonces lo manda este archivo (nunca los dos).
 * - La acción es la función `islabeya_stop_selling()` y el endpoint `admin-post.php?action=islabeya_stop_selling` (nonce y
 *   sesión), para el botón de Mi cuenta y para el del panel de Dokan (`islabeya_seller_stop_button()`).
 *
 * @see docs/pasos-wpv-vendedor.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_SELLER_ENDPOINT    = 'vender';
const ISLABEYA_SELLER_STATE_META  = '_islabeya_seller_state'; // pending | stopped; vacío si está activa o la desactivó el administrador.
const ISLABEYA_SELLER_PREV_STATUS = '_islabeya_prev_status';
const ISLABEYA_SELLER_RATE_MAX    = 10; // Acciones por hora y persona.

// El *endpoint* se registra con los de WooCommerce (sus reglas se regeneran en una migración: inc/migrations.php).
add_filter(
	'woocommerce_get_query_vars',
	static function ( $vars ) {
		$vars[ ISLABEYA_SELLER_ENDPOINT ] = ISLABEYA_SELLER_ENDPOINT;
		return $vars;
	}
);

/**
 * Estado de la tienda de una persona.
 *
 * @param int $user_id Usuario.
 * @return string none|pending|active|stopped|disabled|na
 */
function islabeya_seller_status( $user_id ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! function_exists( 'dokan_is_seller_enabled' ) ) {
		return 'na';
	}
	if ( in_array( 'seller', (array) $user->roles, true ) ) {
		if ( dokan_is_seller_enabled( $user->ID ) ) {
			return 'active';
		}
		$state = (string) get_user_meta( $user->ID, ISLABEYA_SELLER_STATE_META, true );
		return in_array( $state, array( 'pending', 'stopped' ), true ) ? $state : 'disabled';
	}
	// Solo una cuenta de comprador puede abrir tienda: ni administración ni personal de tienda.
	return array( 'customer' ) === array_values( (array) $user->roles ) ? 'none' : 'na';
}

/**
 * ¿La tienda nueva necesita la aprobación del administrador? (Dokan: Selling Options, «New Seller Enable Selling Status».)
 *
 * @return bool
 */
function islabeya_seller_needs_approval() {
	if ( function_exists( 'dokan_get_container' ) && class_exists( '\WeDevs\Dokan\Utilities\AdminSettings' ) ) {
		return 'automatically' !== dokan_get_container()->get( \WeDevs\Dokan\Utilities\AdminSettings::class )->get_new_seller_enable_selling_status();
	}
	return 'on' !== dokan_get_option( 'new_seller_enable_selling', 'dokan_selling', 'on' );
}

/**
 * Dirección de Mi cuenta > tienda.
 *
 * @return string
 */
function islabeya_seller_account_url() {
	return islabeya_account_url( ISLABEYA_SELLER_ENDPOINT );
}

/**
 * A dónde lleva «Vender en IslaBeya»: el registro de vendedor para quien no tiene sesión y la sección de Mi cuenta para
 * quien la tiene (un comprador abre su tienda, un vendedor ve su estado).
 *
 * @return string
 */
function islabeya_seller_sell_url() {
	return is_user_logged_in() ? islabeya_seller_account_url() : islabeya_sell_url();
}

/**
 * Enlace «Mi tienda» de la cabecera, el cajón, Mi cuenta y el pie para quien tiene una tienda (activa, en revisión o
 * desactivada por el administrador); null para el resto. Solo activa lleva al panel de Dokan.
 *
 * @return array{url:string,label:string,aria:string,status:string}|null
 */
function islabeya_seller_link() {
	if ( ! is_user_logged_in() ) {
		return null;
	}
	$status = islabeya_seller_status( get_current_user_id() );
	$panel  = islabeya_seller_panel_url();
	if ( 'active' === $status && $panel ) {
		return array(
			'url'    => $panel,
			'label'  => __( 'Mi tienda', 'temaislabeya' ),
			'aria'   => __( 'Mi tienda: panel de vendedor', 'temaislabeya' ),
			'status' => $status,
		);
	}
	if ( 'pending' === $status ) {
		return array(
			'url'    => islabeya_seller_account_url(),
			'label'  => __( 'Mi tienda (en revisión)', 'temaislabeya' ),
			'aria'   => __( 'Mi tienda: solicitud en revisión', 'temaislabeya' ),
			'status' => $status,
		);
	}
	if ( 'disabled' === $status ) {
		return array(
			'url'    => islabeya_seller_account_url(),
			'label'  => __( 'Mi tienda (desactivada)', 'temaislabeya' ),
			'aria'   => __( 'Mi tienda: desactivada', 'temaislabeya' ),
			'status' => $status,
		);
	}
	return null;
}

/**
 * Texto del estado para Mi cuenta y el panel.
 *
 * @param string $status Estado de islabeya_seller_status().
 * @return array{label:string,text:string,tone:string,icon:string}
 */
function islabeya_seller_status_info( $status ) {
	$all = array(
		'none'     => array(
			'label' => __( 'Sin tienda', 'temaislabeya' ),
			'text'  => __( 'Abre tu tienda y publica tus productos. Sigues comprando con la misma cuenta.', 'temaislabeya' ),
			'tone'  => 'neutral',
			'icon'  => 'store',
		),
		'pending'  => array(
			'label' => __( 'Solicitud en revisión', 'temaislabeya' ),
			'text'  => __( 'Un administrador revisará tu tienda y te avisaremos por correo cuando puedas publicar productos. Mientras tanto puedes comprar con normalidad.', 'temaislabeya' ),
			'tone'  => 'review',
			'icon'  => 'shield-halved',
		),
		'active'   => array(
			'label' => __( 'Tienda activa', 'temaislabeya' ),
			'text'  => __( 'Tu tienda se ve en IslaBeya y puedes publicar productos.', 'temaislabeya' ),
			'tone'  => 'success',
			'icon'  => 'circle-check',
		),
		'stopped'  => array(
			'label' => __( 'Dejaste de vender', 'temaislabeya' ),
			'text'  => __( 'Tu tienda no se ve en IslaBeya y tus productos están en borrador. No hemos borrado nada: puedes reactivarla cuando quieras.', 'temaislabeya' ),
			'tone'  => 'neutral',
			'icon'  => 'pause',
		),
		'disabled' => array(
			'label' => __( 'Tienda desactivada', 'temaislabeya' ),
			'text'  => __( 'El administrador desactivó tu tienda o no aprobó la solicitud. Escríbenos por WhatsApp y lo revisamos contigo.', 'temaislabeya' ),
			'tone'  => 'danger',
			'icon'  => 'triangle-exclamation',
		),
	);
	return $all[ $status ] ?? $all['none'];
}

/**
 * Pestaña de Mi cuenta para esta persona; null si no le corresponde (administración, personal de tienda).
 *
 * @return array{label:string,icon:string}|null
 */
function islabeya_seller_tab() {
	$labels = array(
		'none'     => __( 'Vender en IslaBeya', 'temaislabeya' ),
		'stopped'  => __( 'Reactivar mi tienda', 'temaislabeya' ),
		'pending'  => __( 'Solicitud de tienda', 'temaislabeya' ),
		'active'   => __( 'Ajustes de tienda', 'temaislabeya' ),
		'disabled' => __( 'Estado de la tienda', 'temaislabeya' ),
	);
	$status = islabeya_seller_status( get_current_user_id() );
	return isset( $labels[ $status ] )
		? array(
			'label' => $labels[ $status ],
			'icon'  => 'store',
		)
		: null;
}

/**
 * Un comprador con sesión que no puede abrir tienda (administración, personal) vuelve a Datos personales.
 */
function islabeya_seller_guard_page() {
	global $wp;
	if ( ! islabeya_is_account_area() || ! isset( $wp->query_vars[ ISLABEYA_SELLER_ENDPOINT ] ) ) {
		return;
	}
	if ( 'na' === islabeya_seller_status( get_current_user_id() ) ) {
		wp_safe_redirect( islabeya_account_url( 'edit-account' ) );
		exit;
	}
}
add_action( 'template_redirect', 'islabeya_seller_guard_page', 2 );

/**
 * Límite razonable de acciones (abrir, dejar y reactivar la tienda): 10 por hora y persona.
 *
 * @param int $user_id Usuario.
 * @return bool true: puede seguir.
 */
function islabeya_seller_rate_hit( $user_id ) {
	$key = 'islabeya_sellrate_' . (int) $user_id;
	$n   = (int) get_transient( $key );
	if ( $n >= ISLABEYA_SELLER_RATE_MAX ) {
		return false;
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * Enciende o apaga la venta de una tienda y avisa a Dokan y al tema (cachés). A diferencia de Vendor::make_active() y
 * make_inactive() no cambia los productos por su cuenta: de eso se ocupa este archivo (borrador y restauración).
 *
 * @param int  $user_id Vendedor.
 * @param bool $on      true: vender.
 */
function islabeya_seller_set_selling( $user_id, $on ) {
	update_user_meta( $user_id, 'dokan_enable_selling', $on ? 'yes' : 'no' );
	do_action( $on ? 'dokan_vendor_enabled' : 'dokan_vendor_disabled', (int) $user_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- ganchos de Dokan.
}

/** Borra las listas de tiendas cacheadas (cabecera, portada y listado). */
function islabeya_seller_flush() {
	if ( function_exists( 'islabeya_flush_header_stores' ) ) {
		islabeya_flush_header_stores();
	}
}

/**
 * Textos de error de un nombre de tienda (los de «Crear cuenta de vendedor»); '' si es correcto.
 *
 * @param string $name Nombre escrito.
 * @return string
 */
function islabeya_store_name_error( $name ) {
	if ( '' === $name ) {
		return 'Ingresa el nombre de tu tienda.';
	}
	if ( mb_strlen( $name ) > ISLABEYA_STORE_NAME_MAX ) {
		return 'El nombre de la tienda puede tener hasta ' . ISLABEYA_STORE_NAME_MAX . ' caracteres.';
	}
	return '';
}

/**
 * Perfil de tienda por defecto: el mismo que guarda Dokan al registrar un vendedor (Registration::save_vendor_info).
 *
 * @param string $name  Nombre de la tienda.
 * @param string $phone Teléfono E.164 o ''.
 * @return array
 */
function islabeya_seller_profile_settings( $name, $phone ) {
	$social = array();
	foreach ( dokan_get_social_profile_fields() as $key => $item ) {
		$social[ $key ] = '';
	}
	return array(
		'store_name'         => $name,
		'social'             => $social,
		'payment'            => array(),
		'address'            => '',
		'phone'              => '' === $phone ? '' : dokan_sanitize_phone_number( $phone ),
		'show_email'         => 'no',
		'location'           => '',
		'find_address'       => '',
		'dokan_category'     => '',
		'banner'             => 0,
		'profile_completion' => array(
			'store_name'    => 10,
			'phone'         => 10,
			'next_todo'     => 'banner_val',
			'progress'      => 20,
			'progress_vals' => array(
				'banner_val'          => 15,
				'profile_picture_val' => 15,
				'store_name_val'      => 10,
				'address_val'         => 10,
				'phone_val'           => 10,
				'map_val'             => 15,
				'payment_method_val'  => 15,
				'social_val'          => array(
					'fb'       => 4,
					'twitter'  => 2,
					'youtube'  => 2,
					'linkedin' => 2,
				),
			),
		),
	);
}

/**
 * Abre la tienda de un comprador: rol `seller` (sin quitar `customer`), dirección web, perfil de Dokan y estado según la
 * aprobación. Dispara `dokan_new_seller_created` (correo de Dokan al administrador). El logo lo guarda quien llama.
 *
 * @param int   $user_id Comprador.
 * @param array $data    shopname y phone (E.164 o '').
 * @return array{status:string,url:string}|WP_Error
 */
function islabeya_become_seller( $user_id, $data ) {
	$user_id = (int) $user_id;
	if ( 'none' !== islabeya_seller_status( $user_id ) || ! function_exists( 'dokan_get_store_url' ) ) {
		return new WP_Error( 'not_allowed', __( 'Tu cuenta no puede abrir una tienda.', 'temaislabeya' ) );
	}
	$name = trim( (string) ( $data['shopname'] ?? '' ) );
	if ( '' !== islabeya_store_name_error( $name ) ) {
		return new WP_Error( 'shopname', islabeya_store_name_error( $name ) );
	}
	$phone  = (string) ( $data['phone'] ?? '' );
	$active = ! islabeya_seller_needs_approval();

	$user = get_userdata( $user_id );
	$user->add_role( 'seller' ); // `customer` se queda.
	$done = wp_update_user(
		array(
			'ID'            => $user_id,
			'user_nicename' => islabeya_unique_store_slug( $name, $user_id ), // Dokan usa user_nicename como dirección de la tienda.
		)
	);
	if ( is_wp_error( $done ) ) {
		$user->remove_role( 'seller' );
		return $done;
	}
	$settings = islabeya_seller_profile_settings( $name, $phone );
	update_user_meta( $user_id, 'dokan_profile_settings', $settings );
	update_user_meta( $user_id, 'dokan_store_name', $name );
	update_user_meta( $user_id, 'islabeya_seller_requested_at', time() );
	if ( $active ) {
		delete_user_meta( $user_id, ISLABEYA_SELLER_STATE_META );
	} else {
		update_user_meta( $user_id, ISLABEYA_SELLER_STATE_META, 'pending' );
	}
	islabeya_seller_set_selling( $user_id, $active );
	do_action( 'dokan_new_seller_created', $user_id, $settings ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de Dokan: correo al administrador.
	if ( ! $active ) {
		islabeya_seller_mail_user( $user_id, 'requested' );
	}
	islabeya_seller_flush();
	return array(
		'status' => $active ? 'active' : 'pending',
		'url'    => dokan_get_store_url( $user_id ),
	);
}

/**
 * Registro de vendedor (inc/auth.php): una tienda que nace sin aprobar queda «en revisión».
 *
 * @param int $user_id Vendedor nuevo.
 */
function islabeya_seller_on_created( $user_id ) {
	if ( ! dokan_is_seller_enabled( $user_id ) && ! get_user_meta( $user_id, ISLABEYA_SELLER_STATE_META, true ) ) {
		update_user_meta( $user_id, ISLABEYA_SELLER_STATE_META, 'pending' );
		update_user_meta( $user_id, 'islabeya_seller_requested_at', time() );
	}
}
add_action( 'dokan_new_seller_created', 'islabeya_seller_on_created', 5 );

/**
 * Estados de pedido que cuentan como abiertos: todos menos los cerrados (completado, cancelado, reembolsado, fallido y
 * borrador del pago). Incluye los que añada otro plugin.
 *
 * @return string[] Con el prefijo `wc-`.
 */
function islabeya_seller_open_statuses() {
	$closed = array( 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed', 'wc-checkout-draft' );
	$open   = array_values( array_diff( array_keys( wc_get_order_statuses() ), $closed ) );
	return (array) apply_filters( 'islabeya_seller_open_statuses', $open );
}

/**
 * Pedidos sin completar de una tienda (consulta a la tabla de pedidos de Dokan, solo los de este vendedor).
 *
 * @param int $user_id Vendedor.
 * @return int
 */
function islabeya_seller_open_orders( $user_id ) {
	global $wpdb;
	$statuses = islabeya_seller_open_statuses();
	if ( ! $statuses ) {
		return 0;
	}
	$marks = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- tabla de Dokan; el número de marcas coincide con los valores.
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(DISTINCT order_id) FROM {$wpdb->prefix}dokan_orders WHERE seller_id = %d AND order_status IN ($marks)",
			array_merge( array( (int) $user_id ), $statuses )
		)
	);
	// phpcs:enable
}

/**
 * Pasa los productos de la tienda a borrador, apuntando el estado de cada uno. No borra nada.
 *
 * @param int $user_id Vendedor.
 * @return int Productos movidos.
 */
function islabeya_seller_unpublish_products( $user_id ) {
	$ids = get_posts(
		array(
			'post_type'        => 'product',
			'author'           => (int) $user_id,
			'post_status'      => array( 'publish', 'pending', 'private' ),
			'fields'           => 'ids',
			'posts_per_page'   => -1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	foreach ( $ids as $id ) {
		update_post_meta( $id, ISLABEYA_SELLER_PREV_STATUS, get_post_status( $id ) );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'draft',
			)
		);
	}
	return count( $ids );
}

/**
 * Devuelve cada producto a su estado anterior a la baja. Los que la persona ya movió a mano solo pierden la marca.
 *
 * @param int $user_id Vendedor.
 * @return int Productos restaurados.
 */
function islabeya_seller_restore_products( $user_id ) {
	$ids  = get_posts(
		array(
			'post_type'        => 'product',
			'author'           => (int) $user_id,
			'post_status'      => 'any',
			'meta_key'         => ISLABEYA_SELLER_PREV_STATUS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- pocos productos y solo en la reactivación.
			'fields'           => 'ids',
			'posts_per_page'   => -1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$done = 0;
	foreach ( $ids as $id ) {
		$prev = (string) get_post_meta( $id, ISLABEYA_SELLER_PREV_STATUS, true );
		delete_post_meta( $id, ISLABEYA_SELLER_PREV_STATUS );
		if ( 'draft' === get_post_status( $id ) && in_array( $prev, array( 'publish', 'pending', 'private' ), true ) ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $prev,
				)
			);
			++$done;
		}
	}
	return $done;
}

/**
 * ¿Dokan manda su propio correo de «cuenta activada»? Solo Dokan Pro lo trae (`dokan_email_vendor_enable`, engancha
 * `dokan_vendor_enabled`, activo por defecto); Dokan Lite 5.0.1 no.
 *
 * @return bool
 */
function islabeya_seller_dokan_mails_enabled() {
	if ( ! function_exists( 'WC' ) || ! WC()->mailer() ) {
		return false;
	}
	foreach ( WC()->mailer()->get_emails() as $email ) {
		if ( 'dokan_email_vendor_enable' === $email->id ) {
			return $email->is_enabled();
		}
	}
	return false;
}

/**
 * Se activó una tienda (aprobación del administrador, reactivación o alta sin aprobación): limpia el estado, devuelve
 * los productos y, si estaba esperando, avisa a la persona solo cuando Dokan no manda su correo (sin Dokan Pro).
 *
 * @param int $user_id Vendedor.
 */
function islabeya_seller_on_enabled( $user_id ) {
	$state = (string) get_user_meta( $user_id, ISLABEYA_SELLER_STATE_META, true );
	delete_user_meta( $user_id, ISLABEYA_SELLER_STATE_META );
	islabeya_seller_restore_products( $user_id );
	islabeya_seller_flush();
	if ( '' !== $state && ! islabeya_seller_dokan_mails_enabled() ) {
		islabeya_seller_mail_user( $user_id, 'approved' );
	}
}
add_action( 'dokan_vendor_enabled', 'islabeya_seller_on_enabled', 20 );

/**
 * Deja de vender: la tienda se desactiva y los productos pasan a borrador. La persona sigue siendo `customer`.
 *
 * @param int $user_id Vendedor activo.
 * @return array{products:int}|WP_Error `open_orders` (con `count` en los datos) si tiene pedidos sin completar.
 */
function islabeya_stop_selling( $user_id ) {
	$user_id = (int) $user_id;
	if ( 'active' !== islabeya_seller_status( $user_id ) ) {
		return new WP_Error( 'not_active', __( 'Tu tienda no está activa.', 'temaislabeya' ) );
	}
	$open = islabeya_seller_open_orders( $user_id );
	if ( $open > 0 ) {
		return new WP_Error(
			'open_orders',
			__( 'Tienes pedidos sin completar.', 'temaislabeya' ),
			array( 'count' => $open )
		);
	}
	update_user_meta( $user_id, ISLABEYA_SELLER_STATE_META, 'stopped' );
	update_user_meta( $user_id, 'islabeya_seller_stopped_at', time() );
	islabeya_seller_set_selling( $user_id, false );
	$moved = islabeya_seller_unpublish_products( $user_id );
	$user  = get_userdata( $user_id );
	if ( ! in_array( 'customer', (array) $user->roles, true ) ) {
		$user->add_role( 'customer' ); // Quien se registró como vendedor también queda como comprador.
	}
	islabeya_seller_flush();
	islabeya_seller_mail_user( $user_id, 'stopped' );
	islabeya_seller_mail_admin( $user_id, 'stopped' );
	do_action( 'islabeya_seller_stopped', $user_id, $moved );
	return array( 'products' => $moved );
}

/**
 * Vuelve a vender: según la aprobación de Dokan, la tienda se activa y los productos se restauran, o queda en revisión
 * (los productos se restauran cuando el administrador la apruebe).
 *
 * @param int $user_id Vendedor que dejó de vender.
 * @return array{status:string}|WP_Error
 */
function islabeya_resume_selling( $user_id ) {
	$user_id = (int) $user_id;
	if ( 'stopped' !== islabeya_seller_status( $user_id ) ) {
		return new WP_Error( 'not_stopped', __( 'Tu tienda no está desactivada por ti.', 'temaislabeya' ) );
	}
	update_user_meta( $user_id, 'islabeya_seller_resumed_at', time() );
	if ( islabeya_seller_needs_approval() ) {
		update_user_meta( $user_id, ISLABEYA_SELLER_STATE_META, 'pending' );
		islabeya_seller_mail_admin( $user_id, 'resumed' );
		islabeya_seller_flush();
		return array( 'status' => 'pending' );
	}
	islabeya_seller_set_selling( $user_id, true ); // islabeya_seller_on_enabled() restaura los productos.
	return array( 'status' => 'active' );
}

/**
 * Correo sencillo con la plantilla de WooCommerce (o texto plano si no está). Sin datos personales en el cuerpo.
 *
 * @param string   $to      Destinatario.
 * @param string   $subject Asunto.
 * @param string   $heading Título.
 * @param string[] $lines   Párrafos.
 */
function islabeya_seller_mail( $to, $subject, $heading, $lines ) {
	if ( ! is_email( $to ) ) {
		return;
	}
	$subject = '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $subject;
	$html    = '';
	foreach ( $lines as $line ) {
		$html .= '<p>' . wp_kses_post( $line ) . '</p>';
	}
	if ( function_exists( 'WC' ) && WC()->mailer() ) {
		$mailer = WC()->mailer();
		$mailer->send( $to, $subject, $mailer->wrap_message( $heading, $html ) );
		return;
	}
	wp_mail( $to, $subject, wp_strip_all_tags( $html ) );
}

/**
 * Correo a la persona: solicitud recibida, tienda aprobada o baja.
 *
 * @param int    $user_id Usuario.
 * @param string $kind    requested|approved|stopped.
 */
function islabeya_seller_mail_user( $user_id, $kind ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}
	$hello = sprintf( /* translators: %s: nombre de la persona. */ __( 'Hola, %s.', 'temaislabeya' ), islabeya_user_first_name( $user ) );
	$texts = array(
		'requested' => array(
			__( 'Recibimos tu solicitud de tienda', 'temaislabeya' ),
			array(
				$hello,
				__( 'Recibimos tu solicitud para vender en IslaBeya. Un administrador la revisará y te avisaremos por correo cuando tu tienda esté activa.', 'temaislabeya' ),
				__( 'Mientras tanto puedes seguir comprando con tu cuenta como siempre.', 'temaislabeya' ),
			),
		),
		'approved'  => array(
			__( 'Tu tienda está activa', 'temaislabeya' ),
			array(
				$hello,
				__( 'Tu tienda ya está activa en IslaBeya. Entra a tu panel de vendedor para publicar tus productos.', 'temaislabeya' ),
				'<a href="' . esc_url( function_exists( 'dokan_get_navigation_url' ) ? dokan_get_navigation_url() : home_url( '/' ) ) . '">' . esc_html__( 'Ir a mi panel de vendedor', 'temaislabeya' ) . '</a>',
			),
		),
		'stopped'   => array(
			__( 'Dejaste de vender en IslaBeya', 'temaislabeya' ),
			array(
				$hello,
				__( 'Tu tienda quedó desactivada y tus productos pasaron a borrador. No hemos borrado nada. Tu cuenta y tus compras siguen igual.', 'temaislabeya' ),
				'<a href="' . esc_url( islabeya_seller_account_url() ) . '">' . esc_html__( 'Reactivar mi tienda cuando quieras', 'temaislabeya' ) . '</a>',
			),
		),
	);
	if ( isset( $texts[ $kind ] ) ) {
		islabeya_seller_mail( $user->user_email, $texts[ $kind ][0], $texts[ $kind ][0], $texts[ $kind ][1] );
	}
}

/**
 * Correo al administrador (sin correo ni teléfono de la persona): baja o petición de reactivación.
 *
 * @param int    $user_id Usuario.
 * @param string $kind    stopped|resumed.
 */
function islabeya_seller_mail_admin( $user_id, $kind ) {
	$info  = function_exists( 'dokan_get_store_info' ) ? dokan_get_store_info( $user_id ) : array();
	$name  = ! empty( $info['store_name'] ) ? $info['store_name'] : __( '(sin nombre)', 'temaislabeya' );
	$edit  = admin_url( 'user-edit.php?user_id=' . (int) $user_id );
	$title = 'resumed' === $kind ? __( 'Una tienda pide volver a vender', 'temaislabeya' ) : __( 'Una tienda dejó de vender', 'temaislabeya' );
	$what  = 'resumed' === $kind
		/* translators: %s: nombre de la tienda. */
		? __( 'La tienda «%s» pide volver a vender y espera tu aprobación. Sus productos siguen en borrador hasta entonces.', 'temaislabeya' )
		/* translators: %s: nombre de la tienda. */
		: __( 'La tienda «%s» dejó de vender por decisión de su dueño. Sus productos pasaron a borrador y no se borró nada.', 'temaislabeya' );
	islabeya_seller_mail(
		(string) get_option( 'admin_email' ),
		$title,
		$title,
		array(
			esc_html( sprintf( $what, $name ) ),
			'<a href="' . esc_url( $edit ) . '">' . esc_html__( 'Abrir el usuario en el administrador', 'temaislabeya' ) . '</a>',
		)
	);
}

/**
 * Dirección a la que vuelve una acción: la que envía el formulario (solo de este sitio) o la sección de Mi cuenta.
 *
 * @return string
 */
function islabeya_seller_back_url() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- se valida como redirección segura; el nonce se comprueba en cada manejador.
	$to = isset( $_POST['redirect_to'] ) && is_string( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
	return wp_validate_redirect( $to, islabeya_seller_account_url() );
}

/**
 * Endpoint `admin-post.php?action=islabeya_stop_selling` (POST): nonce, sesión, confirmación y estado. Siempre redirige.
 */
function islabeya_seller_handle_stop() {
	$back  = islabeya_seller_back_url();
	$nonce = isset( $_POST['islabeya_seller_nonce'] ) && is_string( $_POST['islabeya_seller_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['islabeya_seller_nonce'] ) ) : '';
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( islabeya_url( 'account' ) );
		exit;
	}
	$user_id = get_current_user_id();
	$fail    = '';
	if ( ! wp_verify_nonce( $nonce, 'islabeya_stop_selling' ) ) {
		$fail = 'expired';
	} elseif ( empty( $_POST['confirm'] ) || ! current_user_can( 'dokandar' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown, WordPress.Security.NonceVerification.Missing -- capacidad de Dokan; nonce verificado arriba.
		$fail = 'confirm';
	} elseif ( ! islabeya_seller_rate_hit( $user_id ) ) {
		$fail = 'rate';
	} else {
		$done = islabeya_stop_selling( $user_id );
		if ( is_wp_error( $done ) ) {
			$fail = 'open_orders' === $done->get_error_code() ? 'orders' : 'state';
		}
	}
	wp_safe_redirect( $fail ? add_query_arg( 'vender_error', $fail, $back ) : add_query_arg( 'guardado', 'baja', $back ) );
	exit;
}
add_action( 'admin_post_islabeya_stop_selling', 'islabeya_seller_handle_stop' );
add_action( 'admin_post_nopriv_islabeya_stop_selling', 'islabeya_seller_handle_stop' );

/**
 * Endpoint `admin-post.php?action=islabeya_resume_selling` (POST): reactivar la tienda. Siempre redirige.
 */
function islabeya_seller_handle_resume() {
	$back  = islabeya_seller_back_url();
	$nonce = isset( $_POST['islabeya_seller_nonce'] ) && is_string( $_POST['islabeya_seller_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['islabeya_seller_nonce'] ) ) : '';
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( islabeya_url( 'account' ) );
		exit;
	}
	$user_id = get_current_user_id();
	$fail    = '';
	$saved   = '';
	if ( ! wp_verify_nonce( $nonce, 'islabeya_resume_selling' ) ) {
		$fail = 'expired';
	} elseif ( ! islabeya_seller_rate_hit( $user_id ) ) {
		$fail = 'rate';
	} else {
		$done = islabeya_resume_selling( $user_id );
		if ( is_wp_error( $done ) ) {
			$fail = 'state';
		} else {
			$saved = 'active' === $done['status'] ? 'reactivada' : 'solicitud';
		}
	}
	wp_safe_redirect( $fail ? add_query_arg( 'vender_error', $fail, $back ) : add_query_arg( 'guardado', $saved, $back ) );
	exit;
}
add_action( 'admin_post_islabeya_resume_selling', 'islabeya_seller_handle_resume' );
add_action( 'admin_post_nopriv_islabeya_resume_selling', 'islabeya_seller_handle_resume' );

/**
 * Archivo del logo subido en el formulario: ruta temporal y error (texto de inc/avatar.php) si no sirve.
 *
 * @return array{tmp:string,error:string}
 */
function islabeya_seller_logo_file() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce verificado en el manejador; solo se leen el error y la ruta temporal.
	$file = isset( $_FILES['logo'] ) && is_array( $_FILES['logo'] ) ? $_FILES['logo'] : array();
	$err  = $file['error'] ?? UPLOAD_ERR_NO_FILE;
	$none = array(
		'tmp'   => '',
		'error' => '',
	);
	if ( UPLOAD_ERR_NO_FILE === $err ) {
		return $none;
	}
	$tmp = is_string( $file['tmp_name'] ?? null ) ? $file['tmp_name'] : '';
	if ( UPLOAD_ERR_OK !== $err || ! is_uploaded_file( $tmp ) ) {
		return array(
			'tmp'   => '',
			'error' => islabeya_image_error( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ? 'size' : 'process' )->get_error_message(),
		);
	}
	$mime = islabeya_image_check( $tmp );
	return is_wp_error( $mime )
		? array(
			'tmp'   => '',
			'error' => $mime->get_error_message(),
		)
		: array(
			'tmp'   => $tmp,
			'error' => '',
		);
}

/** Abrir la tienda desde Mi cuenta (POST a la sección con enctype multipart): mismas validaciones que el registro. */
function islabeya_seller_handle_convert() {
	$user_id = get_current_user_id();
	$values  = array(
		'shopname' => trim( sanitize_text_field( islabeya_auth_post( 'shopname' ) ) ),
		'phone'    => trim( sanitize_text_field( islabeya_auth_post( 'phone' ) ) ),
		'country'  => strtoupper( sanitize_text_field( islabeya_auth_post( 'phone_country' ) ) ),
		'terms'    => '' !== islabeya_auth_post( 'terms' ) ? '1' : '',
	);
	islabeya_auth_state( array( 'values' => $values ) );

	if ( ! wp_verify_nonce( islabeya_auth_post( 'islabeya_seller_nonce' ), 'islabeya_seller_convert' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}
	if ( 'none' !== islabeya_seller_status( $user_id ) ) {
		islabeya_auth_state(
			array(
				'alert' => array(
					'title' => 'No pudimos abrir tu tienda',
					'text'  => 'Tu cuenta no puede abrir una tienda desde aquí.',
				),
			)
		);
		return;
	}

	$errors = array();
	$name   = islabeya_store_name_error( $values['shopname'] );
	if ( '' !== $name ) {
		$errors['shopname'] = $name;
	}
	$e164 = '';
	if ( '' !== $values['phone'] ) {
		$e164 = islabeya_phone_e164( $values['country'], $values['phone'] );
		if ( '' === $e164 ) {
			$errors['phone'] = 'Escribe un teléfono válido con su prefijo.';
		}
	}
	$logo = islabeya_seller_logo_file();
	if ( '' !== $logo['error'] ) {
		$errors['logo'] = $logo['error'];
	}
	if ( '' === $values['terms'] ) {
		$errors['terms'] = 'Debes aceptar los términos y condiciones.';
	}
	if ( $errors ) {
		islabeya_account_fail( $errors, array( 'shopname' => 'el nombre de tu tienda' ), $values );
		return;
	}
	if ( ! islabeya_seller_rate_hit( $user_id ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_seller_rate_alert() ) );
		return;
	}

	$done = islabeya_become_seller(
		$user_id,
		array(
			'shopname' => $values['shopname'],
			'phone'    => $e164,
		)
	);
	if ( is_wp_error( $done ) ) {
		islabeya_auth_state(
			array(
				'alert' => array(
					'title' => 'No pudimos abrir tu tienda',
					'text'  => 'Revisa los datos e inténtalo de nuevo.',
				),
			)
		);
		return;
	}
	if ( '' !== $logo['tmp'] ) {
		islabeya_store_logo_upload( $user_id, $logo['tmp'] ); // Ya validado arriba.
	}
	if ( '' !== $e164 && '' === (string) get_user_meta( $user_id, 'billing_phone', true ) ) {
		update_user_meta( $user_id, 'billing_phone', $e164 ); // Como el registro; no pisa un teléfono ya guardado.
	}
	wp_safe_redirect( add_query_arg( 'guardado', 'active' === $done['status'] ? 'tienda' : 'solicitud', islabeya_seller_account_url() ) );
	exit;
}

/**
 * Alerta de «demasiados intentos».
 *
 * @return array{title:string,text:string}
 */
function islabeya_seller_rate_alert() {
	return array(
		'title' => 'Demasiados intentos',
		'text'  => 'Has hecho varios cambios seguidos. Vuelve a probar en un rato.',
	);
}

/** Reparte el POST de la sección (wp_loaded, antes que el de WooCommerce). */
function islabeya_seller_handle_post() {
	if ( 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) || ! is_user_logged_in() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- el manejador verifica su nonce.
	if ( isset( $_POST['islabeya_seller'] ) && 'convert' === $_POST['islabeya_seller'] ) {
		islabeya_seller_handle_convert();
	}
}
add_action( 'wp_loaded', 'islabeya_seller_handle_post', 10 );

/**
 * Aviso de error de las acciones (`?vender_error=`): título y texto; null si no hay.
 *
 * @return array{title:string,text:string}|null
 */
function islabeya_seller_error_alert() {
	$code  = isset( $_GET['vender_error'] ) && is_string( $_GET['vender_error'] ) ? sanitize_key( wp_unslash( $_GET['vender_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige un texto.
	$texts = array(
		'orders'  => array( 'No puedes dejar de vender todavía', 'Tienes pedidos sin completar. Complétalos o cancélalos primero.' ),
		'expired' => array( islabeya_auth_expired_alert()['title'], islabeya_auth_expired_alert()['text'] ),
		'confirm' => array( 'Falta confirmar', 'Confirma que quieres dejar de vender e inténtalo de nuevo.' ),
		'rate'    => array( islabeya_seller_rate_alert()['title'], islabeya_seller_rate_alert()['text'] ),
		'state'   => array( 'No pudimos hacer el cambio', 'El estado de tu tienda cambió. Revisa esta pantalla e inténtalo de nuevo.' ),
	);
	if ( ! isset( $texts[ $code ] ) ) {
		return null;
	}
	return array(
		'title' => $texts[ $code ][0],
		'text'  => $texts[ $code ][1],
		'code'  => $code,
	);
}

/**
 * Botón «Dejar de vender» con su diálogo de confirmación: el de Mi cuenta y el que puede mostrar el panel de Dokan.
 * Con pedidos sin completar muestra el motivo y el enlace a esos pedidos en lugar del botón. Sin JS, una casilla
 * de confirmación hace de diálogo (el servidor siempre la exige).
 *
 * @param array $args redirect: dirección a la que vuelve (por defecto la sección de Mi cuenta).
 */
function islabeya_seller_stop_button( $args = array() ) {
	$user_id = get_current_user_id();
	if ( 'active' !== islabeya_seller_status( $user_id ) ) {
		return;
	}
	$args = wp_parse_args( $args, array( 'redirect' => islabeya_seller_account_url() ) );
	$open = islabeya_seller_open_orders( $user_id );
	if ( $open > 0 ) {
		$orders = function_exists( 'dokan_get_navigation_url' ) ? dokan_get_navigation_url( 'orders' ) : '';
		?>
		<p class="islabeya-seller__blocked" role="note" id="islabeya-seller-blocked">
			<?php islabeya_icon( 'triangle-exclamation' ); ?>
			<span>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: número de pedidos. */
						_n( 'Tienes %d pedido sin completar. Podrás dejar de vender cuando se complete o se cancele.', 'Tienes %d pedidos sin completar. Podrás dejar de vender cuando se completen o se cancelen.', $open, 'temaislabeya' ),
						$open
					)
				);
				?>
				<?php if ( $orders ) : ?>
					<a class="islabeya-auth__link" href="<?php echo esc_url( $orders ); ?>"><?php esc_html_e( 'Ver esos pedidos', 'temaislabeya' ); ?></a>
				<?php endif; ?>
			</span>
		</p>
		<?php
		return;
	}
	islabeya_seller_enqueue_stop();
	?>
	<form class="islabeya-seller__stop" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-seller-stop>
		<label class="islabeya-auth__check" data-seller-stop-check>
			<input type="checkbox" name="confirm" value="1">
			<span><?php esc_html_e( 'Entiendo que mi tienda y mis productos dejarán de verse en IslaBeya.', 'temaislabeya' ); ?></span>
		</label>
		<input type="hidden" name="action" value="islabeya_stop_selling">
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $args['redirect'] ); ?>">
		<?php wp_nonce_field( 'islabeya_stop_selling', 'islabeya_seller_nonce' ); ?>
		<button type="submit" class="islabeya-btn islabeya-btn--danger"><?php esc_html_e( 'Dejar de vender', 'temaislabeya' ); ?></button>
	</form>
	<?php
}

/** Script y diálogo del botón «Dejar de vender» (una sola vez por página). */
function islabeya_seller_enqueue_stop() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	wp_enqueue_script(
		'islabeya-seller',
		get_template_directory_uri() . '/assets/js/seller.js',
		array( 'islabeya-core' ),
		islabeya_asset_version( 'assets/js/seller.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	add_action(
		'wp_footer',
		static function () {
			get_template_part(
				'template-parts/components/dialog',
				null,
				array(
					'id'        => 'islabeya-seller-stop-dialog',
					'icon'      => 'store',
					'icon_tone' => 'danger',
					'icon_size' => 36,
					'title'     => __( '¿Quieres dejar de vender?', 'temaislabeya' ),
					'text'      => __( 'Tu tienda y tus productos dejarán de verse en IslaBeya. Pasamos tus productos a borrador y no borramos nada. Podrás volver a vender cuando quieras. Tu cuenta y tus compras siguen igual.', 'temaislabeya' ),
					'actions'   => array(
						array(
							'label'   => __( 'Cancelar', 'temaislabeya' ),
							'variant' => 'secondary',
						),
						array(
							'label'   => __( 'Dejar de vender', 'temaislabeya' ),
							'variant' => 'danger',
							'value'   => 'confirm',
						),
					),
				)
			);
		},
		6
	);
}

/** Hojas y scripts de la sección de tienda de Mi cuenta. */
function islabeya_enqueue_seller_account() {
	if ( ! islabeya_is_account_area() || ISLABEYA_SELLER_ENDPOINT !== islabeya_account_view() ) {
		return;
	}
	wp_enqueue_style( 'islabeya-account-seller', get_template_directory_uri() . '/assets/css/account-seller.css', array( 'islabeya-account' ), islabeya_asset_version( 'assets/css/account-seller.css' ) );
	if ( 'none' === islabeya_seller_status( get_current_user_id() ) ) {
		islabeya_enqueue_phone_prefix();
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_seller_account', 21 );

/**
 * Estado de la tienda en el panel de Dokan (en revisión, dejó de vender o desactivada) con el enlace a Mi cuenta. La
 * tienda activa no lleva aviso. El panel de Dokan trae además su propio aviso de «cuenta no habilitada».
 */
function islabeya_seller_panel_notice() {
	$status = islabeya_seller_status( get_current_user_id() );
	if ( ! in_array( $status, array( 'pending', 'stopped', 'disabled' ), true ) ) {
		return;
	}
	$info = islabeya_seller_status_info( $status );
	?>
	<div class="islabeya-seller-note islabeya-seller-note--<?php echo esc_attr( $info['tone'] ); ?>" role="status">
		<strong><?php echo esc_html( $info['label'] ); ?></strong>
		<span><?php echo esc_html( $info['text'] ); ?></span>
		<a href="<?php echo esc_url( islabeya_seller_account_url() ); ?>"><?php esc_html_e( 'Ver el estado en Mi cuenta', 'temaislabeya' ); ?></a>
	</div>
	<?php
}
add_action( 'dokan_dashboard_content_inside_before', 'islabeya_seller_panel_notice', 5 );

/** Hoja del aviso de estado en el panel (solo si hay aviso). */
function islabeya_enqueue_seller_panel_notice() {
	if ( function_exists( 'islabeya_is_dokan_panel' ) && islabeya_is_dokan_panel() && in_array( islabeya_seller_status( get_current_user_id() ), array( 'pending', 'stopped', 'disabled' ), true ) ) {
		wp_enqueue_style( 'islabeya-account-seller', get_template_directory_uri() . '/assets/css/account-seller.css', array(), islabeya_asset_version( 'assets/css/account-seller.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_seller_panel_notice', 110 );
