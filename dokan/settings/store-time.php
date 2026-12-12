<?php
/**
 * Horario de la tienda (WP-H4; sobrescribe dokan-lite/templates/settings/store-time.php).
 *
 * Mismos campos que Dokan: por día `{día}[working_status]` (`open`/`close`), `opening_time[{día}]` y `closing_time[{día}]`
 * (texto «9:00 am»). Los campos visibles son horas nativas (`type="time"`, 24 h) y dokan-settings.js escribe en los
 * campos ocultos el formato que espera Dokan; sin el temporizador de jQuery que traía Dokan.
 *
 * Variables de la plantilla: $dokan_days, $store_info, $dokan_status.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<ul class="islabeya-set-days">
	<?php
	foreach ( (array) $dokan_days as $islabeya_key => $islabeya_day ) :
		$islabeya_status = isset( $store_info[ $islabeya_key ]['status'] ) ? $store_info[ $islabeya_key ]['status'] : '';
		$islabeya_status = isset( $store_info[ $islabeya_key ]['open'] ) ? $store_info[ $islabeya_key ]['open'] : $islabeya_status;
		$islabeya_open   = 'open' === $islabeya_status;
		$islabeya_from   = dokan_get_store_times( $islabeya_key, 'opening_time' );
		$islabeya_to     = dokan_get_store_times( $islabeya_key, 'closing_time' );
		$islabeya_to     = '11:59 pm' === $islabeya_to ? '11:30 pm' : $islabeya_to; // Dokan lo guardaba así; se conserva.
		$islabeya_label  = dokan_get_translated_days( $islabeya_key );
		$islabeya_id     = 'islabeya-day-' . sanitize_key( $islabeya_key );
		?>
		<li class="islabeya-set-day" data-set-day<?php echo $islabeya_open ? '' : ' data-closed'; ?>>
			<span class="islabeya-set-day__name"><?php echo esc_html( $islabeya_label ); ?></span>
			<label class="islabeya-set-day__open">
				<input type="hidden" name="<?php echo esc_attr( $islabeya_key ); ?>[working_status]" value="close">
				<input type="checkbox" name="<?php echo esc_attr( $islabeya_key ); ?>[working_status]" value="open"<?php checked( $islabeya_open ); ?> data-set-day-toggle aria-label="<?php echo esc_attr( sprintf( /* translators: %s: día de la semana. */ __( 'Abierto el %s', 'temaislabeya' ), mb_strtolower( $islabeya_label ) ) ); ?>">
				<span><?php esc_html_e( 'Abierto', 'temaislabeya' ); ?></span>
			</label>
			<span class="islabeya-set-day__times">
				<label class="islabeya-sr-only" for="<?php echo esc_attr( $islabeya_id ); ?>-from"><?php echo esc_html( sprintf( /* translators: %s: día de la semana. */ __( 'Hora de apertura del %s', 'temaislabeya' ), mb_strtolower( $islabeya_label ) ) ); ?></label>
				<input class="islabeya-field" type="time" id="<?php echo esc_attr( $islabeya_id ); ?>-from" value="<?php echo esc_attr( dokan_convert_date_format( $islabeya_from, 'g:i a', 'H:i' ) ); ?>"<?php disabled( ! $islabeya_open ); ?> data-set-from aria-describedby="<?php echo esc_attr( $islabeya_id ); ?>-err">
				<span class="islabeya-set-day__sep" aria-hidden="true"><?php echo esc_html_x( 'a', 'rango horario', 'temaislabeya' ); ?></span>
				<label class="islabeya-sr-only" for="<?php echo esc_attr( $islabeya_id ); ?>-to"><?php echo esc_html( sprintf( /* translators: %s: día de la semana. */ __( 'Hora de cierre del %s', 'temaislabeya' ), mb_strtolower( $islabeya_label ) ) ); ?></label>
				<input class="islabeya-field" type="time" id="<?php echo esc_attr( $islabeya_id ); ?>-to" value="<?php echo esc_attr( dokan_convert_date_format( $islabeya_to, 'g:i a', 'H:i' ) ); ?>"<?php disabled( ! $islabeya_open ); ?> data-set-to aria-describedby="<?php echo esc_attr( $islabeya_id ); ?>-err">
				<input type="hidden" name="opening_time[<?php echo esc_attr( $islabeya_key ); ?>]" value="<?php echo esc_attr( $islabeya_from ); ?>" data-set-from-h>
				<input type="hidden" name="closing_time[<?php echo esc_attr( $islabeya_key ); ?>]" value="<?php echo esc_attr( $islabeya_to ); ?>" data-set-to-h>
			</span>
			<p class="islabeya-field-error islabeya-set-day__err" id="<?php echo esc_attr( $islabeya_id ); ?>-err" role="alert" hidden></p>
		</li>
	<?php endforeach; ?>
</ul>
