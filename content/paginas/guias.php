<?php
/**
 * Índice de guías: reúne por tema las páginas informativas. Solo enseña las ya publicadas (bloque `enlaces`: los
 * destinos en borrador se descartan y el grupo sin ninguna se oculta). Nace en borrador; publicar con
 * `wp islabeya paginas publicar guias` cuando haya al menos dos guías publicadas. Sin datos de negocio.
 *
 * @package IslaBeya
 */

return array(
	'slug'             => 'guias',
	'tipo'             => 'indice',
	'titulo'           => 'Guías',
	'h1'               => 'Guías para comprar para Cuba',
	'meta_title'       => 'Guías para comprar para Cuba',
	'meta_desc'        => 'Todas las guías de IslaBeya en un sitio: entrega por provincias, comprar desde otro país, energía solar, motos eléctricas y respuestas a las dudas más comunes.',
	'resumen'          => 'Todo lo que conviene saber antes de comprar para Cuba, ordenado por tema. Elige el que necesitas.',
	'borrador_inicial' => true,
	'bloques'          => array(
		array(
			'tipo'   => 'enlaces',
			'id'     => 'entrega',
			'tema'   => 'entrega',
			'titulo' => 'Entrega',
			'items'  => array(
				array(
					'titulo' => 'Entrega por provincias',
					'texto'  => 'Cómo llega tu pedido: a domicilio, en la tienda o en la cabecera de provincia.',
					'pagina' => 'entrega-por-provincias',
				),
				array(
					'titulo' => 'Qué puedes enviar a Cuba y la aduana',
					'texto'  => 'Dónde consultar las normas y qué documentos conviene guardar.',
					'pagina' => 'que-puedes-enviar-a-cuba-aduana',
				),
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'comprar-desde-fuera',
			'tema'   => 'comprar',
			'titulo' => 'Comprar desde fuera de Cuba',
			'items'  => array(
				array(
					'titulo' => 'Desde España',
					'texto'  => 'Eliges, indicas quién recibe y pagas desde aquí; el pedido se entrega en Cuba.',
					'pagina' => 'comprar-para-cuba-desde-espana',
				),
				array(
					'titulo' => 'Desde Latinoamérica',
					'texto'  => 'La misma compra desde México, Panamá u otros países de la región.',
					'pagina' => 'comprar-para-cuba-desde-latinoamerica',
				),
				array(
					'titulo' => 'Desde Estados Unidos',
					'texto'  => 'Qué tener en cuenta si compras desde EE. UU.',
					'pagina' => 'comprar-para-cuba-desde-estados-unidos',
				),
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'energia-solar',
			'tema'   => 'solar',
			'titulo' => 'Energía solar',
			'items'  => array(
				array(
					'titulo' => 'Cómo dimensionar un sistema solar',
					'texto'  => 'Calcula batería, inversor y potencia a partir de tus propios equipos.',
					'pagina' => 'guia-solar',
				),
				array(
					'titulo'  => 'Arma tu kit solar',
					'texto'   => 'Elige las piezas y consulta su disponibilidad por WhatsApp.',
					'armador' => true,
				),
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'motos',
			'tema'   => 'motos',
			'titulo' => 'Motos eléctricas',
			'items'  => array(
				array(
					'titulo' => 'Motos eléctricas para Cuba',
					'texto'  => 'Batería, garantía y repuestos pesan más que la potencia del motor.',
					'pagina' => 'motos-electricas-para-cuba',
				),
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'ayuda',
			'tema'   => 'ayuda',
			'titulo' => 'Ayuda y sobre IslaBeya',
			'items'  => array(
				array(
					'titulo' => 'Preguntas frecuentes',
					'texto'  => 'Respuestas cortas a lo que más nos preguntan.',
					'pagina' => 'preguntas-frecuentes',
				),
				array(
					'titulo' => 'Sobre nosotros',
					'texto'  => 'Quiénes somos y cómo funciona un marketplace.',
					'pagina' => 'sobre-nosotros',
				),
			),
		),
	),
);
