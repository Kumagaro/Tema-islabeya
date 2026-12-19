<?php
/**
 * «Comprar para Cuba desde España». Borrador: faltan pagos, moneda, factura/IVA, atención y datos de empresa.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'comprar-para-cuba-desde-espana',
	'tipo'         => 'comprar-desde',
	'pais'         => 'España',
	'titulo'       => 'Comprar para Cuba desde España',
	'h1'           => 'Comprar para Cuba desde España',
	'meta_title'   => 'Comprar para Cuba desde España',
	'meta_desc'    => 'Compra desde España para tu familia en Cuba: tiendas con entrega a domicilio, recogida o cabecera de provincia. Mira cómo pagas y cómo recibe tu familia.',
	'resumen'      => 'Si vives en España y quieres comprar para alguien en Cuba, eliges productos, indicas quién los recibe y pagas desde aquí. El pedido se entrega en Cuba: no envías nada desde España.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'relacionadas' => array( 'entrega-por-provincias', 'preguntas-frecuentes', 'comprar-para-cuba-desde-latinoamerica' ),
	'bloques'      => array(
		array(
			'tipo'   => 'pasos',
			'id'     => 'como-funciona',
			'titulo' => 'Cómo funciona',
			'items'  => array(
				array(
					'titulo' => 'Elige los productos',
					'texto'  => 'Explora las tiendas y categorías. Cada ficha dice cómo se entrega: a domicilio, para recoger o en la cabecera de la provincia (motos).',
				),
				array(
					'titulo' => 'Indica quién recibe en Cuba',
					'texto'  => 'Te pedimos nombre, apellidos, teléfono (+53) y carnet de quien recibe o recoge, y la provincia.',
				),
				array(
					'titulo' => 'Paga desde España',
					'texto'  => 'Ves el total antes de confirmar. El pedido se entrega en Cuba y puedes seguirlo desde «Mi cuenta».',
				),
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'entrega-en-cuba',
			'titulo'   => 'Cómo se entrega en Cuba',
			'parrafos' => array(
				'Según el producto, tu familiar lo recibe en casa, lo recoge en la tienda o lo recibe en la cabecera de su provincia. Quien recibe debe presentar su carnet y el comprobante de compra. Lo explicamos con detalle en la guía de <a href="{pagina:entrega-por-provincias}">entrega por provincias</a>.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'pagos-espana',
			'titulo'   => 'Pagos desde España',
			'parrafos' => array(
				'Pagos aceptados: [VERIFICAR: métodos y moneda]. Factura, IVA y recargos por tarjeta extranjera: [VERIFICAR].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'atencion-espana',
			'titulo'   => 'Atención desde España',
			'parrafos' => array(
				'Atendemos por [VERIFICAR: canal] en horario [VERIFICAR: horario en hora de España]. Nuestra dirección: [VERIFICAR: dirección de la empresa].',
			),
		),
	),
	'fuentes'      => array(),
);
