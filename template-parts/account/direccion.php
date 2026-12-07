<?php
/**
 * Dirección de entrega (REF: «Dirección de entrega»; RF-220): provincia y municipio del catálogo (como el checkout,
 * T045), dirección y referencias. Sin carnet ni número de casa: solo van en el pedido (RF-041.CA10).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_uid    = get_current_user_id();
$islabeya_state  = islabeya_account_value( 'shipping_state', (string) get_user_meta( $islabeya_uid, 'shipping_state', true ) );
$islabeya_term   = islabeya_checkout_provincia_term( $islabeya_state ); // WooCommerce la guarda en mayúsculas.
$islabeya_state  = $islabeya_term ? $islabeya_term->name : $islabeya_state;
$islabeya_city   = islabeya_account_value( 'shipping_city', (string) get_user_meta( $islabeya_uid, 'shipping_city', true ) );
$islabeya_addr   = islabeya_account_value( 'shipping_address_1', (string) get_user_meta( $islabeya_uid, 'shipping_address_1', true ) );
$islabeya_ref    = islabeya_account_value( 'shipping_address_2', (string) get_user_meta( $islabeya_uid, 'shipping_address_2', true ) );
$islabeya_errors = islabeya_auth_state()['errors'];
$islabeya_saved  = '' !== (string) get_user_meta( $islabeya_uid, 'shipping_address_1', true );
$islabeya_tree   = islabeya_checkout_provincias();

/**
 * Mensaje de error junto al campo.
 *
 * @param string $key Campo.
 */
$islabeya_err = static function ( $key ) use ( $islabeya_errors ) {
	if ( isset( $islabeya_errors[ $key ] ) ) {
		echo '<span class="islabeya-field-error" id="err-acct_' . esc_attr( $key ) . '">';
		islabeya_icon( 'circle-exclamation' );
		echo esc_html( $islabeya_errors[ $key ] ) . '</span>';
	}
};
?>
<section class="islabeya-acct__card" aria-labelledby="islabeya-account-title">
	<div class="islabeya-acct__head">
		<h2 id="islabeya-account-title"><?php esc_html_e( 'Dirección de entrega', 'temaislabeya' ); ?></h2>
		<p><?php esc_html_e( 'La usaremos para rellenar tus compras automáticamente.', 'temaislabeya' ); ?></p>
	</div>
	<?php get_template_part( 'template-parts/account/saved' ); ?>
	<form class="islabeya-acct__form" method="post" action="<?php echo esc_url( islabeya_account_url( 'edit-address' ) ); ?>" novalidate<?php echo $islabeya_saved && ! $islabeya_errors ? ' data-account-guard="changed"' : ''; ?>>
		<?php islabeya_auth_alert(); ?>
		<div class="islabeya-acct__grid">
			<div class="islabeya-auth__field">
				<label class="islabeya-label" for="acct_shipping_state">Provincia <span class="islabeya-label__required" aria-hidden="true">*</span></label>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput -- HTML escapado en el helper.
					array(
						'id'          => 'acct_shipping_state',
						'name'        => 'shipping_state',
						'options'     => array_combine( array_keys( $islabeya_tree ), array_keys( $islabeya_tree ) ),
						'value'       => $islabeya_state,
						'placeholder' => 'Selecciona una provincia',
						'attrs'       => array(
							'autocomplete'     => 'address-level1',
							'aria-required'    => 'true',
							'aria-invalid'     => isset( $islabeya_errors['shipping_state'] ) ? 'true' : null,
							'aria-describedby' => isset( $islabeya_errors['shipping_state'] ) ? 'err-acct_shipping_state' : null,
						),
					)
				);
				?>
				<?php $islabeya_err( 'shipping_state' ); ?>
			</div>
			<div class="islabeya-auth__field">
				<label class="islabeya-label" for="acct_shipping_city">Municipio <span class="islabeya-label__required" aria-hidden="true">*</span></label>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput -- HTML escapado en el helper.
					array(
						'id'          => 'acct_shipping_city',
						'name'        => 'shipping_city',
						'options'     => array_filter(
							array_map(
								static fn( $cities ) => array_combine( $cities, $cities ),
								$islabeya_tree
							)
						),
						'value'       => $islabeya_city,
						'placeholder' => 'Selecciona un municipio',
						'attrs'       => array(
							'autocomplete'            => 'address-level2',
							'aria-required'           => 'true',
							'aria-invalid'            => isset( $islabeya_errors['shipping_city'] ) ? 'true' : null,
							'aria-describedby'        => isset( $islabeya_errors['shipping_city'] ) ? 'err-acct_shipping_city' : null,
							'data-isla-parent'        => 'acct_shipping_state',
							'data-isla-disabled-text' => 'Primero selecciona provincia',
						),
					)
				);
				?>
				<?php $islabeya_err( 'shipping_city' ); ?>
			</div>
		</div>		<div class="islabeya-acct__grid">
			<?php
			islabeya_auth_field(
				array(
					'id'           => 'acct_shipping_address_1',
					'name'         => 'shipping_address_1',
					'label'        => 'Dirección',
					'autocomplete' => 'street-address',
					'placeholder'  => 'Calle, número, entre calles',
					'icon'         => 'house',
					'value'        => $islabeya_addr,
					'required'     => true,
				)
			);
			islabeya_auth_field(
				array(
					'id'           => 'acct_shipping_address_2',
					'name'         => 'shipping_address_2',
					'label'        => 'Referencias',
					'autocomplete' => 'off',
					'placeholder'  => 'Ej. Casa de dos plantas, portón verde',
					'icon'         => 'location-dot',
					'value'        => $islabeya_ref,
					'optional'     => true,
				)
			);
			?>
		</div>
		<?php wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
		<input type="hidden" name="islabeya_account" value="direccion">
		<div class="islabeya-acct__actions">
			<button type="submit" class="islabeya-btn islabeya-acct__submit" data-account-submit><?php echo esc_html( $islabeya_saved ? __( 'Guardar cambios', 'temaislabeya' ) : __( 'Guardar dirección', 'temaislabeya' ) ); ?></button>
		</div>
	</form>
</section>
