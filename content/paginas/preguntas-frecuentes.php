<?php
/**
 * Preguntas frecuentes (las 12 de los borradores). Las que tienen hueco `[VERIFICAR]` no se muestran a los visitantes
 * (ni entran en el FAQPage JSON-LD); la página sigue en borrador mientras falte alguna.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'preguntas-frecuentes',
	'tipo'         => 'faq',
	'titulo'       => 'Preguntas frecuentes',
	'h1'           => 'Preguntas frecuentes',
	'meta_title'   => 'Preguntas frecuentes sobre comprar para Cuba',
	'meta_desc'    => 'Respuestas a las dudas más comunes sobre comprar en IslaBeya para Cuba: entrega por provincia, datos de quien recibe, pagos, devoluciones y seguimiento.',
	'resumen'      => 'Respuestas cortas a lo que más nos preguntan. Si no encuentras la tuya, escríbenos.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'relacionadas' => array( 'entrega-por-provincias', 'sobre-nosotros' ),
	'bloques'      => array(
		array(
			'tipo'   => 'faq',
			'id'     => 'comprar-y-entrega',
			'titulo' => 'Comprar y entrega',
			'items'  => array(
				array(
					'p' => '¿Qué es IslaBeya?',
					'r' => 'Un marketplace donde tiendas independientes venden productos que se entregan en Cuba. Compras en un solo sitio y cada tienda entrega lo suyo.',
				),
				array(
					'p' => '¿Cómo recibe mi familia el pedido?',
					'r' => 'Según el producto: a domicilio, recogiéndolo en la tienda o, en el caso de las motos, en la cabecera de la provincia. La ficha te lo dice antes de comprar. Más detalle en la guía de <a href="{pagina:entrega-por-provincias}">entrega por provincias</a>.',
				),
				array(
					'p' => '¿Puedo comprar desde fuera de Cuba?',
					'r' => 'Sí; el pedido se entrega siempre en Cuba. [VERIFICAR: restricciones por país o método de pago.]',
				),
				array(
					'p' => '¿Qué datos necesita quien recibe?',
					'r' => 'Nombre, apellidos, teléfono (+53) y carnet de identidad. Debe presentar su carnet y el comprobante de compra.',
				),
				array(
					'p' => '¿Qué pasa si elijo una provincia donde el producto no se entrega?',
					'r' => 'El pago te lo avisa y te deja quitar el producto o cambiar de provincia.',
				),
				array(
					'p' => '¿Por qué algunos productos solo se recogen en la tienda?',
					'r' => 'Porque esa tienda no entrega a domicilio. Esos productos se compran solo para la provincia de la tienda.',
				),
			),
		),
		array(
			'tipo'   => 'faq',
			'id'     => 'costos-pagos-y-garantia',
			'titulo' => 'Costos, plazos, pagos y garantía',
			'items'  => array(
				array(
					'p' => '¿Cuánto cuesta el domicilio?',
					'r' => 'Cada tienda fija su costo. Si es gratis lo ves en la ficha y, si tiene costo, se suma al total antes de pagar. [VERIFICAR: quién cobra el domicilio.]',
				),
				array(
					'p' => '¿Cuánto tarda?',
					'r' => 'Cada ficha muestra el plazo de su entrega. [VERIFICAR: plazo general que se declara.]',
				),
				array(
					'p' => '¿Cómo pago?',
					'r' => '[VERIFICAR: métodos y moneda.] No se envía dinero ni remesas.',
				),
				array(
					'p' => '¿Puedo devolver un producto?',
					'r' => 'Mira la política de devoluciones. [VERIFICAR: condiciones y plazos.]',
				),
				array(
					'p' => '¿Tienen garantía las motos, baterías y electrodomésticos?',
					'r' => 'Depende de la tienda y del producto; pídela por escrito si es importante. [VERIFICAR: política propia.]',
				),
				array(
					'p' => '¿Cómo sigo mi pedido?',
					'r' => 'Desde «Mi cuenta» y en la página de seguimiento, y recibes correos con cada paso. [VERIFICAR: canales de aviso.]',
				),
			),
		),
	),
	'fuentes'      => array(),
);
