<?php
/**
 * Dirección de la tienda (WP-H4; sobrescribe dokan-lite/templates/settings/address-form.php).
 *
 * Mismos nombres de campo que Dokan (`dokan_address[street_1|street_2|city|zip|country|state]`) y los mismos ids de país
 * y provincia. La tienda solo opera en Cuba: el país va fijo y bloqueado, la provincia es un selector del tema y el
 * municipio (`city`) otro, dependiente de la provincia y bloqueado mientras no haya provincia (mismas reglas que el
 * checkout, inc/checkout-geo.php). El servidor revisa que el municipio sea de esa provincia.
 *
 * Variables de la plantilla: $disabled, $seller_address_fields, $profile_info.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_addr   = isset( $profile_info['address'] ) && is_array( $profile_info['address'] ) ? $profile_info['address'] : array();
$islabeya_fields = (array) $seller_address_fields;
$islabeya_req    = static function ( $key ) use ( $islabeya_fields ) {
	return ! empty( $islabeya_fields[ $key ]['required'] );
};
$islabeya_prov   = islabeya_checkout_provincia_term( (string) ( $islabeya_addr['state'] ?? '' ) );
$islabeya_state  = $islabeya_prov ? $islabeya_prov->name : '';
$islabeya_city   = trim( (string) ( $islabeya_addr['city'] ?? '' ) );
$islabeya_town   = $islabeya_state && $islabeya_city ? islabeya_checkout_municipio_term( $islabeya_state, $islabeya_city ) : null;
$islabeya_city   = $islabeya_town ? $islabeya_town->name : '';
$islabeya_old    = ! $islabeya_town && '' !== trim( (string) ( $islabeya_addr['city'] ?? '' ) ) ? trim( (string) $islabeya_addr['city'] ) : '';
?>
<input type="hidden" id="dokan_selected_country" value="CU">
<input type="hidden" id="dokan_selected_state" value="<?php echo esc_attr( $islabeya_state ); ?>">
<div class="islabeya-set-grid" id="dokan-address-fields-wrapper">
	<?php if ( ! empty( $islabeya_fields['street_1'] ) ) : ?>
		<?php
		islabeya_set_field(
			array(
				'id'           => 'dokan_address_street_1',
				'name'         => 'dokan_address[street_1]',
				'label'        => __( 'Calle y número', 'temaislabeya' ),
				'value'        => (string) ( $islabeya_addr['street_1'] ?? '' ),
				'required'     => $islabeya_req( 'street_1' ),
				'autocomplete' => 'address-line1',
				'class'        => 'islabeya-set-field--wide',
				'maxlength'    => 120,
			)
		);
		?>
	<?php endif; ?>
	<?php if ( ! empty( $islabeya_fields['street_2'] ) ) : ?>
		<?php
		islabeya_set_field(
			array(
				'id'           => 'dokan_address_street_2',
				'name'         => 'dokan_address[street_2]',
				'label'        => __( 'Entre calles, edificio o apartamento', 'temaislabeya' ),
				'value'        => (string) ( $islabeya_addr['street_2'] ?? '' ),
				'required'     => $islabeya_req( 'street_2' ),
				'autocomplete' => 'address-line2',
				'class'        => 'islabeya-set-field--wide',
				'maxlength'    => 120,
			)
		);
		?>
	<?php endif; ?>
	<?php if ( ! empty( $islabeya_fields['country'] ) ) : ?>
		<?php
		islabeya_set_field(
			array(
				'id'       => 'dokan_address_country',
				'label'    => __( 'País', 'temaislabeya' ),
				'required' => $islabeya_req( 'country' ),
				'hint'     => __( 'Tu tienda solo opera en Cuba.', 'temaislabeya' ),
				'control'  => islabeya_select_html(
					array(
						'id'      => 'dokan_address_country',
						'name'    => 'dokan_address[country]',
						'options' => array( 'CU' => __( 'Cuba', 'temaislabeya' ) ),
						'value'   => 'CU',
						'attrs'   => array(
							'autocomplete'     => 'country',
							'data-isla-locked' => '',
							'aria-describedby' => 'dokan_address_country-hint dokan_address_country-err',
						),
					)
				),
			)
		);
		?>
	<?php endif; ?>
	<?php if ( ! empty( $islabeya_fields['state'] ) ) : ?>
		<?php
		$islabeya_provinces = array_keys( islabeya_checkout_provincias() );
		islabeya_set_field(
			array(
				'id'       => 'dokan_address_state',
				'label'    => __( 'Provincia', 'temaislabeya' ),
				'required' => $islabeya_req( 'state' ),
				'control'  => islabeya_select_html(
					array(
						'id'          => 'dokan_address_state',
						'name'        => 'dokan_address[state]',
						'options'     => array_combine( $islabeya_provinces, $islabeya_provinces ),
						'value'       => $islabeya_state,
						'placeholder' => __( 'Selecciona una provincia', 'temaislabeya' ),
						'disabled'    => ! empty( $disabled ),
						'attrs'       => array(
							'autocomplete'     => 'address-level1',
							'aria-describedby' => 'dokan_address_state-err',
							'aria-required'    => $islabeya_req( 'state' ) ? 'true' : null,
						),
					)
				),
			)
		);
		?>
	<?php endif; ?>
	<?php if ( ! empty( $islabeya_fields['city'] ) ) : ?>
		<?php
		$islabeya_groups = array();
		foreach ( islabeya_checkout_provincias() as $islabeya_name => $islabeya_cities ) {
			if ( $islabeya_cities ) {
				$islabeya_groups[ $islabeya_name ] = array_combine( $islabeya_cities, $islabeya_cities );
			}
		}
		islabeya_set_field(
			array(
				'id'       => 'dokan_address_city',
				'label'    => __( 'Municipio', 'temaislabeya' ),
				'required' => $islabeya_req( 'city' ),
				'hint'     => $islabeya_old
					/* translators: %s: municipio que tenía guardado. */
					? sprintf( __( 'Tenías guardado «%s». Elige tu municipio de la lista.', 'temaislabeya' ), $islabeya_old )
					: __( 'Se activa al elegir la provincia.', 'temaislabeya' ),
				'control'  => islabeya_select_html(
					array(
						'id'          => 'dokan_address_city',
						'name'        => 'dokan_address[city]',
						'options'     => $islabeya_groups,
						'value'       => $islabeya_city,
						'placeholder' => __( 'Selecciona un municipio', 'temaislabeya' ),
						'disabled'    => ! empty( $disabled ),
						'attrs'       => array(
							'autocomplete'            => 'address-level2',
							'aria-describedby'        => 'dokan_address_city-hint dokan_address_city-err',
							'aria-required'           => $islabeya_req( 'city' ) ? 'true' : null,
							'data-isla-parent'        => 'dokan_address_state',
							'data-isla-disabled-text' => __( 'Primero selecciona provincia', 'temaislabeya' ),
						),
					)
				),
			)
		);
		?>
	<?php endif; ?>
	<?php if ( ! empty( $islabeya_fields['zip'] ) ) : ?>
		<?php
		islabeya_set_field(
			array(
				'id'           => 'dokan_address_zip',
				'name'         => 'dokan_address[zip]',
				'label'        => __( 'Código postal', 'temaislabeya' ),
				'value'        => (string) ( $islabeya_addr['zip'] ?? '' ),
				'required'     => $islabeya_req( 'zip' ),
				'autocomplete' => 'postal-code',
				'inputmode'    => 'numeric',
				'maxlength'    => 10,
			)
		);
		?>
	<?php endif; ?>
</div>
<?php
/** Verificación de dirección (Dokan Pro); no hace nada en Lite. */
do_action( 'dokan_vendor_address_verification_template', $islabeya_addr, $islabeya_fields ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
