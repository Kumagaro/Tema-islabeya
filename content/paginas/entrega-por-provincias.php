<?php
/**
 * Guía «Cómo funciona la entrega por provincias». Completa y sin huecos: se publica sola al crearla.
 * Fuente de las reglas: docs/spec-entrega-v2.md.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'entrega-por-provincias',
	'tipo'         => 'guia-entrega',
	'borrador_inicial' => true, // Guías retiradas del sitio (2026-12-25).
	'titulo'       => 'Entrega por provincias',
	'h1'           => 'Cómo funciona la entrega por provincias en Cuba',
	'meta_title'   => 'Entrega por provincias en Cuba: domicilio, recogida y cabecera',
	'meta_desc'    => 'Cómo llega tu pedido a Cuba con IslaBeya: a domicilio, recogiéndolo en la tienda o en la cabecera de provincia. Elige tu provincia y mira qué se entrega allí.',
	'resumen'      => 'En IslaBeya cada producto indica cómo se entrega, y tú no tienes que adivinarlo. Esta guía explica las tres formas de entrega y te deja elegir tu provincia para ver qué llega allí.',
	'revisado'     => '2026-12-19',
	'autor'        => 'Equipo IslaBeya',
	'relacionadas' => array( 'preguntas-frecuentes', 'comprar-para-cuba-desde-espana', 'guia-solar', 'motos-electricas-para-cuba' ),
	'bloques'      => array(
		array(
			'tipo'   => 'formas',
			'id'     => 'formas-de-entrega',
			'titulo' => 'Las tres formas de entrega',
			'items'  => array(
				array(
					'variante' => 'domicilio',
					'icono'    => 'truck-fast',
					'titulo'   => 'Te lo llevamos a casa',
					'texto'    => 'La tienda lleva el pedido a la dirección que indicas, en las provincias y municipios donde entrega. Algunos productos tienen envío gratis; en otros ves el costo antes de pagar.',
				),
				array(
					'variante' => 'recogida',
					'icono'    => 'box',
					'titulo'   => 'Lo recoges tú',
					'texto'    => 'Recoges el producto en la tienda: en la ficha ves la dirección, el municipio y el teléfono. Estos productos se compran solo para la provincia de la tienda.',
				),
				array(
					'variante' => 'cabecera',
					'icono'    => 'location-dot',
					'titulo'   => 'Entrega en la cabecera de provincia',
					'texto'    => 'Las motos viajan con un transportista y se entregan en la cabecera de la provincia que elijas. Para eso, el pago solo te pide la provincia.',
				),
			),
		),
		array(
			'tipo'   => 'selector-provincia',
			'id'     => 'entrega-provincia',
			'titulo' => 'Mira cómo se entrega en tu provincia',
			'texto'  => 'Elige la provincia donde está quien recibe el pedido. Te explicamos qué forma de entrega aplica a cada tipo de producto y te llevamos a los productos que llegan allí.',
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'varios-tipos',
			'titulo'   => 'Si tu pedido mezcla varias entregas',
			'parrafos' => array(
				'En un mismo carrito puedes tener productos a domicilio, para recoger y motos. No pasa nada: al pagar te mostramos cada grupo por separado, siempre con el mismo color y el mismo icono. Verde y camión para el domicilio, naranja y caja para la recogida, azul y ubicación para la cabecera.',
				'Si un producto tiene recogida y también domicilio opcional en tu provincia, eliges por producto cuál prefieres. Cuando hay productos para recoger, marcas una casilla confirmando que los recogerás tú.',
			),
		),
		array(
			'tipo'     => 'callout',
			'variante' => 'aviso',
			'titulo'   => '¿Elegiste una provincia donde un producto no se entrega?',
			'texto'    => 'El pago te lo avisa y no te deja continuar con ese producto. Puedes quitarlo del carrito o cambiar de provincia; nunca pagas algo que no se podría entregar.',
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'quien-recibe',
			'titulo'   => 'Quién recibe el pedido',
			'parrafos' => array(
				'El pedido se entrega siempre en Cuba, a la persona que indiques al comprar. Te pedimos su nombre, apellidos, teléfono (+53) y carnet de identidad.',
				'Esa persona debe presentar su carnet y el comprobante de compra al recibir o recoger. Si todo el pedido es para recoger, el formulario se llama «Persona que recogerá».',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'plazos-y-costos',
			'titulo'   => 'Plazos y costos',
			'parrafos' => array(
				'Cada tienda fija el plazo y el costo de sus entregas, así que los ves en la ficha de cada producto y, ya sumados, en el carrito. Si hay un costo de domicilio, aparece en el total antes de que confirmes el pago.',
				'Si buscas productos con envío gratis o con entrega en tu provincia, usa los filtros «Entrega en» y «Envío gratis» de la <a href="{url:shop}">tienda</a>.',
			),
		),
		array(
			'tipo'   => 'faq',
			'id'     => 'preguntas',
			'titulo' => 'Preguntas sobre la entrega',
			'items'  => array(
				array(
					'p' => '¿Puedo comprar un producto de recogida para otra provincia?',
					'r' => 'No. Los productos de recogida se compran solo para la provincia de la tienda, para evitar pedidos que nadie podría recoger.',
				),
				array(
					'p' => '¿Puedo cambiar la provincia al pagar?',
					'r' => 'Sí. Puedes elegir cualquiera, y el sistema te avisa de lo que no se puede entregar allí para que lo cambies o lo quites.',
				),
				array(
					'p' => '¿Dónde entregan las motos?',
					'r' => 'En la cabecera de la provincia que elijas. No hace falta dirección: solo la provincia y los datos de quien recoge.',
				),
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'sigue-explorando',
			'titulo' => 'Sigue explorando',
			'items'  => array(
				array(
					'titulo' => 'Ver todos los productos',
					'texto'  => 'Filtra por provincia, envío gratis y ofertas.',
					'url'    => 'shop',
				),
				array(
					'titulo' => 'Tiendas de IslaBeya',
					'texto'  => 'Cada tienda indica dónde entrega y dónde se recoge.',
					'url'    => 'stores',
				),
				array(
					'titulo' => 'Rastrea tu envío',
					'texto'  => 'Sigue tu pedido paso a paso.',
					'url'    => 'tracking',
				),
			),
		),
	),
	'fuentes'      => array(),
);
