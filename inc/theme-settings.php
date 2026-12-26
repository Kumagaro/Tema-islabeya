<?php
/**
 * Ajustes del tema (menú "IslaBeya", `manage_options`): pestañas "Entregas" (RF-067) y "Envíos especiales" (RF-068).
 * Settings API con `sanitize_callback`: si algo no valida se rechaza con un aviso y se conservan los valores anteriores.
 * Las reglas se editan sin JS: fila vacía para añadir, casilla "Quitar" y campo numérico de orden (la prioridad).
 *
 * @see RF-021 (R2), RF-067, RF-068 (spec 001); T063, T064
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_OPT_DAYS  = 'islabeya_delivery_days';
const ISLABEYA_OPT_RULES = 'islabeya_carrier_rules';
const ISLABEYA_MAX_DAYS  = 365;

/**
 * Plazo de entrega general en días naturales (RF-067). Valores iniciales: 60 y 90.
 *
 * @return array{min:int,max:int}
 */
function islabeya_delivery_days() {
	$opt = get_option( ISLABEYA_OPT_DAYS, array() );
	return array(
		'min' => isset( $opt['min'] ) ? (int) $opt['min'] : 60,
		'max' => isset( $opt['max'] ) ? (int) $opt['max'] : 90,
	);
}

/**
 * Reglas de transportista, en orden de prioridad (RF-068). Sin opción guardada, la regla inicial de motos.
 *
 * @return array[] Cada una: active, category (term_id), carrier, badge, description, coverage, min, max (int|null), excluded (int[]).
 */
function islabeya_carrier_rules() {
	$rules = get_option( ISLABEYA_OPT_RULES, null );
	if ( is_array( $rules ) ) {
		return $rules;
	}
	$motos = get_term_by( 'slug', 'motos', 'product_cat' );
	if ( ! $motos ) {
		return array();
	}
	// RF-068.CA2: transportista y cobertura los fija la spec; insignia y descripción, los textos actuales (a revisar por el aprobador).
	return array(
		array(
			'active'      => true,
			'category'    => $motos->term_id,
			'carrier'     => 'Aerovaradero',
			'badge'       => 'Certificada ISO 9001:2015',
			'description' => 'Empresa cubana especializada en carga aérea con más de 32 años de experiencia, certificada ISO 9001:2015.',
			'coverage'    => 'Hasta las cabeceras de provincia',
			'min'         => null,
			'max'         => null,
			'excluded'    => array(),
		),
	);
}

/**
 * Primera regla activa que encaja con la categoría del producto (o la de un antecesor). Añade `days` (propios o los de RF-067).
 *
 * @param WC_Product|int $product Producto o variación (se usa el producto padre).
 * @return array|null
 */
function islabeya_carrier_rule( $product ) {
	$product = wc_get_product( $product );
	if ( ! $product ) {
		return null;
	}
	$id   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$terms = get_the_terms( $id, 'product_cat' ); // Con caché: wp_get_post_terms consultaba en cada tarjeta.
	$all   = is_array( $terms ) ? wp_list_pluck( $terms, 'term_id' ) : array();
	foreach ( $all as $cat ) {
		$all = array_merge( $all, get_ancestors( $cat, 'product_cat' ) );
	}
	$all = array_map( 'intval', $all );
	foreach ( islabeya_carrier_rules() as $rule ) {
		if ( $rule['active'] && in_array( (int) $rule['category'], $all, true ) ) {
			$rule['days'] = null !== $rule['min'] ? array(
				'min' => $rule['min'],
				'max' => $rule['max'],
			) : islabeya_delivery_days();
			return $rule;
		}
	}
	return null;
}

add_action( 'admin_menu', 'islabeya_settings_menu' );
/** Menú propio del tema. */
function islabeya_settings_menu() {
	add_menu_page( 'IslaBeya', 'IslaBeya', 'manage_options', 'islabeya-ajustes', 'islabeya_settings_page', 'dashicons-store', 58 );
}

add_action( 'admin_init', 'islabeya_settings_register' );
/** Registra las dos opciones, cada una con su saneado. */
function islabeya_settings_register() {
	register_setting( 'islabeya_entregas', ISLABEYA_OPT_DAYS, array( 'sanitize_callback' => 'islabeya_sanitize_days' ) );
	register_setting( 'islabeya_envios', ISLABEYA_OPT_RULES, array( 'sanitize_callback' => 'islabeya_sanitize_rules' ) );
}

/**
 * Valida un par de días (enteros 0-365, mínimo <= máximo).
 *
 * @param mixed $min Mínimo.
 * @param mixed $max Máximo.
 * @return bool
 */
function islabeya_days_valid( $min, $max ) {
	$ok = static function ( $v ) {
		return 1 === preg_match( '/^\d{1,3}$/', (string) $v ) && (int) $v <= ISLABEYA_MAX_DAYS;
	};
	return $ok( $min ) && $ok( $max ) && (int) $min <= (int) $max;
}

/**
 * Saneado de RF-067.
 *
 * @param mixed $input Valor enviado.
 * @return array{min:int,max:int}
 */
function islabeya_sanitize_days( $input ) {
	$input = is_array( $input ) ? $input : array();
	$min   = isset( $input['min'] ) ? trim( (string) $input['min'] ) : '';
	$max   = isset( $input['max'] ) ? trim( (string) $input['max'] ) : '';
	if ( ! islabeya_days_valid( $min, $max ) ) {
		add_settings_error( ISLABEYA_OPT_DAYS, 'dias', 'Los días de entrega deben ser enteros de 0 a 365 y el mínimo no puede superar al máximo. Se conservan los valores anteriores.' );
		return islabeya_delivery_days();
	}
	return array(
		'min' => (int) $min,
		'max' => (int) $max,
	);
}

/**
 * Saneado de RF-068. Un error en cualquier fila rechaza todo y conserva las reglas anteriores.
 *
 * @param mixed $input Filas enviadas.
 * @return array[]
 */
function islabeya_sanitize_rules( $input ) {
	$input  = is_array( $input ) ? array_values( $input ) : array();
	$errors = array();
	$rows   = array();
	foreach ( $input as $i => $row ) {
		if ( ! is_array( $row ) || ! empty( $row['remove'] ) ) {
			continue;
		}
		$cat     = isset( $row['category'] ) ? absint( $row['category'] ) : 0;
		$carrier = isset( $row['carrier'] ) ? sanitize_text_field( $row['carrier'] ) : '';
		if ( ! $cat && '' === $carrier ) {
			continue; // Fila vacía de "añadir".
		}
		$n = 'Regla ' . ( (int) $i + 1 ) . ': ';
		if ( ! $cat || ! term_exists( $cat, 'product_cat' ) ) {
			$errors[] = $n . 'elige una categoría existente.';
		}
		if ( '' === $carrier ) {
			$errors[] = $n . 'indica el transportista.';
		}
		$min = isset( $row['min'] ) && null !== $row['min'] ? trim( (string) $row['min'] ) : '';
		$max = isset( $row['max'] ) && null !== $row['max'] ? trim( (string) $row['max'] ) : '';
		if ( ( '' !== $min || '' !== $max ) && ! islabeya_days_valid( $min, $max ) ) {
			$errors[] = $n . 'rellena los dos plazos (enteros de 0 a 365, mínimo no mayor que máximo) o ninguno.';
		}
		$excluded = array();
		foreach ( (array) ( $row['excluded'] ?? array() ) as $pid ) {
			$term = get_term( absint( $pid ), 'provincia' );
			if ( ! $term || is_wp_error( $term ) || $term->parent ) {
				$errors[] = $n . 'una provincia excluida no existe.';
				break;
			}
			$excluded[] = $term->term_id;
		}
		$rows[] = array(
			'order' => isset( $row['order'] ) && is_numeric( $row['order'] ) ? (int) $row['order'] : $i + 1,
			'rule'  => array(
				'active'      => ! empty( $row['active'] ),
				'category'    => $cat,
				'carrier'     => $carrier,
				'badge'       => isset( $row['badge'] ) ? sanitize_text_field( $row['badge'] ) : '',
				'description' => isset( $row['description'] ) ? sanitize_textarea_field( $row['description'] ) : '',
				'coverage'    => isset( $row['coverage'] ) ? sanitize_text_field( $row['coverage'] ) : '',
				'min'         => '' === $min ? null : (int) $min,
				'max'         => '' === $max ? null : (int) $max,
				'excluded'    => $excluded,
			),
		);
	}
	if ( $errors ) {
		foreach ( $errors as $e ) {
			add_settings_error( ISLABEYA_OPT_RULES, 'regla', $e );
		}
		add_settings_error( ISLABEYA_OPT_RULES, 'regla-conservadas', 'No se guardó nada: se conservan las reglas anteriores.' );
		return islabeya_carrier_rules();
	}
	$keys = array_keys( $rows ); // Desempate estable: a igual orden, el de la lista.
	array_multisort( array_column( $rows, 'order' ), SORT_ASC, $keys, SORT_ASC, $rows );
	return array_column( $rows, 'rule' );
}

/** Página de ajustes con pestañas. */
function islabeya_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tab  = isset( $_GET['tab'] ) && in_array( $_GET['tab'], array( 'envios-especiales', 'kits' ), true ) ? sanitize_key( $_GET['tab'] ) : 'entregas'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$base = admin_url( 'admin.php?page=islabeya-ajustes' );
	echo '<div class="wrap"><h1>IslaBeya</h1><h2 class="nav-tab-wrapper">';
	printf( '<a class="nav-tab%s" href="%s">Entregas</a>', 'entregas' === $tab ? ' nav-tab-active' : '', esc_url( $base ) );
	printf( '<a class="nav-tab%s" href="%s">Envíos especiales</a>', 'envios-especiales' === $tab ? ' nav-tab-active' : '', esc_url( $base . '&tab=envios-especiales' ) );
	printf( '<a class="nav-tab%s" href="%s">Piezas solares</a>', 'kits' === $tab ? ' nav-tab-active' : '', esc_url( $base . '&tab=kits' ) );
	echo '</h2>';
	settings_errors();
	echo '<form method="post" action="options.php">';
	if ( 'entregas' === $tab ) {
		islabeya_render_tab_entregas();
	} elseif ( 'kits' === $tab ) {
		islabeya_render_tab_kits();
	} else {
		islabeya_render_tab_envios();
	}
	submit_button();
	echo '</form></div>';
}

/** Pestaña "Entregas". */
function islabeya_render_tab_entregas() {
	$d = islabeya_delivery_days();
	settings_fields( 'islabeya_entregas' );
	echo '<p>Plazo general de entrega, en días naturales (0 a 365). Los pedidos ya creados no cambian.</p><table class="form-table" role="presentation">';
	$fields = array(
		'min' => 'Días mínimos',
		'max' => 'Días máximos',
	);
	foreach ( $fields as $k => $label ) {
		printf(
			'<tr><th scope="row"><label for="dias-%1$s">%2$s</label></th><td><input type="number" id="dias-%1$s" name="%3$s[%1$s]" value="%4$d" min="0" max="%5$d" step="1" required></td></tr>',
			esc_attr( $k ),
			esc_html( $label ),
			esc_attr( ISLABEYA_OPT_DAYS ),
			(int) $d[ $k ],
			(int) ISLABEYA_MAX_DAYS
		);
	}
	echo '</table>';
}

/** Pestaña "Envíos especiales": una fila por regla más una vacía para añadir. */
function islabeya_render_tab_envios() {
	settings_fields( 'islabeya_envios' );
	$provs   = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'parent'     => 0,
			'hide_empty' => false,
		)
	);
	$provs   = is_wp_error( $provs ) ? array() : $provs;
	$rules   = islabeya_carrier_rules();
	$rules[] = array(
		'active'      => true,
		'category'    => 0,
		'carrier'     => '',
		'badge'       => '',
		'description' => '',
		'coverage'    => '',
		'min'         => null,
		'max'         => null,
		'excluded'    => array(),
	);
	echo '<p>Envío gratuito por transportista según la categoría del producto (incluye subcategorías). Gana la primera regla activa que encaje: el número de orden las ordena. Para añadir una regla, rellena la última fila. Los plazos propios se rellenan los dos o ninguno.</p>';
	foreach ( $rules as $i => $r ) {
		$name = ISLABEYA_OPT_RULES . '[' . $i . ']';
		$new  = count( $rules ) - 1 === $i;
		$id   = 'regla-' . $i;
		echo '<fieldset style="border:1px solid #c3c4c7;background:#fff;padding:8px 12px;margin:0 0 12px"><legend><strong>' . ( $new ? 'Nueva regla' : 'Regla ' . ( (int) $i + 1 ) ) . '</strong></legend><table class="form-table" role="presentation" style="margin:0">';
		echo '<tr><th><label for="' . esc_attr( $id ) . '-order">Orden</label></th><td><input type="number" id="' . esc_attr( $id ) . '-order" name="' . esc_attr( $name ) . '[order]" value="' . ( (int) $i + 1 ) . '" step="1" style="width:5em"> ';
		echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[active]" value="1"' . checked( $r['active'], true, false ) . '> Activa</label>';
		if ( ! $new ) {
			echo ' <label style="margin-left:1em"><input type="checkbox" name="' . esc_attr( $name ) . '[remove]" value="1"> Quitar</label>';
		}
		echo '</td></tr><tr><th><label for="' . esc_attr( $id ) . '-category">Categoría</label></th><td>';
		wp_dropdown_categories(
			array(
				'taxonomy'          => 'product_cat',
				'name'              => $name . '[category]',
				'id'                => $id . '-category',
				'selected'          => (int) $r['category'],
				'hide_empty'        => 0,
				'hierarchical'      => 1,
				'show_option_none'  => '— elige —',
				'option_none_value' => 0,
			)
		);
		echo '</td></tr>';
		$text = array(
			'carrier'  => 'Transportista',
			'badge'    => 'Texto de la insignia',
			'coverage' => 'Cobertura',
		);
		foreach ( $text as $k => $label ) {
			printf( '<tr><th><label for="%1$s-%2$s">%3$s</label></th><td><input type="text" class="regular-text" id="%1$s-%2$s" name="%4$s[%2$s]" value="%5$s"></td></tr>', esc_attr( $id ), esc_attr( $k ), esc_html( $label ), esc_attr( $name ), esc_attr( $r[ $k ] ) );
		}
		printf( '<tr><th><label for="%1$s-description">Descripción</label></th><td><textarea class="large-text" rows="2" id="%1$s-description" name="%2$s[description]">%3$s</textarea></td></tr>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $r['description'] ) );
		printf(
			'<tr><th>Días propios</th><td><input type="number" min="0" max="%4$d" name="%1$s[min]" value="%2$s" style="width:6em" aria-label="Días mínimos propios" placeholder="mín."> a <input type="number" min="0" max="%4$d" name="%1$s[max]" value="%3$s" style="width:6em" aria-label="Días máximos propios" placeholder="máx."></td></tr>',
			esc_attr( $name ),
			esc_attr( (string) $r['min'] ),
			esc_attr( (string) $r['max'] ),
			(int) ISLABEYA_MAX_DAYS
		);
		echo '<tr><th><label for="' . esc_attr( $id ) . '-excluded">Provincias excluidas</label></th><td><select multiple size="5" id="' . esc_attr( $id ) . '-excluded" name="' . esc_attr( $name ) . '[excluded][]">';
		foreach ( $provs as $p ) {
			printf( '<option value="%d"%s>%s</option>', (int) $p->term_id, selected( in_array( $p->term_id, $r['excluded'], true ), true, false ), esc_html( $p->name ) );
		}
		echo '</select></td></tr></table></fieldset>';
	}
}
