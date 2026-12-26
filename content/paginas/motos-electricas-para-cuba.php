<?php
/**
 * Guía «Motos eléctricas para Cuba: batería, autonomía, garantía y repuestos». Borrador: garantía y repuestos rellenados el 2026-12-22; faltan
 * documentación de circulación en Cuba (fuente oficial) y fecha de revisión.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'motos-electricas-para-cuba',
	'tipo'         => 'guia',
	'borrador_inicial' => true, // Guías retiradas del sitio (2026-12-25).
	'titulo'       => 'Motos eléctricas para Cuba',
	'h1'           => 'Motos eléctricas para Cuba: batería, autonomía, garantía y repuestos',
	'meta_title'   => 'Motos eléctricas para Cuba: batería y garantía',
	'meta_desc'    => 'Guía para elegir una moto eléctrica para Cuba: batería, autonomía real, garantía, repuestos y cómo se entrega en la cabecera de tu provincia.',
	'resumen'      => 'Elegir una moto eléctrica es más que mirar el precio: la batería, la garantía y la facilidad de conseguir repuestos pesan más que la potencia del motor.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'autor'        => 'Equipo IslaBeya',
	'relacionadas' => array( 'entrega-por-provincias', 'guia-solar' ),
	'bloques'      => array(
		array(
			'tipo'     => 'intro',
			'parrafos' => array(
				'Esta guía te ayuda a comparar con criterio. Verás qué significan el voltaje y los amperios hora, por qué la autonomía que anuncia un fabricante no es la que tendrás en tu calle, qué debes pedir por escrito a la tienda y cómo recibes la moto.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'bateria',
			'titulo'   => 'La batería: voltaje y capacidad',
			'parrafos' => array(
				'El voltaje (V) y la capacidad en amperios hora (Ah) te dicen cuánta energía guarda la batería: voltios × amperios hora = vatios hora (Wh). Dos motos con el mismo voltaje pero distinta capacidad tendrán distinta autonomía.',
				'Pregunta también el tipo de batería (litio o plomo) y cuántos ciclos de carga declara el fabricante. Cuida la batería según su manual: no la dejes descargada por completo durante semanas.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'autonomia',
			'titulo'   => 'Autonomía: qué significa la cifra declarada',
			'parrafos' => array(
				'La autonomía declarada se mide en condiciones ideales. En la calle influyen tu peso, la carga, las cuestas, la velocidad y el estado de la batería. Por eso no damos una cifra única: usa la declarada como referencia para comparar modelos entre sí, no como promesa.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'carga-en-casa',
			'titulo'   => 'Carga en casa y apagones',
			'parrafos' => array(
				'Mira el tiempo de carga y la potencia del cargador en la ficha. Con apagones frecuentes, una batería y un inversor de respaldo pueden ayudarte a cargar; revisa la <a href="{pagina:guia-solar}">guía solar</a> para calcular cuánto necesitas.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'garantia',
			'titulo'   => 'Garantía: qué pedir por escrito',
			'parrafos' => array(
				'Pide a la tienda que te indique por escrito qué cubre la garantía, cuánto dura y quién responde si hay un problema. IslaBeya no ofrece garantía propia por ahora: lo que cubra la garantía de cada moto y de su batería lo indica el vendedor en la ficha.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'repuestos',
			'titulo'   => 'Repuestos y taller',
			'parrafos' => array(
				'Hoy no hay talleres ni repuestos de estas motos disponibles en Cuba a través de IslaBeya. Si hay que reenviarte una pieza o una moto, esperas de nuevo el plazo de envío. Antes de comprar, pregunta al vendedor qué repuestos básicos conviene guardar.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'documentacion',
			'titulo'   => 'Documentación y circulación en Cuba',
			'parrafos' => array(
				'Licencia, matrícula y seguro: [VERIFICAR: con fuente oficial, Ministerio del Transporte o Gaceta Oficial].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'entrega',
			'titulo'   => 'Cómo recibes la moto',
			'parrafos' => array(
				'Las motos viajan con un transportista y se entregan en la cabecera de la provincia que elijas. En el pago solo te pedimos la provincia y los datos de quien recibe, que debe llevar su carnet y el comprobante. Más detalle en la guía de <a href="{pagina:entrega-por-provincias}">entrega por provincias</a>.',
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'ver-motos',
			'titulo' => 'Ver las motos',
			'items'  => array(
				array(
					'titulo'    => 'Motos eléctricas',
					'texto'     => 'Todos los modelos publicados, con batería, autonomía declarada y entrega en cada ficha.',
					'categoria' => 'motos-electricas',
				),
			),
		),
	),
	'fuentes'      => array(
		array( 'texto' => 'Fichas técnicas del fabricante de cada modelo' ),
	),
);
