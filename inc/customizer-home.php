<?php
/**
 * Personalizador: panel "IslaBeya" con las secciones "Pie y contacto" y "Pantalla de carga".
 * La sección "Portada" se añade en F2 (RF-204 a RF-210).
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
