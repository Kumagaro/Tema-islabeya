<?php
/**
 * Selector con búsqueda: único componente de desplegable del sitio (checkout, Mi cuenta, registro, prefijo).
 * El HTML es un `select` nativo (fuente del valor, funciona sin JS) dentro de `.islabeya-select`; isla-select.js
 * lo mejora con el combobox. Ver assets/js/isla-select.js para los atributos `data-isla-*`.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Encola el CSS y el JS del selector (idempotente) con los iconos del tema y los textos.
 */
function islabeya_enqueue_select() {
	if ( wp_script_is( 'islabeya-select', 'enqueued' ) ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-select', $uri . '/assets/css/isla-select.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/isla-select.css' ) );
	wp_enqueue_script(
		'islabeya-select',
		$uri . '/assets/js/isla-select.js',
		array(),
		islabeya_asset_version( 'assets/js/isla-select.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	$icon = static function ( $name ) {
		ob_start();
		islabeya_icon( $name );
		return ob_get_clean();
	};
	wp_localize_script(
		'islabeya-select',
		'islabeyaSelect',
		array(
			'search'   => __( 'Buscar…', 'temaislabeya' ),
			/* translators: %s: nombre del campo (Provincia, País…). */
			'searchIn' => __( 'Buscar en %s', 'temaislabeya' ),
			'empty'    => __( 'Sin resultados', 'temaislabeya' ),
			/* translators: %d: número de opciones que coinciden. */
			'results'  => __( '%d resultados', 'temaislabeya' ),
			'chevron'  => $icon( 'chevron-down' ),
			'check'    => $icon( 'check' ),
			'lock'     => $icon( 'lock' ),
		)
	);
}

/**
 * HTML de un `select` para el componente.
 *
 * Argumentos: `id`, `name`, `options` (valor => etiqueta, o etiqueta de grupo => array( valor => etiqueta )), `value`
 * (elegido), `placeholder` (texto de la opción vacía; vacío = sin ella), `class`, `attrs` (atributos extra: data-isla-*,
 * autocomplete, aria-*; null omite el atributo) y `disabled`.
 *
 * @param array $args Argumentos del select.
 * @return string HTML ya escapado.
 */
function islabeya_select_html( $args ) {
	islabeya_enqueue_select();
	$a     = wp_parse_args(
		$args,
		array(
			'id'          => '',
			'name'        => '',
			'options'     => array(),
			'value'       => '',
			'placeholder' => '',
			'class'       => 'islabeya-field',
			'attrs'       => array(),
			'disabled'    => false,
		)
	);
	$attrs = '';
	foreach ( array_merge( array( 'data-isla-select' => '' ), (array) $a['attrs'] ) as $key => $val ) {
		if ( null === $val ) {
			continue; // Atributo omitido.
		}
		$attrs .= ' ' . esc_attr( $key ) . ( '' === (string) $val ? '' : '="' . esc_attr( $val ) . '"' );
	}
	$option = static function ( $value, $label ) use ( $a ) {
		return '<option value="' . esc_attr( $value ) . '"' . selected( (string) $a['value'], (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
	};
	$html   = '<span class="islabeya-select"><select id="' . esc_attr( $a['id'] ) . '" name="' . esc_attr( $a['name'] ) . '" class="' . esc_attr( $a['class'] ) . '"' . $attrs . disabled( $a['disabled'], true, false ) . '>';
	if ( '' !== $a['placeholder'] ) {
		$html .= '<option value="">' . esc_html( $a['placeholder'] ) . '</option>';
	}
	foreach ( $a['options'] as $value => $label ) {
		if ( is_array( $label ) ) {
			$html .= '<optgroup label="' . esc_attr( $value ) . '">';
			foreach ( $label as $v => $l ) {
				$html .= $option( $v, $l );
			}
			$html .= '</optgroup>';
		} else {
			$html .= $option( $value, $label );
		}
	}
	return $html . '</select></span>';
}
