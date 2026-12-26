<?php
/**
 * Página «Harina Bonoli» (maqueta aprobada docs/maquetas/harina-bonoli.html). La pinta page-templates/harina.php, que lee
 * cada bloque por su `id`; precio, mínimo y sacos por tonelada están en inc/harina.php. Solo datos confirmados.
 *
 * @package IslaBeya
 */

return array(
	'slug'             => 'harina-bonoli',
	'tipo'             => 'harina',
	'titulo'           => 'Harina Bonoli',
	'h1'               => 'Harina Bonoli al por mayor',
	'meta_title'       => 'Harina Bonoli al por mayor para Cuba',
	'meta_desc'        => 'Harina de trigo Bonoli al por mayor para Cuba: por toneladas, desde 10 t, en sacos de 25 kg, a 680 USD la tonelada. Calcula tu pedido y consulta.',
	'resumen'          => 'Harina de trigo hecha en Turquía, en sacos de 25 kg, con entrega en Cuba. Para quien amasa todos los días.',
	'borrador_inicial' => true,
	'bloques'          => array(
		array(
			'id'       => 'bigbag',
			'titulo'   => 'Cada big bag equivale a 40 sacos',
			'parrafos' => array( 'Las bolsas cuadradas que ves en los camiones son big bags. Cada una equivale a 40 sacos de 25 kg, es decir, a 1 tonelada de harina de trigo.' ),
		),
		array(
			'id'       => 'pedido',
			'titulo'   => 'Tu pedido, saco a saco',
			'parrafos' => array( 'Mueve las toneladas en el selector de arriba: cada cuadro es un saco de 25 kg y cada grupo, un big bag.' ),
			'items'    => array(
				array(
					'id'     => 'precio',
					'titulo' => 'Precio de la harina',
					'texto'  => 'Son 17 USD por saco de 25 kg.',
				),
				array(
					'id'     => 'origen',
					'titulo' => 'Origen',
					'texto'  => 'Harina de trigo hecha en Turquía.',
				),
				array(
					'id'     => 'panaderias',
					'titulo' => 'Para panaderías',
					'texto'  => 'Pan, pastelería, dulcería y distribución.',
				),
				array(
					'id'     => 'saco',
					'titulo' => 'Cada saco',
					'texto'  => 'Manejable en el obrador y fácil de contar en el almacén.',
				),
			),
		),
		array(
			'id'       => 'volumen',
			'titulo'   => 'Elige tu pedido',
			'parrafos' => array( 'Toca una cantidad y toda la página se ajusta a tu pedido. El mínimo son 10 toneladas.' ),
		),
		array(
			'id'       => 'panes',
			'titulo'   => '¿Cuánto pan sale de tu pedido?',
			'parrafos' => array(
				'Elige el peso de la masa de cada pieza.',
				'Cálculo orientativo: 1 kg de harina da unos 1,6 kg de masa.',
			),
		),
		array(
			'id'       => 'dulces',
			'titulo'   => 'Para tus dulces',
			'parrafos' => array( 'Los mejores dulces empiezan con la mejor harina. Para dulcerías, pastelerías y repostería.' ),
			'items'    => array(
				array(
					'id'     => 'dulce-churros',
					'titulo' => 'Churros',
					'alt'    => 'Churros azucarados',
				),
				array(
					'id'     => 'dulce-rosquillas',
					'titulo' => 'Rosquillas',
					'alt'    => 'Rosquillas con azúcar',
				),
				array(
					'id'     => 'dulce-pasteleria',
					'titulo' => 'Pastelería',
					'alt'    => 'Vitrina con panes dulces y bollos',
				),
				array(
					'id'     => 'dulce-dulceria',
					'titulo' => 'Dulcería',
					'alt'    => 'Vitrina de dulces surtidos',
				),
			),
		),
		array(
			'id'       => 'recorrido',
			'titulo'   => 'Del puerto a tu negocio',
			'parrafos' => array( 'Fotos de cargamentos reales de Bonoli.' ),
			'items'    => array(
				array(
					'id'     => 'harina-puerto-grua',
					'titulo' => 'Llega al puerto',
					'texto'  => 'La grúa baja los big bags del barco al camión.',
					'alt'    => 'Grúa cargando big bags de harina Bonoli en un camión en el puerto',
				),
				array(
					'id'     => 'harina-carga-montacargas',
					'titulo' => 'Se carga',
					'texto'  => 'El montacargas los pasa a los remolques.',
					'alt'    => 'Montacargas cargando big bags de harina en un remolque',
				),
				array(
					'id'     => 'harina-remolque-puerto',
					'titulo' => 'Se revisa la carga',
					'texto'  => 'Cada remolque sale con su carga asegurada.',
					'alt'    => 'Remolque cargado de big bags en el puerto',
				),
				array(
					'id'     => 'harina-camion-muelle',
					'titulo' => 'Sale a destino',
					'texto'  => 'El camión sale hacia tu negocio.',
					'alt'    => 'Camión cargado de harina Bonoli en el muelle',
				),
			),
		),
		array(
			'id'       => 'cargamentos',
			'titulo'   => 'Nuestros cargamentos',
			'parrafos' => array( 'Lo que ves es lo que movemos: vídeos y fotos de nuestros propios cargamentos de Harina Bonoli. Antes de pedir, pregúntanos lo que necesites sobre tu envío y te respondemos por WhatsApp.' ),
			'items'    => array(
				array(
					'id'     => 'harina-video-apilado',
					'titulo' => 'Apilando big bags',
					'alt'    => 'Vídeo: un montacargas apila big bags de harina en el almacén',
					'video'  => 'harina-video-apilado.mp4',
				),
				array(
					'id'     => 'harina-video-almacen',
					'titulo' => 'Recorrido por el almacén',
					'alt'    => 'Vídeo: recorrido por el almacén con big bags de harina',
					'video'  => 'harina-video-almacen.mp4',
				),
				array(
					'id'     => 'harina-video-pilas',
					'titulo' => 'Listas para salir',
					'alt'    => 'Vídeo: pilas de big bags de harina en el almacén',
					'video'  => 'harina-video-pilas.mp4',
				),
				array(
					'id'     => 'harina-video-reserva',
					'titulo' => 'En almacén',
					'alt'    => 'Vídeo: big bags de harina almacenadas sobre lonas',
					'video'  => 'harina-video-reserva.mp4',
				),
				array(
					'id'     => 'harina-camion-barco-noche',
					'titulo' => 'Junto al barco',
					'alt'    => 'Camión con harina Bonoli junto al barco, de noche',
				),
				array(
					'id'     => 'harina-remolque-noche',
					'titulo' => 'Carga nocturna',
					'alt'    => 'Remolque cargado de big bags de noche',
				),
			),
		),
		array(
			'id'     => 'faq',
			'tipo'   => 'faq',
			'titulo' => 'Antes de pedir',
			'items'  => array(
				array(
					'p' => '¿Puedo comprar menos de 10 toneladas?',
					'r' => 'No. Se vende por contenedor, con un mínimo de 10 toneladas.',
				),
				array(
					'p' => '¿Hay un máximo de toneladas?',
					'r' => 'No. Desde 10 toneladas puedes pedir la cantidad que necesites.',
				),
				array(
					'p' => '¿Cuántos sacos son 10 toneladas?',
					'r' => '400 sacos de 25 kg, que equivalen a 10 big bags.',
				),
				array(
					'p' => '¿Cuánto cuesta la tonelada de harina Bonoli?',
					'r' => '680 USD por tonelada. Un pedido de 10 toneladas son 6.800 USD. En esta página ves también el importe aproximado en euros.',
				),
				array(
					'p' => '¿De dónde es la harina Bonoli?',
					'r' => 'Es harina de trigo hecha en Turquía.',
				),
				array(
					'p' => '¿Dónde se entrega?',
					'r' => 'La entrega es siempre en Cuba. Puedes ver también nuestra <a href="{pagina:entrega-por-provincias}">guía de entrega por provincias</a> de la tienda.',
				),
			),
		),
		array(
			'id'       => 'cierre',
			'titulo'   => '¿Preparamos tu contenedor?',
			'parrafos' => array(
				'Dinos cuántas toneladas y a dónde.',
				'¿Buscas otros productos? Mira la <a href="{url:shop}">tienda de productos para Cuba</a>.',
			),
		),
	),
);
