<?php 
/**
 * temaislabeya's functions and definitions
 *
 * @package temaislabeya
 * @since temaislabeya 1.0
 */
add_action('init', function() {
    if (!session_id() && !headers_sent()) {
        session_start();
    }
}, 1);

if ( ! isset( $content_width ) ) {
    $content_width = 1280;
}

if ( ! function_exists( 'temaislabeya_setup' ) ) :
    function temaislabeya_setup() {
        load_theme_textdomain( 'temaislabeya', get_template_directory() . '/languages' );
        add_theme_support( 'automatic-feed-links' );
        add_theme_support( 'post-thumbnails' );
        add_theme_support( 'title-tag' ); // <title> lo pone WordPress (y Yoast): header.php ya no lo imprime (DT-06)
        register_nav_menus( array(
            'primary'   => __( 'Primary Menu', 'temaislabeya' ),
            'secondary' => __( 'Secondary Menu', 'temaislabeya' ),
        ) );
        add_theme_support( 'post-formats', array( 'aside', 'gallery', 'quote', 'image', 'video' ) );
    }
endif;
add_action( 'after_setup_theme', 'temaislabeya_setup' );

// Definir constante para la ruta del tema
define('THEME_DIR', get_template_directory());

// Incluir todos los archivos de la carpeta inc
foreach (glob(THEME_DIR . '/inc/*.php') as $file) {
    require_once $file;
}




/**
 * Compatibilidad con WooCommerce
 */
function temaislabeya_add_woocommerce_support() {
    add_theme_support( 'woocommerce' );
}
add_action( 'after_setup_theme', 'temaislabeya_add_woocommerce_support' );

/**
 * Hooks de productos
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);

add_action('woocommerce_before_main_content', 'temaislabeya_wrapper_start', 10);
add_action('woocommerce_after_main_content', 'temaislabeya_wrapper_end', 10);

function temaislabeya_wrapper_start() {
    echo '<section class="productos-frontend">';
}
function temaislabeya_wrapper_end() {
    echo '</section>';
}

/**
 * Configuraciones para imagenes de woocommerce
 */
add_theme_support( 'woocommerce', array(
    'thumbnail_image_width'         => 200,  // Miniatura del catálogo (grids de tienda)
    'gallery_thumbnail_image_width' => 100,  // Miniaturas de la galería (debajo de imagen principal)
    'single_image_width'            => 600,  // Imagen grande en la página del producto
) );

/**
 * Función auxiliar para formatear precio con partes separadas
 */
function islabeya_formatear_precio_con_partes( $precio ) {
    $precio_str = number_format( $precio, 2, ',', '.' );
    $partes = explode( ',', $precio_str );
    
    $parte_entera = $partes[0];
    $decimales = $partes[1];
    
    $partes_entera = explode( '.', $parte_entera );
    $miles = isset( $partes_entera[0] ) ? $partes_entera[0] : '';
    $cientos = isset( $partes_entera[1] ) ? $partes_entera[1] : '';
    
    $html = '<span class="precio-miles">€' . esc_html( $miles ) . '</span>';
    if ( $cientos ) {
        $html .= '<span class="precio-punto">.</span>';
        $html .= '<span class="precio-cientos">' . esc_html( $cientos ) . '</span>';
    }
    $html .= '<span class="precio-decimal">,' . esc_html( $decimales ) . '</span>';
    
    return $html;
}

/**
 * Cambiar el número de productos relacionados mostrados
 */
function islabeya_related_products_args( $args ) {
    $args['posts_per_page'] = 10;
    $args['columns']        = 4;
    return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'islabeya_related_products_args', 20 );


/**
 * Convierte nombre de color a hexadecimal
 */
function islabeya_get_color_hex( $color_name ) {
    $colors = array(
        'amarillo'  => '#FFFF00',
        'azul'      => '#0000FF',
        'beige'     => '#F5F5DC',
        'naranja'   => '#FFA500',
        'negro'     => '#000000',
        'rojo'      => '#FF0000',
        'rosa'      => '#FFC0CB',
        'verde'     => '#00FF00',
        'verde claro' => '#90EE90',
        'verde oscuro' => '#006400',
        'gris'      => '#808080',
        'blanco'    => '#FFFFFF',
        'morado'    => '#800080',
        'carmelita'      => '#8B4513',
        'dorado'    => '#FFD700',
        'plateado'  => '#C0C0C0',
        'carmelita-oscuro'  => '#3e0000', 
    );
    
    $color_name_lower = strtolower( trim( $color_name ) );
    return isset( $colors[ $color_name_lower ] ) ? $colors[ $color_name_lower ] : false;
}

/**
 * Eliminar las pestañas de productos para mostrarlas por separado
 */
add_filter( 'woocommerce_product_tabs', 'islabeya_eliminar_tabs_producto', 98 );

function islabeya_eliminar_tabs_producto( $tabs ) {
    unset( $tabs['description'] );
    unset( $tabs['additional_information'] );
    unset( $tabs['reviews'] );
    return $tabs;
}



/**
 * Cambia el número de productos mostrados por página
 */
add_filter( 'loop_shop_per_page', 'cambiar_productos_por_pagina', 20 );
function cambiar_productos_por_pagina( $productos_por_pagina ) {
    return 20;
} 

/**
 * Desactivar la plantilla responsive de YITH Wishlist
 */
add_filter( 'yith_wcwl_is_wishlist_responsive', '__return_false' );

/**
 * Personalizar la paginación de Dokan
 */
add_filter( 'dokan_pagination_args', 'islabeya_customize_dokan_pagination', 10, 1 );
function islabeya_customize_dokan_pagination( $args ) {
    $args['prev_text'] = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $args['next_text'] = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    return $args;
}

/**
 * Forzar el uso de nuestra plantilla my-account.php
 */
add_filter( 'template_include', 'forzar_plantilla_my_account', 99 );
function forzar_plantilla_my_account( $template ) {
    if ( is_account_page() && ! is_user_logged_in() ) {
        $new_template = get_stylesheet_directory() . '/woocommerce/myaccount/my-account.php';
        if ( file_exists( $new_template ) ) {
            return $new_template;
        }
    }
    return $template;
}

/**
 * Return password policy violations for authentication forms.
 *
 * @param string $password Password to validate.
 * @return string[]
 */
function islabeya_password_policy_errors( $password ) {
    if ( '' === $password ) {
        return array( __( 'Escribe una contraseña.', 'woocommerce' ) );
    }

    $rules = array(
        'length'    => array( preg_match( '/^.{8,}$/us', $password ), __( 'La contraseña debe tener al menos 8 caracteres.', 'woocommerce' ) ),
        'uppercase' => array( preg_match( '/\p{Lu}/u', $password ), __( 'La contraseña debe incluir una letra mayúscula.', 'woocommerce' ) ),
        'lowercase' => array( preg_match( '/\p{Ll}/u', $password ), __( 'La contraseña debe incluir una letra minúscula.', 'woocommerce' ) ),
        'number'    => array( preg_match( '/\p{N}/u', $password ), __( 'La contraseña debe incluir un número.', 'woocommerce' ) ),
        'symbol'    => array( preg_match( '/[^\p{L}\p{N}\s]/u', $password ), __( 'La contraseña debe incluir un símbolo, por ejemplo ! o #.', 'woocommerce' ) ),
    );

    $errors = array();
    foreach ( $rules as $rule ) {
        if ( 1 !== $rule[0] ) {
            $errors[] = $rule[1];
        }
    }

    return $errors;
}

/** Enforce the same password policy when WooCommerce resets a password. */
add_action( 'validate_password_reset', 'islabeya_validate_password_reset_policy', 10, 2 );
function islabeya_validate_password_reset_policy( $errors, $user ) {
    if ( ! ( $errors instanceof WP_Error ) || ! isset( $_POST['password_1'] ) || ! is_string( $_POST['password_1'] ) ) {
        return;
    }

    foreach ( islabeya_password_policy_errors( $_POST['password_1'] ) as $index => $message ) {
        $errors->add( 'islabeya_password_policy_' . $index, $message );
    }
}



// ============================================
// CHECKOUT: SIMPLIFICAR CAMPOS Y DEFINIR VALORES POR DEFECTO
// ============================================

/**
 * 0. Ordenar campos de dirección estándar usando woocommerce_default_address_fields
 * Este filtro se ejecuta antes de que las configuraciones locales sobrescriban las priorities,
 * lo que garantiza que el ordenamiento funcione correctamente.
 */
add_filter( 'woocommerce_default_address_fields', 'islabeya_default_address_fields_order', 9999 );
function islabeya_default_address_fields_order( $fields ) {
    // Orden para campos de dirección estándar (aplica a billing y shipping)
    // Orden deseado: Nombre, Apellidos, Dirección, Población, Provincia, Código Postal, País
    $address_fields_order = [
        'first_name'  => 10,
        'last_name'   => 20,
        'address_1'   => 90,
        'city'        => 70,
        'state'       => 60,
        'postcode'    => 80,
        'country'     => 50,
    ];

    foreach ( $address_fields_order as $field_key => $priority ) {
        if ( isset( $fields[ $field_key ] ) ) {
            $fields[ $field_key ]['priority'] = $priority;
        }
    }

    // Textos de la REF (RF-224). Al pasar por aquí también son los del locale, así que el JS de direcciones de
    // WooCommerce no los cambia al elegir país.
    $address_labels = [
        'first_name' => [ __( 'Nombre', 'temaislabeya' ), __( 'Ej. María', 'temaislabeya' ) ],
        'last_name'  => [ __( 'Apellidos', 'temaislabeya' ), __( 'Ej. González Pérez', 'temaislabeya' ) ],
        'country'    => [ __( 'País', 'temaislabeya' ), '' ],
        'state'      => [ __( 'Provincia', 'temaislabeya' ), '' ],
        'city'       => [ __( 'Municipio', 'temaislabeya' ), '' ],
        'address_1'  => [ __( 'Dirección', 'temaislabeya' ), __( 'Calle, número, entre calles', 'temaislabeya' ) ],
    ];
    foreach ( $address_labels as $field_key => $texts ) {
        if ( isset( $fields[ $field_key ] ) ) {
            $fields[ $field_key ]['label']       = $texts[0];
            $fields[ $field_key ]['placeholder'] = $texts[1];
        }
    }

    return $fields;
}

/**
 * 1. Simplificar campos de facturación y envío
 * - Mantiene solo los campos "esenciales".
 * - Marca como obligatorios los campos definidos.
 * - Asigna priorities solo para campos personalizados (email, phone, identity_card, house_number).
 * - Incluye funcionalidad de ajuste de required según tipo de envío.
 */
add_filter( 'woocommerce_checkout_fields', 'custom_override_checkout_fields', 9999 );
function custom_override_checkout_fields( $fields ) {
    // --- Campos de facturación (billing) ---
    // Orden: Nombre, Apellidos, Correo, Teléfono, País, Provincia, Población, Código Postal, Dirección, Carnet
    $billing_fields_to_keep = [
        'billing_first_name',
        'billing_last_name',
        'billing_country',
        'billing_state',
        'billing_city',
        'billing_postcode',
        'billing_address_1',
        'billing_phone',
        'billing_email',
        'billing_identity_card'
    ];
    
    // Eliminar todos los campos de facturación excepto los definidos
    foreach ( $fields['billing'] as $field_key => $field ) {
        if ( ! in_array( $field_key, $billing_fields_to_keep ) ) {
            unset( $fields['billing'][$field_key] );
        }
    }
    
    // Asignar priorities solo para campos personalizados (no estándar)
    // Los campos estándar se ordenan en woocommerce_default_address_fields
    $billing_custom_priorities = [
        'billing_email'          => 30,
        'billing_phone'          => 40,
        'billing_identity_card'  => 100,
    ];
    
    foreach ( $billing_custom_priorities as $field_key => $priority ) {
        if ( isset( $fields['billing'][$field_key] ) ) {
            $fields['billing'][$field_key]['priority'] = $priority;
        }
    }
    
    // Marcar campos de facturación como obligatorios
    $required_billing = [
        'billing_first_name',
        'billing_last_name',
        'billing_state',
        'billing_city',
        'billing_address_1',
        'billing_phone',
        'billing_email',
        'billing_identity_card'
    ];
    foreach ( $required_billing as $field_key ) {
        if ( isset( $fields['billing'][$field_key] ) ) {
            $fields['billing'][$field_key]['required'] = true;
        }
    }
    
    // País: select, por defecto CU (editable si se agregan más países)
    if ( isset( $fields['billing']['billing_country'] ) ) {
        $fields['billing']['billing_country']['type']     = 'country';
        $fields['billing']['billing_country']['required'] = true;
        $fields['billing']['billing_country']['class']    = [ 'form-row-wide' ];
        $fields['billing']['billing_country']['default']  = 'CU';
    }
    
    // Agregar atributos data-* para validación global (validaciones.js)
    // Todos los campos tienen data-required para validación por pasos
    if ( isset( $fields['billing']['billing_first_name'] ) ) {
        $fields['billing']['billing_first_name']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['billing']['billing_last_name'] ) ) {
        $fields['billing']['billing_last_name']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['billing']['billing_country'] ) ) {
        $fields['billing']['billing_country']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['billing']['billing_state'] ) ) {
        $fields['billing']['billing_state']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['billing']['billing_city'] ) ) {
        $fields['billing']['billing_city']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    // El código postal lo pone el servidor (RF-041.CA4): va oculto y sin validación del cliente.
    if ( isset( $fields['billing']['billing_postcode'] ) ) {
        $fields['billing']['billing_postcode']['type'] = 'hidden';
    }
    if ( isset( $fields['billing']['billing_address_1'] ) ) {
        $fields['billing']['billing_address_1']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['billing']['billing_email'] ) ) {
        $fields['billing']['billing_email']['custom_attributes'] = [
            'data-required' => 'true',
            'data-email'    => 'true',
        ];
    }
    if ( isset( $fields['billing']['billing_phone'] ) ) {
        $fields['billing']['billing_phone']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['shipping']['shipping_phone'] ) ) {
        $fields['shipping']['shipping_phone']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    
    // --- Campos de envío (shipping) ---
    // Orden: Nombre, Apellidos, Carnet, Teléfono, País, Provincia, Población, Código Postal, Dirección, Nº Casa/Edificio
    $shipping_fields_to_keep = [
        'shipping_first_name',
        'shipping_last_name',
        'shipping_country',
        'shipping_state',
        'shipping_city',
        'shipping_postcode',
        'shipping_address_1',
        'shipping_house_number',
        'shipping_phone',
        'shipping_identity_card',
    ];
    
    // Eliminar todos los campos de envío excepto los definidos
    foreach ( $fields['shipping'] as $field_key => $field ) {
        if ( ! in_array( $field_key, $shipping_fields_to_keep ) ) {
            unset( $fields['shipping'][$field_key] );
        }
    }
    
    // Asignar priorities solo para campos personalizados (no estándar)
    // Los campos estándar se ordenan en woocommerce_default_address_fields
    $shipping_custom_priorities = [
        'shipping_phone'          => 25,
        'shipping_identity_card'  => 30,
        'shipping_house_number'   => 100,
    ];
    
    foreach ( $shipping_custom_priorities as $field_key => $priority ) {
        if ( isset( $fields['shipping'][$field_key] ) ) {
            $fields['shipping'][$field_key]['priority'] = $priority;
        }
    }
    
    // Ajustar campos required según tipo de envío (funcionalidad unificada de checkout-pasos.php)
    $necesita_envio = function_exists( 'islabeya_carrito_necesita_envio_domicilio' ) ? islabeya_carrito_necesita_envio_domicilio() : true;
    if ( ! $necesita_envio ) {
        // Solo recogida → los campos de envío dejan de ser obligatorios
        if ( ! empty( $fields['shipping'] ) && is_array( $fields['shipping'] ) ) {
            foreach ( $fields['shipping'] as $key => $field ) {
                if ( isset( $fields['shipping'][ $key ]['required'] ) ) {
                    $fields['shipping'][ $key ]['required'] = false;
                }
            }
        }
    } else {
        // Con envío → marcar campos de envío como obligatorios
        $required_shipping = [
            'shipping_first_name',
            'shipping_last_name',
            'shipping_state',
            'shipping_city',
            'shipping_address_1',
            'shipping_house_number',
            'shipping_phone',
            'shipping_identity_card',
        ];
        foreach ( $required_shipping as $field_key ) {
            if ( isset( $fields['shipping'][$field_key] ) ) {
                $fields['shipping'][$field_key]['required'] = true;
            }
        }
    }
    
    // País: select, por defecto CU
    if ( isset( $fields['shipping']['shipping_country'] ) ) {
        // Siempre Cuba (la tienda solo envía allí): oculto; el valor lo fija default_values_for_required_fields().
        $fields['shipping']['shipping_country']['type']     = 'hidden';
        $fields['shipping']['shipping_country']['required'] = false;
        $fields['shipping']['shipping_country']['default']  = 'CU';
    }

    // Agregar atributos data-* para validación global (validaciones.js)
    // Todos los campos tienen data-required para validación por pasos
    if ( isset( $fields['shipping']['shipping_first_name'] ) ) {
        $fields['shipping']['shipping_first_name']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['shipping']['shipping_last_name'] ) ) {
        $fields['shipping']['shipping_last_name']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['shipping']['shipping_state'] ) ) {
        $fields['shipping']['shipping_state']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['shipping']['shipping_city'] ) ) {
        $fields['shipping']['shipping_city']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }
    if ( isset( $fields['shipping']['shipping_postcode'] ) ) {
        $fields['shipping']['shipping_postcode']['type'] = 'hidden';
    }
    if ( isset( $fields['shipping']['shipping_address_1'] ) ) {
        $fields['shipping']['shipping_address_1']['custom_attributes'] = [
            'data-required' => 'true',
        ];
    }

// --- Agregar campo 'teléfono' al envío (no es un campo por defecto de WooCommerce) ---
    $fields['shipping']['shipping_phone'] = array(
        'label'       => __( 'Teléfono', 'islabeya' ),
        'placeholder' => __( 'Número de teléfono', 'islabeya' ),
        'type'        => 'tel',
        'required'    => $necesita_envio,
        'class'       => array( 'form-row-wide' ),
        'clear'       => true,
        'validate'    => array( 'phone' ),
        'priority'    => 25,
        // Atributos para el sistema de validación global (validaciones.js)
        'custom_attributes' => array(
            'data-required' => 'true',
            'inputmode'     => 'tel',
        ),
    );

// --- Agregar campo personalizado 'número de casa / edificio y apartamento' al envío ---
    $fields['shipping']['shipping_house_number'] = [
        'label'       => __( 'Número de casa / Edificio y apartamento', 'islabeya' ),
        'placeholder' => __( 'Ej: Edificio 12, Apto 3', 'islabeya' ),
        'type'        => 'text',
        'required'    => $necesita_envio,
        'class'       => ['form-row-wide'],
        'clear'       => true,
        // Atributos para el sistema de validación global (validaciones.js)
        'custom_attributes' => [
            'data-required' => 'true',
        ]
    ];

// --- Agregar campo personalizado 'carnet de identidad' al envío ---
    $fields['shipping']['shipping_identity_card'] = [
        'label'       => __( 'Carnet de Identidad', 'islabeya' ),
        'placeholder' => __( 'Número de carnet de identidad', 'islabeya' ),
        'type'        => 'text',
        'required'    => $necesita_envio,
        'class'       => ['form-row-wide'],
        'clear'       => true,
        // Atributos para el sistema de validación global (validaciones.js)
        'custom_attributes' => [
            'data-required'   => 'true',
            'data-numeric'    => 'true',
            'data-length'     => '11',
            'inputmode'       => 'numeric',
            'pattern'         => '[0-9]*',
            'maxlength'       => '11',
        ]
    ];

    // El campo Carnet de Identidad SOLO aparece en facturación cuando NO se muestra
    // el formulario de envío (es decir, cuando todo el carrito es de recogida local).
    // Si hay envío a domicilio, el carnet se pide en el paso de Envío (shipping_identity_card).
    $necesita_envio = function_exists( 'islabeya_carrito_necesita_envio_domicilio' ) ? islabeya_carrito_necesita_envio_domicilio() : true;
    if ( ! $necesita_envio && ! isset( $fields['billing']['billing_identity_card'] ) ) {
        $fields['billing']['billing_identity_card'] = [
            'label'       => __( 'Carnet de Identidad', 'islabeya' ),
            'placeholder' => __( 'Número de carnet de identidad', 'islabeya' ),
            'type'        => 'text',
            'required'    => true,
            'class'       => ['form-row-wide'],
            'clear'       => true,
            // Atributos para el sistema de validación global (validaciones.js)
            'custom_attributes' => [
                'data-required'   => 'true',
                'data-numeric'    => 'true',
                'data-length'     => '11',
                'inputmode'       => 'numeric',
                'pattern'         => '[0-9]*',
                'maxlength'       => '11',
            ]
        ];
    }

    // Provincia y municipio de envío en la misma fila (REF: .ib-pmrow).
    foreach ( [ 'shipping_state' => 'form-row-first', 'shipping_city' => 'form-row-last' ] as $field_key => $row_class ) {
        if ( isset( $fields['shipping'][ $field_key ] ) ) {
            $fields['shipping'][ $field_key ]['class'] = [ $row_class, 'address-field', 'update_totals_on_change' ];
        }
    }

    // Textos de cada paso (REF): los del destinatario dejan claro quién recibe.
    $custom_labels = [
        'billing_email'          => [ 'billing', __( 'Correo electrónico', 'temaislabeya' ), 'nombre@correo.com' ],
        'billing_phone'          => [ 'billing', __( 'Teléfono', 'temaislabeya' ), '5 123 4567' ],
        'billing_identity_card'  => [ 'billing', __( 'Carnet de identidad', 'temaislabeya' ), '' ],
        'shipping_state'         => [ 'shipping', __( 'Provincia de envío', 'temaislabeya' ), '' ],
        'shipping_first_name'    => [ 'shipping', __( 'Nombre del destinatario', 'temaislabeya' ), '' ],
        'shipping_last_name'     => [ 'shipping', __( 'Apellidos del destinatario', 'temaislabeya' ), '' ],
        'shipping_phone'         => [ 'shipping', __( 'Teléfono del destinatario', 'temaislabeya' ), '5 123 4567' ],
        'shipping_identity_card' => [ 'shipping', __( 'Carnet del destinatario', 'temaislabeya' ), '' ],
    ];
    foreach ( $custom_labels as $field_key => $texts ) {
        if ( isset( $fields[ $texts[0] ][ $field_key ] ) ) {
            $fields[ $texts[0] ][ $field_key ]['label'] = $texts[1];
            if ( '' !== $texts[2] ) {
                $fields[ $texts[0] ][ $field_key ]['placeholder'] = $texts[2];
            }
        }
    }

    // Paso 2 (T045): la provincia de envío va primero y el destinatario después de la dirección.
    $shipping_order = [
        'shipping_country'       => 5,
        'shipping_state'         => 10,
        'shipping_city'          => 20,
        'shipping_address_1'     => 30,
        'shipping_house_number'  => 40,
        'shipping_first_name'    => 50,
        'shipping_last_name'     => 60,
        'shipping_phone'         => 70,
        'shipping_identity_card' => 80,
        'shipping_postcode'      => 90,
    ];
    foreach ( $shipping_order as $field_key => $priority ) {
        if ( isset( $fields['shipping'][ $field_key ] ) ) {
            $fields['shipping'][ $field_key ]['priority'] = $priority;
        }
    }

    return $fields;
}



/**
 * 2. Definir valores por defecto para campos ocultos.
 *    Esto asegura que las pasarelas de pago reciban toda la información necesaria.
 */
add_filter( 'woocommerce_checkout_get_value', 'default_values_for_required_fields', 10, 2 );
function default_values_for_required_fields( $value, $input ) {
    $is_empty_value = ( null === $value || '' === $value || '0' === $value );

    if ( 'shipping_country' === $input ) {
        return 'CU';
    }

    if ( 'billing_country' === $input && ! $is_empty_value ) {
        return $value;
    }

    if ( in_array( $input, array( 'billing_state', 'shipping_state' ), true ) && ! $is_empty_value ) {
        return $value;
    }

    if ( 'billing_country' === $input && $is_empty_value ) {
        return 'CU';
    }

    return $value;
}

add_action( 'woocommerce_checkout_create_order', 'islabeya_forzar_envio_cuba_en_orden', 20, 2 );
function islabeya_forzar_envio_cuba_en_orden( $order, $data ) {
    $order->set_shipping_country( 'CU' );

    if ( isset( WC()->customer ) ) {
        WC()->customer->set_shipping_country( 'CU' );
    }
}

/**
 * 3. Texto del botón de pago como la REF: «Confirmar pedido» (el importe ya está en el resumen, D3).
 */
add_filter(
    'woocommerce_order_button_text',
    static function () {
        return __( 'Confirmar pedido', 'temaislabeya' );
    }
);

// ============================================
// GUARDAR DATOS DE ENVÍO PERSONALIZADOS EN EL PEDIDO
// (Carnet de Identidad y Número de casa)
// ============================================

/**
 * Guarda el Carnet de Identidad como meta de la orden y como parte
 * de la dirección de envío para mostrarlo en todas las vistas.
 */
add_action( 'woocommerce_checkout_update_order_meta', 'islabeya_guardar_campos_envio', 20, 1 );
function islabeya_guardar_campos_envio( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( '[IslaBeya checkout] billing_country=' . ( isset( $_POST['billing_country'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) : '' ) . ' shipping_country=' . ( isset( $_POST['shipping_country'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_country'] ) ) : '' ) );
        error_log( '[IslaBeya checkout] billing_state=' . ( isset( $_POST['billing_state'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_state'] ) ) : '' ) . ' shipping_state=' . ( isset( $_POST['shipping_state'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_state'] ) ) : '' ) );
        error_log( '[IslaBeya checkout] billing_city=' . ( isset( $_POST['billing_city'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) : '' ) . ' shipping_city=' . ( isset( $_POST['shipping_city'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_city'] ) ) : '' ) );
    }

// --- Carnet de Identidad (envío) ---
    if ( ! empty( $_POST['shipping_identity_card'] ) || $order->get_meta( '_shipping_identity_card' ) ) {
        $carnet = isset( $_POST['shipping_identity_card'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_identity_card'] ) ) : $order->get_meta( '_shipping_identity_card' );
        $carnet = preg_replace( '/[^0-9]/', '', $carnet );
        $order->update_meta_data( '_shipping_identity_card', $carnet );
        $order->update_meta_data( '_shipping_carnet', $carnet ); // alias interno
    }

    // --- Carnet de Identidad (facturación) ---
    // Se usa cuando NO hay paso de envío (pedido solo de recogida local): el carnet
    // se pide en el bloque de facturación (billing_identity_card).
    if ( ! empty( $_POST['billing_identity_card'] ) || $order->get_meta( '_billing_identity_card' ) ) {
        $carnet_billing = isset( $_POST['billing_identity_card'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_identity_card'] ) ) : $order->get_meta( '_billing_identity_card' );
        $carnet_billing = preg_replace( '/[^0-9]/', '', $carnet_billing );
        $order->update_meta_data( '_billing_identity_card', $carnet_billing );
        $order->update_meta_data( '_billing_carnet', $carnet_billing ); // alias interno
    }

    // --- Número de casa / Edificio y apartamento ---
    if ( ! empty( $_POST['shipping_house_number'] ) || $order->get_meta( '_shipping_house_number' ) ) {
        $house = isset( $_POST['shipping_house_number'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_house_number'] ) ) : $order->get_meta( '_shipping_house_number' );
        $order->update_meta_data( '_shipping_house_number', $house );
    }


    $order->save();
}

/**
 * Actualizar manualmente la dirección del pedido con el nº de casa/edificio
 * y carnet cuando se actualiza el pedido (para coherencia en la vista).
 */
add_action( 'woocommerce_checkout_create_order_shipping_item', 'islabeya_agregar_campos_envio_a_item', 10, 4 );
function islabeya_agregar_campos_envio_a_item( $item, $package_key, $package, $order ) {
    // Sin implementación por ítem; la meta queda a nivel de pedido.
    return;
}

/**
 * Redirigir /my-account/ a /mi-cuenta/
 */
add_action( 'template_redirect', 'islabeya_redirect_my_account_to_mi_cuenta' );
function islabeya_redirect_my_account_to_mi_cuenta() {
    if ( strpos( $_SERVER['REQUEST_URI'], '/my-account/' ) !== false ) {
        $new_url = str_replace( '/my-account/', '/mi-cuenta/', $_SERVER['REQUEST_URI'] );
        wp_redirect( home_url( $new_url ), 301 );
        exit;
    }
}

// ============================================
// PRODUCTO VARIABLE: “Disponible para reserva”
// Reemplazar por texto más llamativo
// ============================================
add_filter('woocommerce_available_variation', function ($data, $product, $variation) {
    if (!isset($data['availability_html'])) {
        return $data;
    }

    if (!is_string($data['availability_html'])) {
        return $data;
    }
    $data['availability_html'] = str_replace(
        'Disponible para reserva',
        'No disponible por ahora. Puede reservar el producto',
        $data['availability_html']
    );

    return $data;
}, 20, 3);


/**
 * Muestra el campo 'Carnet de identidad' en los detalles del pedido en el admin.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'mostrar_carnet_en_pedido_admin', 10, 1 );
function mostrar_carnet_en_pedido_admin( $order ) {
    // Reemplaza 'carnet_identidad' con el nombre de tu campo (meta key)
    $carnet = islabeya_order_carnet( $order );
    if ( ! empty( $carnet ) ) {
        echo '<p><strong>' . esc_html__( 'Carnet de identidad', 'textdomain' ) . ':</strong> ' . esc_html( $carnet ) . '</p>';
    }
}

/**
 * Muestra el campo en el email de confirmación del pedido.
 */
add_action( 'woocommerce_email_after_order_table', 'mostrar_carnet_en_email', 20, 4 );
function mostrar_carnet_en_email( $order, $sent_to_admin, $plain_text, $email ) {
    // El carnet solo va a la tienda, nunca al cliente (AU-17).
    if ( ! $sent_to_admin ) {
        return;
    }
    $carnet = islabeya_order_carnet( $order );
    if ( ! empty( $carnet ) ) {
        echo '<p><strong>' . esc_html__( 'Carnet de identidad', 'textdomain' ) . ':</strong> ' . esc_html( $carnet ) . '</p>';
    }
}

/**
 * Agregar CSS y JS
 */
function add_assets() {
    
    // ============================================
    // CSS GLOBALES (siempre se cargan)
    // ============================================
    wp_enqueue_style( 'style', get_stylesheet_uri() );
    wp_enqueue_style( 'temaislabeya_style_main', get_template_directory_uri() . '/assets/css/styles.css' );


    // lista-tiendas: cargar solo en páginas de vendedores (optimización LCP)
    if ( is_page( 'vendedores' ) || is_page( 'store-listing' ) ) {
        wp_enqueue_style( 'temaislabeya_lista-tiendas', get_template_directory_uri() . '/assets/css/lista-tiendas.css' );
    }
    
    // ============================================
    // SISTEMA DE VALIDACIÓN GLOBAL (CSS + JS)
    // Se carga en páginas con formularios .isla-form
    // ============================================
    // El checkout por pasos valida en el servidor (checkout-pasos.js): validaciones.js no se carga ahí.
    if ( ( is_checkout() && ! islabeya_is_checkout_form() ) || is_account_page() || is_page( 'registro' ) || is_page( 'lost-password' ) || is_page( 'login' ) ) {
        wp_enqueue_style( 'islabeya-validaciones', get_template_directory_uri() . '/assets/css/validaciones.css', array(), '1.0' );
        wp_enqueue_script( 'islabeya-validaciones', get_template_directory_uri() . '/assets/js/validaciones.js', array( 'jquery' ), '1.0', true );
    }
    
    // ============================================
    // CSS CONDICIONALES (solo en páginas específicas)
    // ============================================

    // Páginas legales y genéricas: legal.css (inc/pages.php, T040).

    // Seguimiento de Pedido
    if ( is_page('order-tracking') ) {
        wp_enqueue_style(
            'temaislabeya_seguimiento-pedido',
            get_template_directory_uri() . '/assets/css/seguimiento-pedido.css',
            array(),
            '1.0'
        );
    }
    
    // Portada: la del rediseño (inc/home.php, T034).
    
    // Listados: los del rediseño (inc/catalog-filters.php, T036).


    
    // Páginas de mi cuenta (solo si el usuario está logeado)
    if ( is_account_page() && is_user_logged_in() ) {
        wp_enqueue_style( 'temaislabeya_mi-cuenta', get_template_directory_uri() . '/assets/css/mi-cuenta.css' );
    }

    // Registro / lost password (no condicionado por login)
    if ( is_account_page() || is_page( 'registro' ) || is_page( 'lost-password' ) ) {
        wp_enqueue_style( 'temaislabeya_registro', get_template_directory_uri() . '/assets/css/registro.css' );
    }

    
    // Panel del vendedor de Dokan (la tienda pública es un listado del rediseño, T037).
    if ( function_exists( 'dokan_is_seller_dashboard' ) && dokan_is_seller_dashboard() ) {
        wp_enqueue_style( 'temaislabeya_tienda-dokan', get_template_directory_uri() . '/assets/css/tienda-dokan.css' );
        wp_enqueue_style( 'temaislabeya_dokan', get_template_directory_uri() . '/assets/css/dokan.css' );
        wp_enqueue_style( 'temaislabeya_card-productos', get_template_directory_uri() . '/assets/css/card-productos.css' );
    }
    
    // Página de lista de vendedores (shortcode dokan-stores)
    if ( is_page( 'vendedores' ) || is_page( 'store-listing' ) ) {
        
    }
    
    // Página de wishlist (YITH)
    if ( is_page( 'wishlist' ) || ( function_exists( 'is_wishlist' ) && is_wishlist() ) ) {
        wp_enqueue_style( 'temaislabeya_favoritos', get_template_directory_uri() . '/assets/css/favoritos.css' );
        wp_enqueue_style( 'temaislabeya_card-productos', get_template_directory_uri() . '/assets/css/card-productos.css' );
    }
    
// Checkout y páginas de FunnelKit
    if ( is_checkout() || ( function_exists( 'is_wffn_funnel_page' ) && is_wffn_funnel_page() ) ) {
        // Nuevo checkout 3 pasos (solo en checkout nativo, no FunnelKit)
        if ( islabeya_is_checkout_form() && ! ( function_exists( 'is_wffn_funnel_page' ) && is_wffn_funnel_page() ) ) {
            wp_enqueue_style( 'islabeya-checkout', get_template_directory_uri() . '/assets/css/checkout.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/checkout.css' ) );
            wp_enqueue_script( 'islabeya-checkout-nuevo-js', get_template_directory_uri() . '/assets/js/checkout-pasos.js', array( 'jquery', 'wc-checkout' ), islabeya_asset_version( 'assets/js/checkout-pasos.js' ), true );
        } elseif ( is_checkout() ) {
            // Pago y gracias: siguen con su hoja hasta T047 (usan las clases de resumen de envío).
            wp_enqueue_style( 'islabeya-checkout-nuevo', get_template_directory_uri() . '/assets/css/checkout-nuevo.css', array(), '1.0' );
        }
    }

    // Páginas de PAGO / RECIBO / GRACIAS (2 columnas, mismas clases que el checkout)
    if ( is_checkout() || is_order_received_page() || is_checkout_pay_page() ) {
        wp_enqueue_style( 'islabeya-checkout-gracias', get_template_directory_uri() . '/assets/css/checkout-gracias.css', array(), '1.0' );
    }
    
    // ============================================
    // INTEL TEL INPUT (solo en mi cuenta y registro; el checkout usa el selector de T053)
    // ============================================
    if ( is_account_page() || is_page( 'registro' ) ) {
        wp_enqueue_style( 'intl-tel-input', 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css', array(), '17.0.8' );
    }
    
    // ============================================
    // SCRIPTS GLOBALES
    // ============================================ 
    
    // ============================================
    // SCRIPTS CONDICIONALES
    // ============================================

// Portada: la del rediseño (inc/home.php, T034).
    
    
    // Scripts de mi cuenta, registro, lost password
    if ( is_account_page() || is_page( 'registro' ) || is_page( 'lost-password' ) ) {
        wp_enqueue_script( 'temaislabeya-script-formulario-registro-sesion', get_template_directory_uri() . '/assets/js/formulario-registro-sesion.js', array(), false, true );
        wp_enqueue_script( 'temaislabeya-script-mi-cuenta', get_template_directory_uri() . '/assets/js/mi-cuenta.js', array(), false, true );
    }

    
    // ============================================
    // INTEL TEL INPUT (solo en mi cuenta y registro; el checkout usa el selector de T053)
    // ============================================
    if ( is_account_page() || is_page( 'registro' ) ) {
        wp_enqueue_script( 'intl-tel-input', 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js', array(), '17.0.8', true );
        wp_enqueue_script( 'intl-tel-input-utils', 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js', array('intl-tel-input'), '17.0.8', true );
        wp_enqueue_script( 'islabeya-registro', get_template_directory_uri() . '/assets/js/registro.js', array('intl-tel-input'), '1.0.0', true );
    }
}
add_action('wp_enqueue_scripts', 'add_assets');

// ============================================
// OPTIMIZACIÓN: Agregar defer a scripts no críticos
// ============================================
add_filter( 'script_loader_tag', 'islabeya_add_defer_to_scripts', 10, 2 );
function islabeya_add_defer_to_scripts( $tag, $handle ) {
    // Scripts que pueden tener defer (no críticos para el renderizado inicial)
    $defer_scripts = array(
        'temaislabeya-script-card-productos',
        'temaislabeya-script-formulario-registro-sesion',
        'temaislabeya-script-mi-cuenta',
    );

    if ( in_array( $handle, $defer_scripts ) ) {
        return str_replace( ' src', ' defer src', $tag );
    }

    return $tag;
}


