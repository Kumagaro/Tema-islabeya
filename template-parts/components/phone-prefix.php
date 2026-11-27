<?php
/**
 * Selector de prefijo telefónico (REF: #r-prefix; DV-16). Sin JS es un `select` nativo con todos los países;
 * phone-prefix.js lo convierte en el botón con bandera y la lista de la REF, y mantiene el `select` como valor.
 *
 * Args: 'name' (campo del país, p. ej. billing_phone_country), 'id', 'value' (código ISO; por defecto el del
 * visitante, RF-002), 'invalid' (bool, borde de error).
 *
 * @see DV-16, RF-002 (spec 001), T053
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_args    = wp_parse_args(
	$args,
	array(
		'name'    => '',
		'id'      => '',
		'value'   => '',
		'invalid' => false,
	)
);
$islabeya_value   = $islabeya_args['value'] ? $islabeya_args['value'] : islabeya_visitor_country();
$islabeya_divided = false;

islabeya_enqueue_phone_prefix();
?>
<div class="islabeya-prefix<?php echo $islabeya_args['invalid'] ? ' islabeya-prefix--invalid' : ''; ?>" data-islabeya-prefix>
	<label class="islabeya-sr-only" for="<?php echo esc_attr( $islabeya_args['id'] ); ?>"><?php esc_html_e( 'Prefijo del país', 'temaislabeya' ); ?></label>
	<select class="islabeya-prefix__select" id="<?php echo esc_attr( $islabeya_args['id'] ); ?>" name="<?php echo esc_attr( $islabeya_args['name'] ); ?>" autocomplete="tel-country-code">
		<?php foreach ( islabeya_phone_countries() as $islabeya_code => $islabeya_country ) : ?>
			<?php
			if ( ! in_array( $islabeya_code, ISLABEYA_PHONE_FIRST, true ) && ! $islabeya_divided ) {
				$islabeya_divided = true;
				echo '<option disabled data-separator>──────────</option>';
			}
			?>
			<option value="<?php echo esc_attr( $islabeya_code ); ?>" data-dial="<?php echo esc_attr( $islabeya_country['dial'] ); ?>" data-flag="<?php echo esc_url( islabeya_phone_flag( $islabeya_code ) ); ?>"<?php selected( $islabeya_value, $islabeya_code ); ?>><?php echo esc_html( $islabeya_country['name'] . ' (' . $islabeya_country['dial'] . ')' ); ?></option>
		<?php endforeach; ?>
	</select>
</div>
