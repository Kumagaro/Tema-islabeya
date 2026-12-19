<?php
/**
 * Ajustes comunes de las piezas solares (catálogo Sako): factor USD a EUR, WhatsApp y redondeo.
 * Se editan en IslaBeya > Piezas solares.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_KITS_FX_DEFAULT = 1.15;

/**
 * Divisor USD a EUR (1 EUR = X USD).
 *
 * @return float Siempre mayor que 0.
 */
function islabeya_kits_fx() {
	$fx = islabeya_kits_sanitize_fx( get_option( 'islabeya_kits_fx', ISLABEYA_KITS_FX_DEFAULT ) );
	return $fx;
}

/**
 * Saneado del factor: número mayor que 0; si no, el valor por defecto.
 *
 * @param mixed $value Valor enviado.
 * @return float
 */
function islabeya_kits_sanitize_fx( $value ) {
	$value = is_string( $value ) ? str_replace( ',', '.', trim( $value ) ) : $value;
	return is_numeric( $value ) && (float) $value > 0 && (float) $value < 1000 ? (float) $value : ISLABEYA_KITS_FX_DEFAULT;
}

/**
 * Saneado del redondeo: 1 (euro entero) o 0 (2 decimales).
 *
 * @param mixed $value Valor enviado.
 * @return int
 */
function islabeya_kits_sanitize_round( $value ) {
	return empty( $value ) ? 0 : 1;
}

/**
 * Convierte un precio en dólares a euros: USD / factor, con 2 decimales (o euro entero si islabeya_kits_round = 1).
 *
 * @param float      $usd Precio en dólares.
 * @param float|null $fx  Divisor; por defecto el de los ajustes.
 * @return float
 * @throws InvalidArgumentException Si el divisor no es mayor que 0.
 */
function islabeya_kits_usd_to_eur( float $usd, ?float $fx = null ): float {
	$fx = $fx ?? islabeya_kits_fx();
	if ( $fx <= 0 ) {
		throw new InvalidArgumentException( 'El factor USD/EUR debe ser mayor que 0.' );
	}
	return round( $usd / $fx, get_option( 'islabeya_kits_round' ) ? 0 : 2 );
}

/**
 * Número de WhatsApp (solo dígitos): el de los ajustes o, si está vacío, el de IslaBeya del pie.
 *
 * @return string
 */
function islabeya_kits_wa_number() {
	$n = islabeya_sanitize_digits( get_option( 'islabeya_kits_wa', '' ) );
	return '' !== $n ? $n : islabeya_sanitize_digits( islabeya_contact( 'whatsapp' ) );
}

/**
 * Enlace wa.me con el mensaje codificado.
 *
 * @param string $mensaje Texto del mensaje.
 * @return string URL, o '' si no hay número.
 */
function islabeya_kits_wa_url( string $mensaje ): string {
	$n = islabeya_kits_wa_number();
	if ( '' === $n ) {
		return '';
	}
	return 'https://wa.me/' . $n . '?text=' . rawurlencode( str_replace( "\r\n", "\n", $mensaje ) );
}

add_action( 'admin_init', 'islabeya_kits_register' );
/** Registra las opciones. */
function islabeya_kits_register() {
	register_setting( 'islabeya_kits', 'islabeya_kits_fx', array( 'sanitize_callback' => 'islabeya_kits_sanitize_fx' ) );
	register_setting( 'islabeya_kits', 'islabeya_kits_wa', array( 'sanitize_callback' => 'islabeya_sanitize_digits' ) );
	register_setting( 'islabeya_kits', 'islabeya_kits_round', array( 'sanitize_callback' => 'islabeya_kits_sanitize_round' ) );
}

/** Pestaña «Piezas solares» de IslaBeya. */
function islabeya_render_tab_kits() {
	settings_fields( 'islabeya_kits' );
	?>
	<table class="form-table" role="presentation">
		<tr><th scope="row"><label for="kits-fx">1 EUR = X USD (se DIVIDE el precio en dólares)</label></th>
			<td><input type="text" id="kits-fx" name="islabeya_kits_fx" value="<?php echo esc_attr( islabeya_kits_fx() ); ?>" inputmode="decimal"></td></tr>
		<tr><th scope="row"><label for="kits-wa">WhatsApp (prefijo y número, solo dígitos)</label></th>
			<td><input type="text" id="kits-wa" name="islabeya_kits_wa" value="<?php echo esc_attr( get_option( 'islabeya_kits_wa', '' ) ); ?>" inputmode="numeric">
			<p class="description">Vacío: se usa el WhatsApp del pie (<?php echo esc_html( islabeya_sanitize_digits( islabeya_contact( 'whatsapp' ) ) ); ?>).</p></td></tr>
		<tr><th scope="row">Redondeo</th>
			<td><label><input type="checkbox" name="islabeya_kits_round" value="1" <?php checked( get_option( 'islabeya_kits_round' ) ); ?>> Euro entero (si no, 2 decimales)</label></td></tr>
	</table>
	<?php
}
