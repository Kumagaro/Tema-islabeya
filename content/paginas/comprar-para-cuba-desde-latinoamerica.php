<?php
/**
 * «Comprar para Cuba desde Latinoamérica». Pagos y atención rellenados el 2026-12-22; solo falta la fecha de revisión.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'comprar-para-cuba-desde-latinoamerica',
	'tipo'         => 'comprar-desde',
	'borrador_inicial' => true, // Guías retiradas del sitio (2026-12-25).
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
				'Pagas con tarjeta Visa o Mastercard, Google Pay o Apple Pay, a través de MONEI. El cobro es siempre en euros (EUR); tu banco hará la conversión desde tu moneda. Ante cualquier duda sobre pagos al exterior, consulta con tu banco.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'atencion-latam',
			'titulo'   => 'Atención',
			'parrafos' => array(
				'Atendemos por WhatsApp y por correo (info@islabeya.com), de 9:00 a 18:00 hora de España (consulta la diferencia con tu hora local). Puedes escribirnos a cualquier hora y te respondemos en cuanto veamos el mensaje.',
			),
		),
	),
	'fuentes'      => array(),
);
