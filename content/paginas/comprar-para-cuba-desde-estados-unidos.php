<?php
/**
 * «Comprar para Cuba desde Estados Unidos». SIEMPRE borrador: bloqueada hasta tener respuesta legal (OFAC, BIS, Tesoro) y
 * confirmar si se admiten pagos desde EE. UU.
 *
 * @package IslaBeya
 */

return array(
	'slug'             => 'comprar-para-cuba-desde-estados-unidos',
	'tipo'             => 'comprar-desde',
	'pais'             => 'EE. UU.',
	'siempre_borrador' => true,
	'titulo'           => 'Comprar para Cuba desde Estados Unidos',
	'h1'               => 'Comprar para Cuba desde Estados Unidos',
	'meta_title'       => 'Comprar para Cuba desde Estados Unidos',
	'meta_desc'        => 'Compra desde EE. UU. para tu familia en Cuba: tiendas con entrega por provincia, recogida y cabecera. Consulta pagos, datos del receptor y cómo se entrega.',
	'resumen'          => 'Si estás en Estados Unidos y quieres comprar para tu familia en Cuba, eliges productos de tiendas independientes, indicas quién los recibe y el pedido se entrega en Cuba.',
	'revisado'         => '[VERIFICAR: fecha de revisión y revisión legal]',
	'relacionadas'     => array( 'entrega-por-provincias', 'preguntas-frecuentes' ),
	'bloques'          => array(
		array(
			'tipo'     => 'callout',
			'variante' => 'aviso',
			'titulo'   => 'Revisa las normas de EE. UU. antes de comprar',
			'texto'    => 'Pueden aplicar normas de EE. UU. a tu caso: [VERIFICAR + fuente oficial: OFAC, BIS, Departamento del Tesoro; consulta jurídica si dudas].',
		),
		array(
			'tipo'   => 'pasos',
			'id'     => 'como-funciona',
			'titulo' => 'Cómo funciona',
			'items'  => array(
				array(
					'titulo' => 'Elige los productos',
					'texto'  => 'No envías nada desde EE. UU.: compras un producto que se entrega en la provincia que elijas.',
				),
				array(
					'titulo' => 'Indica quién recibe',
					'texto'  => 'Nombre, apellidos, teléfono (+53) y carnet de quien recibe o recoge.',
				),
				array(
					'titulo' => 'Paga y sigue tu pedido',
					'texto'  => 'Pagos aceptados: [VERIFICAR: ¿se admiten tarjetas de EE. UU. y en qué moneda?]',
				),
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'atencion-eeuu',
			'titulo'   => 'Atención desde EE. UU.',
			'parrafos' => array(
				'Canales y horario en hora del este: [VERIFICAR].',
			),
		),
	),
	'fuentes'          => array(),
);
