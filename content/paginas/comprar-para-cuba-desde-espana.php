<?php
/**
 * «Comprar para Cuba desde España». Datos del operador rellenados el 2026-12-22; solo falta la fecha de revisión.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'comprar-para-cuba-desde-espana',
	'tipo'         => 'comprar-desde',
	'borrador_inicial' => true, // Guías retiradas del sitio (2026-12-25).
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
				'Pagas con tarjeta Visa o Mastercard, Google Pay o Apple Pay, a través de MONEI, siempre en euros (EUR). El total, en euros, se muestra antes de confirmar.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'atencion-espana',
			'titulo'   => 'Atención desde España',
			'parrafos' => array(
				'Atendemos por WhatsApp y por correo (info@islabeya.com), de 9:00 a 18:00 hora de España; fuera de ese horario puedes escribirnos y te respondemos en cuanto veamos el mensaje. Nuestra dirección: Carmendia Export, SLU, Jauregi Bailara 76, Hernani, Gipuzkoa, España. Teléfono: +34 602 483 604.',
			),
		),
	),
	'fuentes'      => array(),
);
