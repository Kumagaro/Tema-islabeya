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
	'borrador_inicial' => true, // Retirada del sitio (2026-12-25).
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
					'r' => 'Según el producto: a domicilio, recogiéndolo en la tienda o, en el caso de las motos, en la cabecera de la provincia. La ficha te lo dice antes de comprar.',
				),
				array(
					'p' => '¿Puedo comprar desde fuera de Cuba?',
					'r' => 'Sí; el pedido se entrega siempre en Cuba. Puedes comprar desde cualquier país, salvo los sujetos a sanciones internacionales, con Visa, Mastercard, Google Pay o Apple Pay.',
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
					'r' => 'Cada tienda fija su costo y lo cobra; IslaBeya no añade comisión. El costo es por viaje: si pides varios productos de la misma tienda pagas un solo domicilio, salvo que la tienda indique otra cosa en un producto concreto. Si es gratis lo ves en la ficha y, si tiene costo, se suma al total antes de pagar.',
				),
				array(
					'p' => '¿Cuánto tarda?',
					'r' => 'Cada vendedor fija su plazo de entrega y lo ves en la ficha del producto antes de comprar.',
				),
				array(
					'p' => '¿Cómo pago?',
					'r' => 'Con tarjeta Visa o Mastercard, Google Pay o Apple Pay, a través de MONEI. Se cobra solo en euros (EUR).',
				),
				array(
					'p' => '¿Puedo devolver un producto?',
					'r' => 'Sí: puedes pedir la devolución dentro de los 14 días naturales desde que recibes el producto, con el producto en perfecto estado. Los alimentos, los combos y los productos de aseo y limpieza no admiten devolución. Todo el detalle está en la <a href="{pagina:politica-de-devoluciones}">política de devoluciones</a>.',
				),
				array(
					'p' => '¿Tienen garantía las motos, baterías y electrodomésticos?',
					'r' => 'IslaBeya no ofrece garantía propia por ahora. Cada vendedor puede indicar la suya en la ficha del producto; si es importante para ti, pídela por escrito.',
				),
				array(
					'p' => '¿Cómo sigo mi pedido?',
					'r' => 'Desde «Mi cuenta» y en la página de seguimiento, y recibes un correo con cada paso.',
				),
			),
		),
	),
	'fuentes'      => array(),
);
