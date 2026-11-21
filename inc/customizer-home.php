<?php
/**
 * Personalizador: panel "IslaBeya" con las secciones "Portada", "Pie y contacto" y "Pantalla de carga".
 * Aquí: categorías de la portada (las usan también los menús de la cabecera) y "Oferta del día". El resto de la
 * portada (carrusel, beneficios, carruseles, bloques y marcas) está en customizer-home-blocks.php (T033).
 * Cada control tiene su sanitize_callback y vista previa por recarga (RA-13, DT-07).
 *
 * @see RF-211, RF-223, RF-226.CA4, DT-07
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Valores por defecto de contacto: los del sitio actual (RF-211.CA1, ACLARAR-105).
 *
 * @return array<string,string>
 */
function islabeya_contact_defaults() {
	return array(
		'facebook'      => 'https://www.facebook.com/share/17sFxZoxnQ/',
		'instagram'     => 'https://www.instagram.com/islabeya',
		'phone'         => '+34 602 483 604',
		'email'         => 'info@islabeya.com',
		'address'       => 'Jauregi Bailara 76, Hernani, 20120, Gipuzkoa, España',
		'whatsapp'      => '34602483604',
		'whatsapp_text' => 'Hola IslaBeya, tengo una consulta',
	);
}

/**
 * Dato de contacto del Personalizador (theme_mod islabeya_footer_{clave}).
 *
 * @param string $key Clave de islabeya_contact_defaults().
 * @return string
 */
function islabeya_contact( $key ) {
	$defaults = islabeya_contact_defaults();
	return (string) get_theme_mod( 'islabeya_footer_' . $key, $defaults[ $key ] ?? '' );
}

/**
 * Deja solo los dígitos (teléfono de WhatsApp para wa.me).
 *
 * @param string $value Valor.
 * @return string
 */
function islabeya_sanitize_digits( $value ) {
	return preg_replace( '/\D+/', '', (string) $value );
}

const ISLABEYA_HOME_CATEGORY_SLOTS = 10;

/**
 * Categorías elegidas para la portada, en el orden de los huecos (theme_mods islabeya_home_cat_1 a _10).
 * Las usan la fila de categorías de la portada y los menús de categorías (RF-206.CA1; decisión del aprobador del 2026-11-18).
 *
 * @return int[] IDs de término, sin repetidos.
 */
function islabeya_home_category_ids() {
	$ids = array();
	for ( $i = 1; $i <= ISLABEYA_HOME_CATEGORY_SLOTS; $i++ ) {
		$ids[] = absint( get_theme_mod( 'islabeya_home_cat_' . $i, 0 ) );
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * Sanea un hueco de categoría: solo vale una categoría de producto padre.
 *
 * @param mixed $value ID recibido.
 * @return int
 */
function islabeya_sanitize_home_category( $value ) {
	$term = get_term( absint( $value ), 'product_cat' );
	return ( $term instanceof WP_Term && 0 === (int) $term->parent ) ? (int) $term->term_id : 0;
}

/**
 * Registra el panel, las secciones y los controles.
 *
 * @param WP_Customize_Manager $wp_customize Personalizador.
 */
function islabeya_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'islabeya',
		array(
			'title'    => __( 'IslaBeya', 'temaislabeya' ),
			'priority' => 30,
		)
	);

	// ---------- Portada: categorías (RF-206.CA1; huecos fijos, DT-07) ----------
	$wp_customize->add_section(
		'islabeya_home',
		array(
			'title'       => __( 'Portada', 'temaislabeya' ),
			'panel'       => 'islabeya',
			'description' => __( 'Categorías de la fila de la portada y de los menús de categorías, en este orden. Solo categorías padre.', 'temaislabeya' ),
		)
	);
	$choices = array( 0 => __( '— Ninguna —', 'temaislabeya' ) );
	$terms   = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => false,
		)
	);
	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		$choices[ $term->term_id ] = $term->name;
	}
	for ( $i = 1; $i <= ISLABEYA_HOME_CATEGORY_SLOTS; $i++ ) {
		$wp_customize->add_setting(
			'islabeya_home_cat_' . $i,
			array(
				'default'           => 0,
				'type'              => 'theme_mod',
				'sanitize_callback' => 'islabeya_sanitize_home_category',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'islabeya_home_cat_' . $i,
			array(
				/* translators: %d: número de hueco. */
				'label'   => sprintf( __( 'Categoría %d', 'temaislabeya' ), $i ),
				'section' => 'islabeya_home',
				'type'    => 'select',
				'choices' => $choices,
			)
		);
	}

	// ---------- Portada: "Oferta del día" (RF-212, ACLARAR-123) ----------
	$wp_customize->add_setting(
		'islabeya_home_day_deal',
		array(
			'default'           => 0,
			'type'              => 'theme_mod',
			'sanitize_callback' => 'islabeya_sanitize_day_deal',
			'transport'         => 'refresh',
		)
	);
	$deal = absint( get_theme_mod( 'islabeya_home_day_deal', 0 ) );
	$wp_customize->add_control(
		'islabeya_home_day_deal',
		array(
			'label'       => __( 'Oferta del día: ID del producto', 'temaislabeya' ),
			'description' => $deal
				/* translators: %s: nombre del producto. */
				? sprintf( __( 'Ahora: %s. Déjalo en 0 para no mostrar la cinta.', 'temaislabeya' ), get_the_title( $deal ) )
				: __( 'El producto que lleva la cinta "Oferta del día" en sus tarjetas. 0 = ninguno.', 'temaislabeya' ),
			'section'     => 'islabeya_home',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0 ),
		)
	);

	// ---------- Pie y contacto ----------
	$wp_customize->add_section(
		'islabeya_footer',
		array(
			'title'       => __( 'Pie y contacto', 'temaislabeya' ),
			'panel'       => 'islabeya',
			'description' => __( 'Datos del pie, del botón de WhatsApp y de los correos.', 'temaislabeya' ),
		)
	);

	$fields   = array(
		'facebook'      => array( __( 'Facebook (URL)', 'temaislabeya' ), 'url', 'esc_url_raw' ),
		'instagram'     => array( __( 'Instagram (URL)', 'temaislabeya' ), 'url', 'esc_url_raw' ),
		'phone'         => array( __( 'Teléfono', 'temaislabeya' ), 'text', 'sanitize_text_field' ),
		'email'         => array( __( 'Correo electrónico', 'temaislabeya' ), 'email', 'sanitize_email' ),
		'address'       => array( __( 'Dirección', 'temaislabeya' ), 'text', 'sanitize_text_field' ),
		'whatsapp'      => array( __( 'WhatsApp (número con prefijo, solo dígitos)', 'temaislabeya' ), 'text', 'islabeya_sanitize_digits' ),
		'whatsapp_text' => array( __( 'Mensaje inicial de WhatsApp', 'temaislabeya' ), 'text', 'sanitize_text_field' ),
	);
	$defaults = islabeya_contact_defaults();

	foreach ( $fields as $key => $field ) {
		$wp_customize->add_setting(
			'islabeya_footer_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'type'              => 'theme_mod',
				'sanitize_callback' => $field[2],
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'islabeya_footer_' . $key,
			array(
				'label'   => $field[0],
				'section' => 'islabeya_footer',
				'type'    => $field[1],
			)
		);
	}

	// ---------- Pantalla de carga (RF-226.CA4; sustituye a los ajustes del preloader) ----------
	$wp_customize->add_section(
		'islabeya_loader',
		array(
			'title'       => __( 'Pantalla de carga', 'temaislabeya' ),
			'panel'       => 'islabeya',
			'description' => __( 'Animación del logo sobre la página mientras carga.', 'temaislabeya' ),
		)
	);
	$wp_customize->add_setting(
		'islabeya_loader_enable',
		array(
			'default'           => true,
			'type'              => 'theme_mod',
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'islabeya_loader_enable',
		array(
			'label'   => __( 'Mostrar la pantalla de carga', 'temaislabeya' ),
			'section' => 'islabeya_loader',
			'type'    => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'islabeya_customize_register' );
