<?php
/**
 * Autocomprobación de comprador -> vendedor -> comprador (WP-V, inc/seller-conversion.php): abrir tienda con y sin
 * aprobación, estado, bloqueo con pedidos abiertos, productos a borrador y su restauración, reactivar, enlaces,
 * listados y cachés. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/seller-conversion.php
 * Crea usuarios, productos y una fila de pedido temporales, cambia el ajuste de aprobación de Dokan y lo restaura.
 *
 * @package IslaBeya
 */

require_once ABSPATH . 'wp-admin/includes/user.php';

global $wpdb;

$islabeya_fail   = array();
$islabeya_n      = 0;
$islabeya_chk    = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};
$islabeya_sfx    = strtolower( wp_generate_password( 6, false, false ) );
$islabeya_users  = array();
$islabeya_prods  = array();
$islabeya_orders = array();
$islabeya_opt    = get_option( 'dokan_selling', null );
$islabeya_mails  = array();
add_filter(
	'pre_wp_mail',
	static function ( $null, $atts ) use ( &$islabeya_mails ) {
		$islabeya_mails[] = implode( ',', (array) $atts['to'] ) . '|' . $atts['subject'];
		return true; // No se envía nada.
	},
	10,
	2
);
WC()->mailer(); // Registra los correos de Dokan Pro (si está) antes de activar tiendas.
$islabeya_dokan = islabeya_seller_dokan_mails_enabled(); // Dokan Pro manda «cuenta activada»; Lite no.

// Correos que recibió esta persona (a su dirección).
$islabeya_to = static function ( $id ) use ( &$islabeya_mails ) {
	return array_values( preg_grep( '/^' . preg_quote( get_userdata( $id )->user_email, '/' ) . '\|/', $islabeya_mails ) );
};

$islabeya_created = 0;
add_action(
	'dokan_new_seller_created',
	static function () use ( &$islabeya_created ) {
		++$islabeya_created;
	}
);

$islabeya_user   = static function ( $n ) use ( &$islabeya_users, $islabeya_sfx ) {
	$id               = wp_insert_user(
		array(
			'user_login' => 'wpv-' . $islabeya_sfx . '-' . $n,
			'user_pass'  => wp_generate_password(),
			'user_email' => 'wpv-' . $islabeya_sfx . $n . '@example.test',
			'role'       => 'customer',
		)
	);
	$islabeya_users[] = $id;
	return $id;
};
$islabeya_prod   = static function ( $author, $status ) use ( &$islabeya_prods ) {
	$id = wp_insert_post(
		array(
			'post_type'   => 'product',
			'post_title'  => 'WPV prueba',
			'post_status' => $status,
			'post_author' => $author,
		)
	);
	update_post_meta( $id, '_stock_status', 'instock' );
	$islabeya_prods[] = $id;
	return $id;
};
$islabeya_policy = static function ( $value ) {
	$all                              = (array) get_option( 'dokan_selling', array() );
	$all['new_seller_enable_selling'] = $value;
	update_option( 'dokan_selling', $all );
};
$islabeya_names  = static function ( $id ) {
	return array_map(
		static function ( $s ) {
			return $s['name'];
		},
		islabeya_header_stores()
	);
};

// Estados sin tienda.
$islabeya_chk( 'sin sesión: na', 'na' === islabeya_seller_status( 0 ) );
$islabeya_chk( 'administrador: na', 'na' === islabeya_seller_status( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
$islabeya_a = $islabeya_user( 'a' );
$islabeya_chk( 'comprador: none', 'none' === islabeya_seller_status( $islabeya_a ) );
$islabeya_chk( 'ruta de «Vender» sin sesión es el registro', false !== strpos( islabeya_sell_url(), 'tipo=vendedor' ) );
wp_set_current_user( $islabeya_a );
$islabeya_chk( 'comprador: sin enlace Mi tienda', null === islabeya_seller_link() );
$islabeya_chk( 'comprador: «Vender» va a Mi cuenta', islabeya_seller_account_url() === islabeya_seller_sell_url() );
$islabeya_chk( 'comprador: pestaña Vender', 'Vender en IslaBeya' === islabeya_seller_tab()['label'] && isset( islabeya_account_tabs()[ ISLABEYA_SELLER_ENDPOINT ] ) );
$islabeya_chk( 'nombre de tienda: vacío y largo', '' !== islabeya_store_name_error( '' ) && '' !== islabeya_store_name_error( str_repeat( 'x', 61 ) ) && '' === islabeya_store_name_error( 'Mi tienda' ) );
$islabeya_chk( 'estados abiertos: sin completado ni cancelado', ! in_array( 'wc-completed', islabeya_seller_open_statuses(), true ) && in_array( 'wc-processing', islabeya_seller_open_statuses(), true ) );

// 1) Sin aprobación: activa al instante.
$islabeya_policy( 'automatically' );
$islabeya_chk( 'política automática', ! islabeya_seller_needs_approval() );
$islabeya_chk( 'estado no cambia al fallar el nombre', is_wp_error( islabeya_become_seller( $islabeya_a, array( 'shopname' => '' ) ) ) && 'none' === islabeya_seller_status( $islabeya_a ) );
set_transient( 'islabeya_counts_stores', array( 'viejo' ), HOUR_IN_SECONDS );
$islabeya_before = $islabeya_created;
$islabeya_mails  = array();
$islabeya_r      = islabeya_become_seller(
	$islabeya_a,
	array(
		'shopname' => 'Café Ñandú ' . $islabeya_sfx,
		'phone'    => '+5351234567',
	)
);
$islabeya_chk( 'abrir tienda: activa', is_array( $islabeya_r ) && 'active' === $islabeya_r['status'] && 'active' === islabeya_seller_status( $islabeya_a ) );
$islabeya_u = get_userdata( $islabeya_a );
$islabeya_chk( 'conserva customer y añade seller', in_array( 'customer', $islabeya_u->roles, true ) && in_array( 'seller', $islabeya_u->roles, true ) );
$islabeya_chk( 'dirección única y automática', 'cafe-nandu-' . $islabeya_sfx === $islabeya_u->user_nicename );
$islabeya_set = get_user_meta( $islabeya_a, 'dokan_profile_settings', true );
$islabeya_chk( 'perfil de tienda como el registro', 'Café Ñandú ' . $islabeya_sfx === $islabeya_set['store_name'] && '+5351234567' === $islabeya_set['phone'] && isset( $islabeya_set['profile_completion']['progress_vals'] ) );
$islabeya_chk( 'dokan_enable_selling yes y sin estado', 'yes' === get_user_meta( $islabeya_a, 'dokan_enable_selling', true ) && '' === get_user_meta( $islabeya_a, ISLABEYA_SELLER_STATE_META, true ) );
$islabeya_chk( 'aviso de Dokan al administrador (dokan_new_seller_created)', $islabeya_created === $islabeya_before + 1 );
$islabeya_chk( 'caché de tiendas invalidada', false === get_transient( 'islabeya_counts_stores' ) );
$islabeya_chk( 'activación automática: solo el correo de Dokan (Pro), nunca el del tema', count( $islabeya_to( $islabeya_a ) ) === ( $islabeya_dokan ? 1 : 0 ) && ! preg_grep( '/Tu tienda está activa/', $islabeya_mails ) );
wp_set_current_user( 0 );
wp_set_current_user( $islabeya_a ); // Recarga los roles del usuario con sesión.
$islabeya_chk( 'islabeya_is_seller y enlace Mi tienda', islabeya_is_seller( $islabeya_a ) && 'active' === ( islabeya_seller_link()['status'] ?? '' ) && 'Mi tienda' === islabeya_seller_link()['label'] );
$islabeya_chk( 'abrir dos veces: error', is_wp_error( islabeya_become_seller( $islabeya_a, array( 'shopname' => 'Otra' ) ) ) );
$islabeya_chk( 'seller activo no puede reactivar', is_wp_error( islabeya_resume_selling( $islabeya_a ) ) );

// 2) Productos, listado y baja bloqueada por pedidos abiertos.
$islabeya_p1 = $islabeya_prod( $islabeya_a, 'publish' );
$islabeya_p2 = $islabeya_prod( $islabeya_a, 'pending' );
$islabeya_p3 = $islabeya_prod( $islabeya_a, 'draft' );
delete_transient( 'islabeya_counts_stores' );
$islabeya_chk( 'la tienda sale en el listado', in_array( 'Café Ñandú ' . $islabeya_sfx, $islabeya_names( $islabeya_a ), true ) );
$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prefix . 'dokan_orders',
	array(
		'order_id'     => 990000000 + wp_rand( 1, 99999 ),
		'seller_id'    => $islabeya_a,
		'order_total'  => 1,
		'net_amount'   => 1,
		'order_status' => 'wc-processing',
	)
);
$islabeya_orders[] = $wpdb->insert_id;
$islabeya_chk( 'pedidos abiertos: 1', 1 === islabeya_seller_open_orders( $islabeya_a ) );
$islabeya_r = islabeya_stop_selling( $islabeya_a );
$islabeya_chk( 'bloquea la baja con pedidos abiertos', is_wp_error( $islabeya_r ) && 'open_orders' === $islabeya_r->get_error_code() && 1 === $islabeya_r->get_error_data()['count'] );
$islabeya_chk( 'bloqueo: tienda y productos intactos', 'active' === islabeya_seller_status( $islabeya_a ) && 'publish' === get_post_status( $islabeya_p1 ) );
$wpdb->update( $wpdb->prefix . 'dokan_orders', array( 'order_status' => 'wc-completed' ), array( 'id' => $islabeya_orders[0] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$islabeya_chk( 'pedido completado ya no bloquea', 0 === islabeya_seller_open_orders( $islabeya_a ) );

// 3) Dejar de vender.
$islabeya_mails = array();
$islabeya_r     = islabeya_stop_selling( $islabeya_a );
$islabeya_chk( 'baja: 2 productos movidos', is_array( $islabeya_r ) && 2 === $islabeya_r['products'] );
$islabeya_chk( 'baja: estado stopped y dokan_enable_selling no', 'stopped' === islabeya_seller_status( $islabeya_a ) && 'no' === get_user_meta( $islabeya_a, 'dokan_enable_selling', true ) );
$islabeya_chk( 'baja: productos a borrador con su estado anterior', 'draft' === get_post_status( $islabeya_p1 ) && 'publish' === get_post_meta( $islabeya_p1, ISLABEYA_SELLER_PREV_STATUS, true ) && 'draft' === get_post_status( $islabeya_p2 ) && 'pending' === get_post_meta( $islabeya_p2, ISLABEYA_SELLER_PREV_STATUS, true ) );
$islabeya_chk( 'baja: el borrador previo no se toca', 'draft' === get_post_status( $islabeya_p3 ) && '' === get_post_meta( $islabeya_p3, ISLABEYA_SELLER_PREV_STATUS, true ) );
$islabeya_chk( 'baja: no borra productos', 3 === count( get_posts( array( 'post_type' => 'product', 'author' => $islabeya_a, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1 ) ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
$islabeya_u = get_userdata( $islabeya_a );
$islabeya_chk( 'baja: conserva customer y el rol seller', in_array( 'customer', $islabeya_u->roles, true ) && in_array( 'seller', $islabeya_u->roles, true ) );
$islabeya_chk( 'baja: fecha registrada', (int) get_user_meta( $islabeya_a, 'islabeya_seller_stopped_at', true ) > 0 );
$islabeya_chk( 'baja: datos de tienda se conservan', get_user_meta( $islabeya_a, 'dokan_profile_settings', true )['store_name'] === 'Café Ñandú ' . $islabeya_sfx ); // phpcs:ignore WordPress.PHP.YodaConditions
$islabeya_chk( 'baja: ya no es vendedor en el tema y sin enlace Mi tienda', ! islabeya_is_seller( $islabeya_a ) && null === islabeya_seller_link() );
$islabeya_chk( 'baja: «Vender» va a Mi cuenta y la pestaña dice Reactivar', islabeya_seller_account_url() === islabeya_seller_sell_url() && 'Reactivar mi tienda' === islabeya_seller_tab()['label'] );
$islabeya_chk( 'baja: sale del listado y de la caché', ! in_array( 'Café Ñandú ' . $islabeya_sfx, $islabeya_names( $islabeya_a ), true ) );
$islabeya_chk( 'baja: correos al usuario y al administrador', 2 === count( $islabeya_mails ) );
$islabeya_chk( 'baja dos veces: error', is_wp_error( islabeya_stop_selling( $islabeya_a ) ) );

// 4) Volver a vender sin aprobación.
$islabeya_mails = array();
$islabeya_r     = islabeya_resume_selling( $islabeya_a );
$islabeya_chk( 'reactivar: activa al instante', is_array( $islabeya_r ) && 'active' === $islabeya_r['status'] && 'active' === islabeya_seller_status( $islabeya_a ) );
$islabeya_chk( 'reactivar: productos restaurados y sin marca', 'publish' === get_post_status( $islabeya_p1 ) && 'pending' === get_post_status( $islabeya_p2 ) && 'draft' === get_post_status( $islabeya_p3 ) && '' === get_post_meta( $islabeya_p1, ISLABEYA_SELLER_PREV_STATUS, true ) );
$islabeya_chk( 'reactivar: vuelve al listado', in_array( 'Café Ñandú ' . $islabeya_sfx, $islabeya_names( $islabeya_a ), true ) );
$islabeya_chk( 'reactivar sin aprobación: un solo correo a la persona, del tema solo sin Dokan Pro', 1 === count( $islabeya_to( $islabeya_a ) ) && 1 === count( $islabeya_mails ) && ( $islabeya_dokan xor (bool) preg_grep( '/Tu tienda está activa/', $islabeya_mails ) ) );
$islabeya_chk( 'reactivar: estado limpio', '' === get_user_meta( $islabeya_a, ISLABEYA_SELLER_STATE_META, true ) );

// 5) Con aprobación del administrador.
$islabeya_policy( 'manually' );
$islabeya_chk( 'política manual', islabeya_seller_needs_approval() );
$islabeya_b     = $islabeya_user( 'b' );
$islabeya_mails = array();
$islabeya_r     = islabeya_become_seller( $islabeya_b, array( 'shopname' => 'Tienda Revisión ' . $islabeya_sfx ) );
$islabeya_chk( 'abrir con aprobación: pending', is_array( $islabeya_r ) && 'pending' === $islabeya_r['status'] && 'pending' === islabeya_seller_status( $islabeya_b ) );
$islabeya_chk( 'pending: dokan_enable_selling no', 'no' === get_user_meta( $islabeya_b, 'dokan_enable_selling', true ) && ! dokan_is_seller_enabled( $islabeya_b ) );
$islabeya_chk( 'pending: conserva customer', in_array( 'customer', get_userdata( $islabeya_b )->roles, true ) );
$islabeya_chk( 'pending: correo de solicitud al usuario (y el de Dokan al administrador)', 2 === count( $islabeya_mails ) && 1 === count( preg_grep( '/Recibimos tu solicitud/', $islabeya_mails ) ) );
wp_set_current_user( 0 );
wp_set_current_user( $islabeya_b );
$islabeya_chk( 'pending: enlace «Mi tienda (en revisión)» a Mi cuenta', 'Mi tienda (en revisión)' === islabeya_seller_link()['label'] && islabeya_seller_account_url() === islabeya_seller_link()['url'] );
$islabeya_chk( 'pending: pestaña «Solicitud de tienda»', 'Solicitud de tienda' === islabeya_seller_tab()['label'] );
$islabeya_chk( 'pending: no puede dejar de vender ni reactivar', is_wp_error( islabeya_stop_selling( $islabeya_b ) ) && is_wp_error( islabeya_resume_selling( $islabeya_b ) ) );
$islabeya_pb = $islabeya_prod( $islabeya_b, 'draft' );
delete_transient( 'islabeya_counts_stores' );
$islabeya_chk( 'pending: no sale en el listado', ! in_array( 'Tienda Revisión ' . $islabeya_sfx, $islabeya_names( $islabeya_b ), true ) );
$islabeya_chk( 'pending: la fecha de solicitud queda registrada', (int) get_user_meta( $islabeya_b, 'islabeya_seller_requested_at', true ) > 0 );

// El administrador aprueba (Dokan: make_active; aquí su gancho, sin la cola en segundo plano).
$islabeya_mails = array();
islabeya_seller_set_selling( $islabeya_b, true );
$islabeya_chk( 'aprobada: activa y sin estado', 'active' === islabeya_seller_status( $islabeya_b ) && '' === get_user_meta( $islabeya_b, ISLABEYA_SELLER_STATE_META, true ) );
$islabeya_chk( 'aprobación manual: un solo correo a la persona, del tema solo sin Dokan Pro', 1 === count( $islabeya_to( $islabeya_b ) ) && 1 === count( $islabeya_mails ) && ( $islabeya_dokan xor (bool) preg_grep( '/Tu tienda está activa/', $islabeya_mails ) ) );

// Baja y reactivación con aprobación: los productos esperan a que se apruebe.
$islabeya_pb2 = $islabeya_prod( $islabeya_b, 'publish' );
$islabeya_chk( 'baja con aprobación manual', is_array( islabeya_stop_selling( $islabeya_b ) ) && 'draft' === get_post_status( $islabeya_pb2 ) );
$islabeya_mails = array();
$islabeya_r     = islabeya_resume_selling( $islabeya_b );
$islabeya_chk( 'reactivar con aprobación: pending', is_array( $islabeya_r ) && 'pending' === $islabeya_r['status'] && 'pending' === islabeya_seller_status( $islabeya_b ) );
$islabeya_chk( 'reactivar con aprobación: productos siguen en borrador', 'draft' === get_post_status( $islabeya_pb2 ) );
$islabeya_chk( 'pedir reactivar: cero correos a la persona, uno al administrador', 0 === count( $islabeya_to( $islabeya_b ) ) && 1 === count( $islabeya_mails ) && 0 === strpos( $islabeya_mails[0], get_option( 'admin_email' ) . '|' ) );
$islabeya_mails = array();
islabeya_seller_set_selling( $islabeya_b, true );
$islabeya_chk( 'aprobar la reactivación restaura los productos', 'publish' === get_post_status( $islabeya_pb2 ) && 'active' === islabeya_seller_status( $islabeya_b ) );
$islabeya_chk( 'reactivación aprobada: un solo correo a la persona', 1 === count( $islabeya_to( $islabeya_b ) ) && 1 === count( $islabeya_mails ) );

// Sin el correo de Dokan (Lite, o Pro con ese correo apagado): el del tema sale una vez.
add_filter( 'woocommerce_email_enabled_dokan_email_vendor_enable', '__return_false' );
$islabeya_chk( 'sin correo de Dokan: se detecta', ! islabeya_seller_dokan_mails_enabled() );
update_user_meta( $islabeya_b, ISLABEYA_SELLER_STATE_META, 'pending' );
update_user_meta( $islabeya_b, 'dokan_enable_selling', 'no' );
$islabeya_mails = array();
islabeya_seller_set_selling( $islabeya_b, true );
$islabeya_chk( 'sin correo de Dokan: el del tema sale una vez', 1 === count( $islabeya_mails ) && 1 === count( preg_grep( '/^wpv-.*\|\[.*\] Tu tienda está activa/', $islabeya_mails ) ) );
remove_filter( 'woocommerce_email_enabled_dokan_email_vendor_enable', '__return_false' );

// Desactivada por el administrador (sin estado de la persona): rechazada.
update_user_meta( $islabeya_b, 'dokan_enable_selling', 'no' );
$islabeya_chk( 'desactivada por el administrador: disabled y sin reactivar', 'disabled' === islabeya_seller_status( $islabeya_b ) && is_wp_error( islabeya_resume_selling( $islabeya_b ) ) );
$islabeya_chk( 'disabled: enlace «Mi tienda (desactivada)»', 'Mi tienda (desactivada)' === islabeya_seller_link()['label'] );
update_user_meta( $islabeya_b, 'dokan_enable_selling', 'yes' );

// Registro de vendedor con aprobación: queda pending por el gancho de Dokan.
$islabeya_c = $islabeya_user( 'c' );
get_userdata( $islabeya_c )->set_role( 'seller' );
update_user_meta( $islabeya_c, 'dokan_enable_selling', 'no' );
do_action( 'dokan_new_seller_created', $islabeya_c, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de Dokan.
$islabeya_chk( 'registro de vendedor sin aprobar: pending', 'pending' === islabeya_seller_status( $islabeya_c ) );

// Estado stopped de un seller registrado sin customer: vuelve a ser comprador.
update_user_meta( $islabeya_c, 'dokan_enable_selling', 'yes' );
delete_user_meta( $islabeya_c, ISLABEYA_SELLER_STATE_META );
$islabeya_r = islabeya_stop_selling( $islabeya_c );
$islabeya_chk( 'seller sin customer: la baja añade customer', is_array( $islabeya_r ) && in_array( 'customer', get_userdata( $islabeya_c )->roles, true ) );

// Seguridad de las funciones públicas.
$islabeya_chk( 'nonce de baja ausente: el endpoint no actúa', 'active' === islabeya_seller_status( $islabeya_b ) && ! isset( $_POST['islabeya_seller_nonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

// Limpieza.
wp_set_current_user( 0 );
foreach ( $islabeya_orders as $islabeya_o ) {
	$wpdb->delete( $wpdb->prefix . 'dokan_orders', array( 'id' => $islabeya_o ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
foreach ( $islabeya_prods as $islabeya_pid ) {
	wp_delete_post( $islabeya_pid, true );
}
foreach ( $islabeya_users as $islabeya_uid ) {
	wp_delete_user( $islabeya_uid );
	delete_transient( 'islabeya_sellrate_' . $islabeya_uid );
}
if ( null === $islabeya_opt ) {
	delete_option( 'dokan_selling' );
} else {
	update_option( 'dokan_selling', $islabeya_opt );
}
delete_transient( 'islabeya_counts_stores' );

if ( $islabeya_fail ) {
	echo 'FALLAN ' . count( $islabeya_fail ) . ' de ' . (int) $islabeya_n . ': ' . implode( ' | ', $islabeya_fail ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit( 1 );
}
echo 'OK: ' . (int) $islabeya_n . " comprobaciones de comprador -> vendedor -> comprador\n"; // phpcs:ignore WordPress.Security.EscapeOutput
