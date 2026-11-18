<?php
/**
 * Icono y subtítulo de las categorías de producto (metas islabeya_cat_icon e islabeya_cat_subtitle).
 * Los usan el menú de categorías, la fila de la portada y los filtros.
 *
 * @see RF-206.CA1, ACLARAR-99; catálogo de datos de la spec 001
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Campos en "Añadir categoría".
 */
function islabeya_category_meta_add_fields() {
	islabeya_category_meta_fields( '', '', false );
}
add_action( 'product_cat_add_form_fields', 'islabeya_category_meta_add_fields' );

/**
 * Campos en "Editar categoría".
 *
 * @param WP_Term $term Categoría.
 */
function islabeya_category_meta_edit_fields( $term ) {
	islabeya_category_meta_fields(
		(string) get_term_meta( $term->term_id, 'islabeya_cat_icon', true ),
		(string) get_term_meta( $term->term_id, 'islabeya_cat_subtitle', true ),
		true
	);
}
add_action( 'product_cat_edit_form_fields', 'islabeya_category_meta_edit_fields' );

/**
 * Pinta los dos campos con el marcado de la pantalla (tabla en edición, div al añadir).
 *
 * @param string $icon     Icono guardado.
 * @param string $subtitle Subtítulo guardado.
 * @param bool   $is_edit  Pantalla de edición.
 */
function islabeya_category_meta_fields( $icon, $subtitle, $is_edit ) {
	$select = '<select name="islabeya_cat_icon" id="islabeya_cat_icon"><option value="">' . esc_html__( 'Caja (por defecto)', 'temaislabeya' ) . '</option>';
	foreach ( islabeya_category_icons() as $key => $label ) {
		$select .= '<option value="' . esc_attr( $key ) . '"' . selected( $icon, $key, false ) . '>' . esc_html( $label ) . '</option>';
	}
	$select .= '</select>';
	$input   = '<input type="text" name="islabeya_cat_subtitle" id="islabeya_cat_subtitle" maxlength="60" value="' . esc_attr( $subtitle ) . '">';
	$help    = '<p class="description">' . esc_html__( 'Se muestra bajo el nombre en el menú de categorías. Máximo 60 caracteres.', 'temaislabeya' ) . '</p>';

	if ( $is_edit ) {
		printf( '<tr class="form-field"><th scope="row"><label for="islabeya_cat_icon">%s</label></th><td>%s</td></tr>', esc_html__( 'Icono', 'temaislabeya' ), $select ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado al construirlo.
		printf( '<tr class="form-field"><th scope="row"><label for="islabeya_cat_subtitle">%s</label></th><td>%s%s</td></tr>', esc_html__( 'Subtítulo', 'temaislabeya' ), $input, $help ); // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	printf( '<div class="form-field"><label for="islabeya_cat_icon">%s</label>%s</div>', esc_html__( 'Icono', 'temaislabeya' ), $select ); // phpcs:ignore WordPress.Security.EscapeOutput
	printf( '<div class="form-field"><label for="islabeya_cat_subtitle">%s</label>%s%s</div>', esc_html__( 'Subtítulo', 'temaislabeya' ), $input, $help ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Guarda los metadatos. WordPress ya comprobó el nonce del formulario de términos;
 * aquí se comprueba la capacidad y se sanea cada valor (Art. VIII).
 *
 * @param int $term_id Categoría.
 */
function islabeya_category_meta_save( $term_id ) {
	if ( ! current_user_can( 'manage_product_terms' ) || ! isset( $_POST['islabeya_cat_icon'], $_POST['islabeya_cat_subtitle'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verificado por edit-tags.php / admin-ajax add-tag.
		return;
	}
	$icon     = sanitize_key( wp_unslash( $_POST['islabeya_cat_icon'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$subtitle = mb_substr( sanitize_text_field( wp_unslash( $_POST['islabeya_cat_subtitle'] ) ), 0, 60 ); // phpcs:ignore WordPress.Security.NonceVerification

	if ( isset( islabeya_category_icons()[ $icon ] ) ) {
		update_term_meta( $term_id, 'islabeya_cat_icon', $icon );
	} else {
		delete_term_meta( $term_id, 'islabeya_cat_icon' );
	}
	if ( '' !== $subtitle ) {
		update_term_meta( $term_id, 'islabeya_cat_subtitle', $subtitle );
	} else {
		delete_term_meta( $term_id, 'islabeya_cat_subtitle' );
	}
}
add_action( 'created_product_cat', 'islabeya_category_meta_save' );
add_action( 'edited_product_cat', 'islabeya_category_meta_save' );
