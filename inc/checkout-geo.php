<?php
/**
 * Ubicación del checkout: país, provincia y municipio con datos PROPIOS del tema, sin depender de la caché
 * interna de WooCommerce (`WC_Countries::$geo_cache`) ni de su JS de países.
 *
 * - Cuba: provincias y municipios de la taxonomía `provincia` (por SQL: en producción WooCommerce pide los estados
 *   antes de que un plugin registre la taxonomía). Se resuelven por árbol (raíz y padre), nunca con get_term_by por
 *   nombre: un municipio puede llamarse como una provincia (Holguín, Camagüey…).
 * - Otro país (solo facturación): estados de WooCommerce si los tiene; la ciudad es texto (no hay municipios).
 * - Entrega: siempre el país que WooCommerce permite vender (Cuba), fijo.
 * - Los selects son el componente único (inc/isla-select.php); checkout-pasos.js cambia sus opciones con el país
 *   desde el JSON de `islabeya_checkout_geo_json()`.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Árbol de la taxonomía `provincia`: [ term_id de la provincia => [ 'name' => …, 'cities' => [ term_id => nombre ] ] ].
 *
 * @return array<int,array{name:string,cities:array<int,string>}>
 */
function islabeya_checkout_arbol() {
	static $tree = null;
	if ( null === $tree ) {
		global $wpdb;
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- consulta fija y sin entrada del usuario, memorizada por petición.
			"SELECT t.term_id, t.name, tt.parent FROM {$wpdb->term_taxonomy} tt INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tt.taxonomy = 'provincia' ORDER BY t.name ASC"
		);
		$tree  = array();
		$names = array();
		foreach ( (array) $rows as $row ) {
			$names[ (int) $row->term_id ] = $row->name;
			if ( ! (int) $row->parent ) {
				$tree[ (int) $row->term_id ] = array(
					'name'   => $row->name,
					'cities' => array(),
				);
			}
		}
		foreach ( (array) $rows as $row ) {
			if ( (int) $row->parent && isset( $tree[ (int) $row->parent ] ) ) {
				$tree[ (int) $row->parent ]['cities'][ (int) $row->term_id ] = $row->name;
			}
		}
	}
	return $tree;
}

/**
 * Provincias (términos raíz) con sus municipios, por nombre.
 *
 * @return array<string,string[]>
 */
function islabeya_checkout_provincias() {
	$out = array();
	foreach ( islabeya_checkout_arbol() as $province ) {
		$out[ $province['name'] ] = array_values( $province['cities'] );
	}
	return $out;
}

/**
 * Nombre sin mayúsculas, tildes ni espacios sobrantes (WooCommerce guarda la provincia en mayúsculas).
 *
 * @param string $name Nombre.
 * @return string
 */
function islabeya_checkout_norm( $name ) {
	return remove_accents( mb_strtolower( trim( (string) $name ) ) );
}

/**
 * Provincia (término RAÍZ) con ese nombre; null si no hay. Un municipio con el mismo nombre no cuenta.
 *
 * @param string $name Nombre de la provincia.
 * @return WP_Term|null
 */
function islabeya_checkout_provincia_term( $name ) {
	if ( '' === trim( (string) $name ) ) {
		return null;
	}
	foreach ( islabeya_checkout_arbol() as $id => $province ) {
		if ( islabeya_checkout_norm( $province['name'] ) === islabeya_checkout_norm( $name ) ) {
			$term = get_term( $id, 'provincia' );
			return $term instanceof WP_Term ? $term : null;
		}
	}
	return null;
}

/**
 * Municipio (término hijo de `provincia`) cuyo padre es la provincia `$state` y se llama `$city`; null si no existe.
 *
 * @param string $state Nombre de la provincia (término raíz).
 * @param string $city  Nombre del municipio.
 * @return WP_Term|null
 */
function islabeya_checkout_municipio_term( $state, $city ) {
	$root = islabeya_checkout_provincia_term( $state );
	if ( ! $root || '' === trim( (string) $city ) ) {
		return null;
	}
	foreach ( islabeya_checkout_arbol()[ $root->term_id ]['cities'] as $id => $name ) {
		if ( islabeya_checkout_norm( $name ) === islabeya_checkout_norm( $city ) ) {
			$term = get_term( $id, 'provincia' );
			return $term instanceof WP_Term ? $term : null;
		}
	}
	return null;
}

/**
 * Cuba tiene como «estados» sus provincias (el valor es el nombre): así WooCommerce las muestra en las direcciones.
 * El checkout no depende de esto para pintar ni validar (ver más abajo): es solo una cortesía para WooCommerce.
 *
 * @param array $states Estados por país.
 * @return array
 */
function islabeya_checkout_estados_cuba( $states ) {
	$names = array_keys( islabeya_checkout_provincias() );
	if ( $names ) {
		$states['CU'] = array_combine( $names, $names );
	}
	return $states;
}
// Prioridad 1000: la última palabra sobre otros plugins que también filtran los estados (p. ej. «Cities Shipping Zones», 999).
add_filter( 'woocommerce_states', 'islabeya_checkout_estados_cuba', 1000 );

/**
 * WooCommerce compara la provincia sin distinguir mayúsculas y la guarda en mayúsculas: se devuelve el nombre del
 * catálogo al pedido.
 *
 * @param WC_Order $order Pedido.
 * @param array    $data  Datos validados.
 */
function islabeya_checkout_restaurar_provincia( $order, $data ) {
	foreach ( array( 'billing', 'shipping' ) as $section ) {
		$term = 'CU' === ( $data[ $section . '_country' ] ?? 'CU' ) && ! empty( $data[ $section . '_state' ] ) ? islabeya_checkout_provincia_term( $data[ $section . '_state' ] ) : null;
		if ( $term ) {
			$order->{'set_' . $section . '_state'}( $term->name );
		}
	}
}
add_action( 'woocommerce_checkout_create_order', 'islabeya_checkout_restaurar_provincia', 5, 2 );

/**
 * Lo mismo para la cuenta del cliente: WooCommerce guarda su provincia en mayúsculas y Mi cuenta y el autocompletado
 * la comparan con el nombre del catálogo.
 *
 * @param WC_Customer $customer Cliente.
 * @param array       $data     Datos validados.
 */
function islabeya_checkout_restaurar_provincia_cliente( $customer, $data ) {
	foreach ( array( 'billing', 'shipping' ) as $section ) {
		$term = 'CU' === ( $data[ $section . '_country' ] ?? 'CU' ) && ! empty( $data[ $section . '_state' ] ) ? islabeya_checkout_provincia_term( $data[ $section . '_state' ] ) : null;
		if ( $term ) {
			$customer->{'set_' . $section . '_state'}( $term->name );
		}
	}
}
add_action( 'woocommerce_checkout_update_customer', 'islabeya_checkout_restaurar_provincia_cliente', 10, 2 );
/**
 * Autocompletado (solo con sesión): si la dirección de facturación no tiene provincia y municipio, se usan los de la
 * dirección de entrega guardada en Mi cuenta. El invitado no autocompleta (solo lo que escribió en esta sesión).
 *
 * @param mixed  $value Valor.
 * @param string $input Campo.
 * @return mixed
 */
function islabeya_checkout_autocompletar( $value, $input ) {
	if ( ! is_user_logged_in() || ! in_array( $input, array( 'billing_state', 'billing_city' ), true ) || ! WC()->customer ) {
		return $value;
	}
	$country = WC()->customer->get_billing_country();
	if ( ( $country && 'CU' !== $country ) || WC()->customer->get_billing_state() || WC()->customer->get_billing_city() ) {
		return $value; // Tiene dirección de facturación propia (o de otro país): WooCommerce usa la suya.
	}
	return 'billing_state' === $input ? WC()->customer->get_shipping_state() : WC()->customer->get_shipping_city();
}
add_filter( 'woocommerce_checkout_get_value', 'islabeya_checkout_autocompletar', 10, 2 );

/**
 * País de entrega: el que WooCommerce permite vender; hoy solo Cuba (la tienda solo entrega allí).
 *
 * @return array<string,string> código => nombre.
 */
function islabeya_checkout_paises_entrega() {
	$countries = WC()->countries->get_countries();
	$allowed   = array_intersect_key( WC()->countries->get_shipping_countries(), array( 'CU' => 1 ) );
	return $allowed ? $allowed : array( 'CU' => $countries['CU'] ?? 'Cuba' );
}

/**
 * JSON para checkout-pasos.js: provincias de Cuba y estados de WooCommerce de los demás países ([código, nombre]).
 *
 * @return string
 */
function islabeya_checkout_geo_json() {
	$states = array();
	foreach ( WC()->countries->get_states() as $code => $list ) {
		if ( 'CU' !== $code && is_array( $list ) && $list ) {
			$states[ $code ] = array_map( null, array_keys( $list ), array_values( $list ) );
		}
	}
	return wp_json_encode(
		array(
			'cuba'   => array_keys( islabeya_checkout_provincias() ),
			'states' => $states,
		),
		JSON_HEX_TAG | JSON_HEX_AMP
	);
}

/**
 * Control (país, provincia o municipio) de un campo de dirección del checkout.
 *
 * @param string $key   Campo (billing_country, shipping_state, billing_city…).
 * @param array  $args  Argumentos del campo de WooCommerce.
 * @param string $value Valor.
 * @return array{html:string,hidden:bool,label:string}
 */
function islabeya_checkout_geo_control( $key, $args, $value ) {
	list( $section, $part ) = explode( '_', $key, 2 );
	$billing                = 'billing' === $section;
	$country                = $billing ? ( WC()->checkout()->get_value( 'billing_country' ) ? (string) WC()->checkout()->get_value( 'billing_country' ) : 'CU' ) : 'CU';
	$required               = ! empty( $args['required'] ) ? 'true' : null;
	$out                    = array(
		'html'   => '',
		'hidden' => false,
		'label'  => '',
	);

	if ( 'country' === $part ) {
		$countries   = $billing ? WC()->countries->get_countries() : islabeya_checkout_paises_entrega();
		$value       = isset( $countries[ $value ] ) ? $value : (string) array_key_first( $countries );
		$out['html'] = islabeya_select_html(
			array(
				'id'      => $args['id'],
				'name'    => $key,
				'options' => array_map( 'html_entity_decode', $countries ),
				'value'   => $value,
				'attrs'   => array(
					'autocomplete'     => 'country',
					'aria-required'    => $required,
					'data-isla-geo'    => 'country',
					'data-isla-locked' => $billing || count( $countries ) > 1 ? null : '',
				),
			)
		);
		return $out;
	}

	if ( 'state' === $part ) {
		$options = 'CU' === $country ? array_combine( array_keys( islabeya_checkout_provincias() ), array_keys( islabeya_checkout_provincias() ) ) : (array) WC()->countries->get_states( $country );
		$options = $options ? $options : array();
		if ( 'CU' === $country && $value ) {
			$term  = islabeya_checkout_provincia_term( $value );
			$value = $term ? $term->name : $value;
		}
		$out['hidden'] = ! $options; // El país no tiene estados en WooCommerce: el campo no aplica.
		$out['html']   = islabeya_select_html(
			array(
				'id'          => $args['id'],
				'name'        => $key,
				'options'     => array_map( 'html_entity_decode', $options ),
				'value'       => $value,
				'placeholder' => __( 'Selecciona una provincia', 'temaislabeya' ),
				'disabled'    => ! $options,
				'attrs'       => array(
					'autocomplete'  => 'address-level1',
					'aria-required' => $required,
					'data-isla-geo' => 'state',
				),
			)
		);
		return $out;
	}

	// Municipio: select de Cuba (con todos los municipios por provincia, así funciona sin JS) o, solo en la
	// facturación de otro país, la ciudad como texto. Comparten nombre; solo el activo lleva el id y se envía.
	$cuba   = ! $billing || 'CU' === $country;
	$groups = array();
	foreach ( islabeya_checkout_provincias() as $province => $cities ) {
		if ( $cities ) {
			$groups[ $province ] = array_combine( $cities, $cities );
		}
	}
	$text = '<input type="text" class="input-text islabeya-field" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] . ( $cuba ? '_alt' : '' ) ) . '" value="' . esc_attr( $cuba ? '' : $value ) . '" autocomplete="address-level2" data-isla-geo="city-text"' . ( $required ? ' aria-required="true"' : '' ) . ( $cuba ? ' hidden disabled' : '' ) . ' />';
	$html = islabeya_select_html(
		array(
			'id'          => $args['id'] . ( $cuba ? '' : '_alt' ),
			'name'        => $key,
			'options'     => $groups,
			'value'       => $cuba ? $value : '',
			'placeholder' => __( 'Selecciona un municipio', 'temaislabeya' ),
			'disabled'    => ! $cuba,
			'attrs'       => array(
				'autocomplete'            => 'address-level2',
				'aria-required'           => $required,
				'data-isla-geo'           => 'city',
				'data-isla-parent'        => $section . '_state',
				'data-isla-disabled-text' => __( 'Primero selecciona provincia', 'temaislabeya' ),
			),
		)
	);
	if ( ! $cuba ) {
		$html = str_replace( '<span class="islabeya-select">', '<span class="islabeya-select" hidden>', $html );
	}
	$out['html']  = $html . $text;
	$out['label'] = $cuba ? '' : __( 'Ciudad', 'temaislabeya' );
	return $out;
}
