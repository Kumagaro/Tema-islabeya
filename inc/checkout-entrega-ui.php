<?php
/**
 * Checkout con entrega mixta: pintura (spec-entrega-v2 §4). Una sola función agrupa las líneas en BLOQUES con color e
 * icono fijos (verde + camión «Te lo llevamos a casa», naranja + caja «Lo recoges tú», azul + ubicación «Entrega en la
 * cabecera de X») y la usan el paso «Entrega», el resumen de pago, la lista «Tu pedido», la confirmación y el recibo.
 * La información nunca va solo en color: cada bloque lleva icono y título, y cada línea su texto.
 *
 * @see inc/checkout-entrega.php, docs/pasos-entrega-v2-e4.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Formas de entrega con su icono y título (el orden es el de los bloques).
 *
 * @param string $provincia Provincia de la cabecera ('' = aún sin elegir).
 * @return array<string,array{icono:string,titulo:string}>
 */
function islabeya_entrega_formas( $provincia = '' ) {
	return array(
		'domicilio' => array(
			'icono'  => 'truck-fast',
			'titulo' => __( 'Te lo llevamos a casa', 'temaislabeya' ),
		),
		'cabecera'  => array(
			'icono'  => 'location-dot',
			/* translators: %s: provincia */
			'titulo' => $provincia ? sprintf( __( 'Entrega en la cabecera de %s', 'temaislabeya' ), $provincia ) : __( 'Entrega en la cabecera de la provincia que elijas', 'temaislabeya' ),
		),
		'recogida'  => array(
			'icono'  => 'box',
			'titulo' => __( 'Lo recoges tú', 'temaislabeya' ),
		),
	);
}

/**
 * Importe del domicilio con su texto: «Gratis» o el precio.
 *
 * @param float  $costo  Importe.
 * @param string $moneda Moneda del pedido ('' = la de la tienda).
 * @return string HTML.
 */
function islabeya_entrega_precio( $costo, $moneda = '' ) {
	return $costo > 0 ? wc_price( $costo, $moneda ? array( 'currency' => $moneda ) : array() ) : esc_html__( 'Gratis', 'temaislabeya' );
}

/**
 * Costo del domicilio de una línea (HTML). Por viaje: la primera línea de la tienda lleva el costo del viaje y las demás
 * «Incluido en el viaje»; el producto con costo propio lo lleva él. Líneas sin `viaje` (pedidos antiguos): su costo.
 *
 * @param array  $l      Línea (carrito, o pedido con `viaje`).
 * @param string $moneda Moneda del pedido.
 * @return string
 */
function islabeya_entrega_costo_html( array $l, $moneda = '' ) {
	$v      = $l['viaje'] ?? null;
	$tienda = is_array( $v ) ? (string) ( $v['tienda'] ?? ( $l['tienda'] ?? '' ) ) : '';
	$precio = '<strong>' . wp_kses_post( islabeya_entrega_precio( $l['costo'], $moneda ) ) . '</strong>';
	if ( ! is_array( $v ) ) {
		return $precio;
	}
	if ( $v['propio'] ) {
		return $v['primero'] ? $precio : esc_html__( 'Incluido en el costo de este producto', 'temaislabeya' );
	}
	if ( ! $v['primero'] ) {
		/* translators: %s: tienda */
		return esc_html( $tienda ? sprintf( __( 'Incluido en el viaje de %s', 'temaislabeya' ), $tienda ) : __( 'Incluido en el viaje', 'temaislabeya' ) );
	}
	/* translators: %s: tienda */
	return $precio . ' ' . esc_html( $tienda ? sprintf( __( 'por viaje de %s', 'temaislabeya' ), $tienda ) : __( 'por viaje', 'temaislabeya' ) );
}

/**
 * Plazo en días: «a a b días».
 *
 * @param array{min:int,max:int} $dias Días.
 * @return string
 */
function islabeya_entrega_dias( array $dias ) {
	return $dias['min'] === $dias['max']
		/* translators: %d: días */
		? sprintf( _n( '%d día', '%d días', $dias['max'], 'temaislabeya' ), $dias['max'] )
		/* translators: 1: días mínimo, 2: días máximo */
		: sprintf( __( '%1$d a %2$d días', 'temaislabeya' ), $dias['min'], $dias['max'] );
}

/**
 * Línea «Entrega estimada»: con `$inicio` (pedido) las fechas salen de esa fecha; sin ella, de hoy y checkout-pasos.js
 * las rehace con el reloj del navegador (RF-021.CA3).
 *
 * @param array{min:int,max:int} $dias   Días.
 * @param int                    $inicio Marca de tiempo de la compra (0 = ahora).
 * @return string HTML.
 */
function islabeya_entrega_eta_html( array $dias, $inicio = 0 ) {
	return islabeya_delivery_eta_html( $dias, $inicio );
}

/**
 * Tienda donde se recoge: nombre, dirección, municipio y teléfono.
 *
 * @param array $pk Datos de islabeya_pickup_info() (o su copia en el pedido).
 * @return string HTML.
 */
function islabeya_entrega_tienda_html( array $pk ) {
	$place = implode( ', ', array_filter( array( $pk['municipio'] ?? '', $pk['provincia'] ?? '' ) ) );
	$rows  = array(
		! empty( $pk['direccion'] ) ? '<span>' . esc_html( $pk['direccion'] ) . '</span>' : '',
		$place ? '<span>' . esc_html( $place ) . '</span>' : '',
		! empty( $pk['telefono'] ) ? '<span>' . islabeya_icon_html( 'phone' ) . esc_html( $pk['telefono'] ) . '</span>' : '',
	);
	if ( empty( $pk['tienda'] ) && ! array_filter( $rows ) ) {
		return '<span class="islabeya-entrega__tienda">' . esc_html__( 'El vendedor te contactará para acordar la recogida.', 'temaislabeya' ) . '</span>';
	}
	return '<span class="islabeya-entrega__tienda"><span class="islabeya-entrega__tienda-titulo">' . esc_html__( 'Recoge en:', 'temaislabeya' ) . ' <strong>' . esc_html( $pk['tienda'] ?? '' ) . '</strong></span>' . implode( '', $rows ) . '</span>';
}

/**
 * Detalle de una línea (sin su nombre): lo que cuesta, cuándo llega y dónde.
 *
 * @param array $l    Línea (carrito u pedido).
 * @param array $args contexto, inicio y moneda de islabeya_entrega_render().
 * @return string HTML.
 */
function islabeya_entrega_detalle_html( array $l, array $args ) {
	$out = '';
	if ( 'recogida' === $l['forma'] ) {
		if ( ! empty( $l['motivo'] ) ) {
			$out .= '<span class="islabeya-entrega__motivo' . ( empty( $l['bloqueada'] ) ? '' : ' is-error' ) . '">' . esc_html( $l['motivo'] ) . '</span>';
		}
		return $out . islabeya_entrega_tienda_html( $l['pickup'] ?? array() );
	}
	$r1d = 'R1' === ( $l['rule'] ?? '' ) || 'R1D' === ( $l['regla'] ?? '' );
	if ( 'domicilio' === $l['forma'] ) {
		$out .= '<span class="islabeya-entrega__dato">' . esc_html( $l['etiqueta'] );
		if ( $r1d ) {
			$out .= ' · ' . islabeya_entrega_costo_html( $l, $args['moneda'] );
		}
		$out  .= '</span>';
		$lugar = implode( ', ', array_filter( array( $l['destino']['municipio'] ?? '', $l['destino']['provincia'] ?? '' ) ) );
		if ( $r1d && $lugar ) {
			$out .= '<span class="islabeya-entrega__dato">' . esc_html( $lugar ) . '</span>';
		}
		if ( $r1d && isset( $l['valida'] ) && ! $l['valida'] ) {
			$out .= '<span class="islabeya-entrega__motivo is-error">' . esc_html(
				sprintf(
					/* translators: %s: lugares donde se entrega. */
					__( 'Ese municipio no está en la zona de entrega de este producto. Lo llevamos a: %s.', 'temaislabeya' ),
					$l['zona_texto']
				)
			) . '</span>';
		}
	} else { // Cabecera de provincia.
		$out .= '<span class="islabeya-entrega__dato">' . esc_html( $l['etiqueta'] ) . '</span>';
		if ( ! empty( $l['destino']['municipio'] ) ) {
			/* translators: %s: municipio de la cabecera */
			$out .= '<span class="islabeya-entrega__dato">' . esc_html( sprintf( __( 'Se entrega en %s', 'temaislabeya' ), $l['destino']['municipio'] ) ) . '</span>';
		}
		if ( ! empty( $l['nota'] ) ) {
			$out .= '<span class="islabeya-entrega__nota">' . esc_html( $l['nota'] ) . '</span>';
		}
	}
	return $out . islabeya_entrega_eta_html( $l['dias'], $args['inicio'] );
}

/**
 * Elección «recojo / me lo llevan» de una línea de recogida con domicilio en la provincia (radios; el cambio recalcula
 * el pedido con update_checkout porque el contenedor lleva la clase `update_totals_on_change` de WooCommerce).
 *
 * @param array $l Línea del carrito.
 * @return string HTML.
 */
function islabeya_entrega_eleccion_html( array $l ) {
	$op    = $l['opcion'];
	$name  = 'islabeya_entrega[' . $l['key'] . ']';
	$id    = 'islabeya_entrega_' . $l['key'];
	$pk    = $l['pickup'];
	$lugar = implode( ', ', array_filter( array( $pk['direccion'] ?? '', $pk['municipio'] ?? '' ) ) );
	ob_start();
	?>
	<div class="form-row islabeya-entrega-eleccion update_totals_on_change">
		<fieldset>
			<legend class="islabeya-entrega-eleccion__legend">
				<?php /* translators: %s: producto. */ ?>
				<?php echo esc_html( sprintf( __( '¿Cómo quieres recibir «%s»?', 'temaislabeya' ), $l['nombre'] ) ); ?>
			</legend>
			<label class="islabeya-entrega-opcion islabeya-entrega-opcion--recogida" for="<?php echo esc_attr( $id ); ?>_recogida">
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id ); ?>_recogida" value="recogida" <?php checked( 'recogida', $l['eleccion'] ); ?> />
				<span class="islabeya-entrega-opcion__texto">
					<strong><?php esc_html_e( 'Lo recojo en la tienda', 'temaislabeya' ); ?></strong>
					<span><?php echo esc_html( implode( ' · ', array_filter( array( __( 'Gratis', 'temaislabeya' ), $pk['tienda'] ?? '', $lugar ) ) ) ); ?></span>
				</span>
			</label>
			<label class="islabeya-entrega-opcion islabeya-entrega-opcion--domicilio" for="<?php echo esc_attr( $id ); ?>_domicilio">
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id ); ?>_domicilio" value="domicilio" <?php checked( 'domicilio', $l['eleccion'] ); ?> />
				<span class="islabeya-entrega-opcion__texto">
					<strong><?php esc_html_e( 'Quiero que me lo lleven', 'temaislabeya' ); ?></strong>
					<span>
						<?php
						echo ( $op['desde'] ? esc_html__( 'Desde', 'temaislabeya' ) . ' ' : '' ) . wp_kses_post( islabeya_entrega_precio( $op['costo'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce.
						echo esc_html( ( 0 === strpos( (string) $op['origen'], 'producto' ) ? '' : ' ' . __( 'por viaje', 'temaislabeya' ) ) . ' · ' . islabeya_entrega_dias( $op['dias'] ) );
						?>
					</span>
					<span>
						<?php
						/* translators: %s: municipios donde se entrega. */
						echo esc_html( sprintf( __( 'Lo llevamos a: %s', 'temaislabeya' ), $l['zona_texto'] ) );
						?>
					</span>
				</span>
			</label>
		</fieldset>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Bloques de entrega agrupados por forma, con el mismo color e icono en todas partes.
 *
 * @param array[] $lineas Líneas (islabeya_checkout_estado()['lineas'] o islabeya_order_entrega_lineas()).
 * @param array   $args   contexto (`paso` con elecciones, `pago` resumen, `pedido` confirmación), provincia (de la
 *                        cabecera), inicio (marca de tiempo de la compra, solo pedidos), moneda y h (nivel del título).
 */
function islabeya_entrega_render( array $lineas, array $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'contexto'  => 'pago',
			'provincia' => '',
			'inicio'    => 0,
			'moneda'    => '',
			'h'         => 'h4',
		)
	);
	foreach ( islabeya_entrega_formas( $args['provincia'] ) as $forma => $meta ) {
		$grupo = array_filter(
			$lineas,
			static function ( $l ) use ( $forma ) {
				return $forma === $l['forma'];
			}
		);
		if ( ! $grupo ) {
			continue;
		}
		$id = wp_unique_id( 'islabeya-entrega-bloque-' );
		?>
		<section class="islabeya-entrega-bloque islabeya-entrega-bloque--<?php echo esc_attr( $forma ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>">
			<<?php echo esc_html( $args['h'] ); ?> class="islabeya-entrega-bloque__titulo" id="<?php echo esc_attr( $id ); ?>">
				<span class="islabeya-entrega-bloque__icono"><?php islabeya_icon( $meta['icono'] ); ?></span>
				<?php echo esc_html( $meta['titulo'] ); ?>
			</<?php echo esc_html( $args['h'] ); ?>>
			<ul class="islabeya-entrega-bloque__lineas">
				<?php foreach ( $grupo as $l ) : ?>
					<li class="islabeya-entrega__linea">
						<span class="islabeya-entrega__nombre"><?php echo esc_html( $l['nombre'] ); ?> <span class="islabeya-entrega__cant">× <?php echo esc_html( $l['qty'] ); ?></span></span>
						<?php echo islabeya_entrega_detalle_html( $l, $args ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
						<?php if ( 'paso' === $args['contexto'] && ! empty( $l['restriccion'] ) && empty( $l['bloqueada'] ) ) : ?>
							<span class="islabeya-entrega__nota"><?php echo esc_html( $l['restriccion'] ); ?>.</span>
						<?php endif; ?>
						<?php echo 'paso' === $args['contexto'] && ! empty( $l['elegible'] ) ? islabeya_entrega_eleccion_html( $l ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}
}

/**
 * Chip de forma de entrega (icono + texto + color) de una línea de «Tu pedido».
 *
 * @param string $forma     recogida, domicilio o cabecera.
 * @param string $provincia Provincia de la cabecera.
 * @return string HTML.
 */
function islabeya_entrega_chip_html( $forma, $provincia = '' ) {
	$meta = islabeya_entrega_formas( $provincia )[ $forma ];
	return '<span class="islabeya-forma islabeya-forma--' . esc_attr( $forma ) . '">' . islabeya_icon_html( $meta['icono'] ) . esc_html( $meta['titulo'] ) . '</span>';
}

/**
 * Aviso «Tu pedido tiene N formas de entrega» (solo con más de una).
 *
 * @param array $estado Estado de islabeya_checkout_estado().
 * @return string HTML.
 */
function islabeya_entrega_aviso_html( array $estado ) {
	if ( $estado['n_formas'] < 2 ) {
		return '';
	}
	return '<p class="islabeya-entrega__aviso">' . islabeya_icon_html( 'triangle-exclamation' ) . '<span><strong>' . esc_html(
		/* translators: %d: número de formas de entrega */
		sprintf( _n( 'Tu pedido tiene %d forma de entrega', 'Tu pedido tiene %d formas de entrega', $estado['n_formas'], 'temaislabeya' ), $estado['n_formas'] )
	) . '.</strong> ' . esc_html__( 'Revisa cada bloque: el color y el icono indican cómo recibirás cada producto.', 'temaislabeya' ) . '</span></p>';
}

/**
 * Texto corto del estado para anunciarlo a lectores de pantalla al recalcular.
 *
 * @param array $estado Estado.
 * @return string
 */
function islabeya_entrega_resumen_texto( array $estado ) {
	$parts = array();
	foreach ( islabeya_entrega_formas( $estado['provincia'] ) as $forma => $meta ) {
		if ( $estado['formas'][ $forma ] ) {
			/* translators: 1: forma de entrega, 2: número de productos */
			$parts[] = sprintf( __( '%1$s: %2$s', 'temaislabeya' ), $meta['titulo'], islabeya_checkout_texto_productos( $estado['formas'][ $forma ] ) );
		}
	}
	return implode( '. ', $parts );
}

/**
 * Aviso de productos que no se pueden comprar para la provincia elegida (spec §4): el motivo de cada uno y, por producto,
 * «Quitar del carrito» (enlace de WooCommerce; checkout-pasos.js lo hace con el diálogo de «Tu pedido») y «Cambiar
 * provincia». role="alert": se anuncia cuando el recálculo lo inserta.
 *
 * @param array $estado Estado de islabeya_checkout_estado().
 * @return string HTML.
 */
function islabeya_entrega_bloqueo_html( array $estado ) {
	if ( ! $estado['bloqueadas'] ) {
		return '';
	}
	ob_start();
	?>
	<div class="islabeya-entrega-bloqueo" role="alert">
		<p class="islabeya-entrega-bloqueo__titulo">
			<?php islabeya_icon( 'triangle-exclamation' ); ?>
			<strong>
				<?php /* translators: %s: provincia */ ?>
				<?php echo esc_html( sprintf( __( 'Hay productos que no podemos entregar a %s', 'temaislabeya' ), $estado['provincia'] ) ); ?>
			</strong>
		</p>
		<ul class="islabeya-entrega-bloqueo__lista">
			<?php foreach ( $estado['bloqueadas'] as $key ) : ?>
				<?php $l = $estado['lineas'][ $key ]; ?>
				<li>
					<span><strong><?php echo esc_html( $l['nombre'] ); ?></strong>: <?php echo esc_html( $l['motivo_bloqueo'] ); ?>.</span>
					<?php /* translators: %s: producto */ ?>
					<a class="islabeya-entrega-bloqueo__quitar" href="<?php echo esc_url( wc_get_cart_remove_url( $key ) ); ?>" data-key="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Quitar del carrito: %s', 'temaislabeya' ), $l['nombre'] ) ); ?>"><?php esc_html_e( 'Quitar del carrito', 'temaislabeya' ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
		<a class="islabeya-entrega-bloqueo__cambiar" href="#shipping_state"><?php esc_html_e( 'Cambiar provincia', 'temaislabeya' ); ?></a>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Contenido del paso «Entrega» (aviso, bloqueos por provincia y bloques con las elecciones). Es un fragmento de
 * WooCommerce: se rehace con cada recálculo.
 *
 * @return string HTML.
 */
function islabeya_entrega_paso_html() {
	$estado = islabeya_checkout_estado();
	ob_start();
	?>
	<div class="islabeya-entrega islabeya-entrega-paso" data-resumen="<?php echo esc_attr( islabeya_entrega_resumen_texto( $estado ) ); ?>">
		<?php echo islabeya_entrega_bloqueo_html( $estado ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
		<?php echo islabeya_entrega_aviso_html( $estado ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
		<?php
		islabeya_entrega_render(
			$estado['lineas'],
			array(
				'contexto'  => 'paso',
				'provincia' => $estado['provincia'],
			)
		);
		?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Fragmento del paso «Entrega» en cada recálculo (las elecciones, costos y bloques cambian con la provincia).
 *
 * @param array $fragments Fragmentos de update_order_review.
 * @return array
 */
function islabeya_entrega_fragmento( $fragments ) {
	$fragments['.islabeya-entrega-paso'] = islabeya_entrega_paso_html();
	return $fragments;
}
add_filter( 'woocommerce_update_order_review_fragments', 'islabeya_entrega_fragmento' );

/**
 * Resumen final del paso de pago: cómo recibirá cada cosa y, si hay recogida, la casilla obligatoria.
 */
function islabeya_entrega_pago() {
	$estado = islabeya_checkout_estado();
	if ( ! $estado['lineas'] ) {
		return;
	}
	$checked = '1' === ( islabeya_checkout_post()['islabeya_ack_recogida'] ?? '' );
	?>
	<section class="islabeya-entrega islabeya-entrega-pago" aria-labelledby="islabeya-entrega-pago-titulo">
		<h4 class="islabeya-entrega-pago__titulo" id="islabeya-entrega-pago-titulo"><?php esc_html_e( 'Así recibirás tu pedido', 'temaislabeya' ); ?></h4>
		<?php echo islabeya_entrega_aviso_html( $estado ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
		<?php
		islabeya_entrega_render(
			$estado['lineas'],
			array(
				'contexto'  => 'pago',
				'provincia' => $estado['provincia'],
			)
		);
		?>
		<?php if ( $estado['recogida'] ) : ?>
			<p class="form-row validate-required islabeya-entrega-ack">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox" for="islabeya_ack_recogida">
					<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="islabeya_ack_recogida" id="islabeya_ack_recogida" value="1" aria-required="true" <?php checked( $checked ); ?> />
					<span><?php esc_html_e( 'Entiendo que debo recoger estos productos en la tienda', 'temaislabeya' ); ?></span>&nbsp;<abbr class="required" aria-hidden="true">*</abbr>
				</label>
			</p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Entrega de «Tu pedido» (columna izquierda) para una línea: chip de forma y su detalle.
 *
 * @param array|null $l Línea de islabeya_checkout_estado().
 */
function islabeya_entrega_resumen_linea( $l ) {
	if ( ! $l ) {
		return;
	}
	$args = array(
		'inicio' => 0,
		'moneda' => '',
	);
	echo islabeya_entrega_chip_html( $l['forma'], $l['destino']['provincia'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro.
	echo '<span class="islabeya-entrega__detalle">' . islabeya_entrega_detalle_html( $l, $args ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro.
}

/**
 * Cómo se entrega cada producto en el carrito (página y lateral): el mismo chip y detalle que «Tu pedido» del checkout
 * (islabeya_entrega_resumen_linea) con lo que se sabe sin dirección, más lo que depende de la provincia. El estado se
 * calcula una vez por carrito: `$estado = islabeya_checkout_estado()`.
 *
 * @param array|null $l Línea de islabeya_checkout_estado() (null = nada que pintar).
 * @return string HTML.
 */
function islabeya_cart_entrega_html( $l ) {
	if ( ! $l ) {
		return '';
	}
	$extra = '';
	if ( ! $l['destino']['provincia'] && 'recogida' === $l['forma'] && $l['hay_zonas'] ) {
		$min   = null;
		$dias  = array( 0, 0 );
		$todos = array();
		foreach ( islabeya_delivery_info( $l['product_id'] )['delivery_zones'] as $z ) {
			foreach ( $z['ambitos'] as $a ) {
				$min     = null === $min ? $a['costo'] : min( $min, $a['costo'] );
				$todos[] = $a['costo'];
				$dias    = array(
					$dias[0] ? min( $dias[0], $a['dias']['min'] ) : $a['dias']['min'],
					max( $dias[1], $a['dias']['max'] ),
				);
			}
		}
		$desde  = count( array_unique( $todos ) ) > 1 ? esc_html__( 'Domicilio desde', 'temaislabeya' ) : esc_html__( 'Domicilio', 'temaislabeya' );
		$extra .= '<span class="islabeya-entrega__dato">' . $desde . ' <strong>' . wp_kses_post( islabeya_entrega_precio( (float) $min ) ) . '</strong> ' . esc_html__( 'por viaje', 'temaislabeya' )
			. ( $dias[1] ? ' · <strong class="islabeya-entrega__plazo">' . esc_html(
				islabeya_entrega_dias(
					array(
						'min' => $dias[0],
						'max' => $dias[1],
					)
				)
			) . '</strong>' : '' ) . '</span>';
	}
	if ( ! $l['destino']['provincia'] && ( $l['hay_zonas'] || 'R4' === $l['rule'] ) ) {
		$extra .= '<span class="islabeya-entrega__nota">' . esc_html__( 'Depende de tu provincia: se confirma al finalizar la compra.', 'temaislabeya' ) . '</span>';
	}
	ob_start();
	islabeya_entrega_resumen_linea( $l );
	return '<div class="islabeya-cart__entrega">' . ob_get_clean() . ( $extra ? '<span class="islabeya-entrega__detalle">' . $extra . '</span>' : '' ) . '</div>';
}

/**
 * Bloques de un pedido ya hecho (confirmación y recibo) con el snapshot de cada línea.
 *
 * @param WC_Order $order Pedido.
 * @return bool Si el pedido tenía entrega guardada (si no, la plantilla usa el texto de siempre).
 */
function islabeya_entrega_render_pedido( $order ) {
	$lineas = islabeya_order_entrega_lineas( $order );
	if ( ! $lineas ) {
		return false;
	}
	$formas = array();
	foreach ( $lineas as $l ) {
		$formas[ $l['forma'] ] = 1;
	}
	$cab = array_values(
		array_filter(
			$lineas,
			static function ( $l ) {
				return 'cabecera' === $l['forma'];
			}
		)
	);
	echo '<div class="islabeya-entrega islabeya-entrega-pedido">';
	echo islabeya_entrega_aviso_html( array( 'n_formas' => count( $formas ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro.
	islabeya_entrega_render(
		$lineas,
		array(
			'contexto'  => 'pedido',
			'provincia' => $cab ? $cab[0]['destino']['provincia'] : '',
			'inicio'    => $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time(),
			'moneda'    => $order->get_currency(),
			'h'         => 'h2',
		)
	);
	echo '</div>';
	return true;
}
