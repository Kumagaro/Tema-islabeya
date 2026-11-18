<?php
/**
 * "Tipo de tienda" del vendedor (meta de usuario islabeya_store_type, máximo 40 caracteres).
 * Es la primera parte del subtítulo de la tienda en el menú "Tiendas" ("Combos y despensa · Villa Clara").
 * Lo edita el vendedor en los ajustes de su tienda (Dokan) y el administrador en el perfil del usuario.
 *
 * @see RF-201, ACLARAR-121 (opción b, decisión del aprobador del 2026-11-18)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_STORE_TYPE_MAX = 40;

/**
 * Tipo de tienda de un vendedor.
 *
 * @param int $user_id Vendedor.
 * @return string
 */
function islabeya_store_type( $user_id ) {
	return (string) get_user_meta( $user_id, 'islabeya_store_type', true );
}

/**
 * Guarda el tipo de tienda saneado (vacío = se borra) y renueva la lista de tiendas cacheada.
 *
 * @param int    $user_id Vendedor.
 * @param string $value   Valor recibido.
 */
function islabeya_save_store_type( $user_id, $value ) {
	$value = mb_substr( sanitize_text_field( $value ), 0, ISLABEYA_STORE_TYPE_MAX );
	if ( '' === $value ) {
		delete_user_meta( $user_id, 'islabeya_store_type' );
	} else {
		update_user_meta( $user_id, 'islabeya_store_type', $value );
	}
	islabeya_flush_header_stores();
}

/**
 * Campo en los ajustes de la tienda del panel del vendedor, tras el nombre de la tienda.
 *
 * @param WP_User $current_user Vendedor.
 */
function islabeya_store_type_dashboard_field( $current_user ) {
	?>
	<div class="dokan-form-group">
		<label class="dokan-w3 dokan-control-label" for="islabeya_store_type"><?php esc_html_e( 'Tipo de tienda', 'temaislabeya' ); ?></label>
		<div class="dokan-w5 dokan-text-left">
			<input id="islabeya_store_type" name="islabeya_store_type" type="text" class="dokan-form-control" maxlength="<?php echo (int) ISLABEYA_STORE_TYPE_MAX; ?>" value="<?php echo esc_attr( islabeya_store_type( $current_user->ID ) ); ?>" placeholder="<?php esc_attr_e( 'Por ejemplo: Combos y despensa', 'temaislabeya' ); ?>">
			<p class="help-block"><?php esc_html_e( 'Se muestra bajo el nombre de la tienda en el menú "Tiendas", junto a la ciudad.', 'temaislabeya' ); ?></p>
		</div>
	</div>
	<?php
}
add_action( 'dokan_settings_after_store_name', 'islabeya_store_type_dashboard_field' );

/**
 * Guarda el campo del panel. Dokan ya verificó el nonce de los ajustes de la tienda.
 *
 * @param int $store_id Vendedor.
 */
function islabeya_store_type_dashboard_save( $store_id ) {
	if ( ! isset( $_POST['islabeya_store_type'] ) || ( get_current_user_id() !== (int) $store_id && ! current_user_can( 'manage_woocommerce' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificado por Dokan antes de dokan_store_profile_saved.
		return;
	}
	islabeya_save_store_type( (int) $store_id, wp_unslash( $_POST['islabeya_store_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea en islabeya_save_store_type().
}
add_action( 'dokan_store_profile_saved', 'islabeya_store_type_dashboard_save' );

/**
 * Campo en el perfil del usuario (administrador), en el bloque de Dokan.
 *
 * @param WP_User $user Vendedor.
 */
function islabeya_store_type_admin_field( $user ) {
	?>
	<tr>
		<th><label for="islabeya_store_type"><?php esc_html_e( 'Tipo de tienda', 'temaislabeya' ); ?></label></th>
		<td>
			<input id="islabeya_store_type" name="islabeya_store_type" type="text" class="regular-text" maxlength="<?php echo (int) ISLABEYA_STORE_TYPE_MAX; ?>" value="<?php echo esc_attr( islabeya_store_type( $user->ID ) ); ?>">
			<p class="description"><?php esc_html_e( 'Se muestra bajo el nombre de la tienda en el menú "Tiendas", junto a la ciudad.', 'temaislabeya' ); ?></p>
		</td>
	</tr>
	<?php
}
add_action( 'dokan_seller_meta_fields', 'islabeya_store_type_admin_field' );

/**
 * Guarda el campo del perfil. WordPress ya verificó el nonce de la edición del usuario.
 *
 * @param int $user_id Vendedor.
 */
function islabeya_store_type_admin_save( $user_id ) {
	if ( ! isset( $_POST['islabeya_store_type'] ) || ! current_user_can( 'edit_user', $user_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificado por WordPress (update-user_).
		return;
	}
	islabeya_save_store_type( (int) $user_id, wp_unslash( $_POST['islabeya_store_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea en islabeya_save_store_type().
}
add_action( 'dokan_process_seller_meta_fields', 'islabeya_store_type_admin_save' );
