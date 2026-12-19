<?php
/**
 * «Comprar para Cuba desde Latinoamérica». Borrador: faltan pagos, moneda, normas por país y atención.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'comprar-para-cuba-desde-latinoamerica',
	'tipo'         => 'comprar-desde',
	'pais'         => 'Latinoamérica',
	'titulo'       => 'Comprar para Cuba desde Latinoamérica',
	'h1'           => 'Comprar para Cuba desde Latinoamérica',
	'meta_title'   => 'Comprar para Cuba desde Latinoamérica',
	'meta_desc'    => 'Compra desde Latinoamérica para tu familia en Cuba: tiendas con entrega por provincia, recogida o cabecera. Consulta pagos y datos de quien recibe.',
	'resumen'      => 'Si vives en México, Panamá u otro país de Latinoamérica y quieres comprar para alguien en Cuba, eliges los productos, indicas quién los recibe y el pedido se entrega en Cuba.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'relacionadas' => array( 'entrega-por-provincias', 'preguntas-frecuentes', 'comprar-para-cuba-desde-espana' ),
	'bloques'      => array(
		array(
			'tipo'   => 'pasos',
			'id'     => 'como-funciona',
			'titulo' => 'Cómo funciona',
			'items'  => array(
				array(
					'titulo' => 'Elige los productos',
					'texto'  => 'Cada ficha indica si el producto llega a domicilio, se recoge en la tienda o se entrega en la cabecera de la provincia.',
				),
				array(
					'titulo' => 'Indica quién los recibe',
					'texto'  => 'Nombre, apellidos, teléfono (+53) y carnet de quien recibe o recoge, y la provincia de entrega.',
				),
				array(
					'titulo' => 'Paga y sigue tu pedido',
					'texto'  => 'No haces ningún envío internacional: el pedido se entrega en Cuba y quien recibe necesita su carnet y el comprobante.',
				),
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'entrega-en-cuba',
			'titulo'   => 'Cómo se entrega en Cuba',
			'parrafos' => array(
				'Mira la guía de <a href="{pagina:entrega-por-provincias}">entrega por provincias</a> para ver qué forma de entrega aplica a cada producto.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'pagos-latam',
			'titulo'   => 'Pagos desde Latinoamérica',
			'parrafos' => array(
				'Pagas con [VERIFICAR: métodos y moneda por país]. Si tu país tiene normas sobre pagos a Cuba, revísalas: [VERIFICAR + fuente oficial por país].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'atencion-latam',
			'titulo'   => 'Atención',
			'parrafos' => array(
				'Canales y horario: [VERIFICAR: canales, horario y husos horarios].',
			),
		),
	),
	'fuentes'      => array(),
);
