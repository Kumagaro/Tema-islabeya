<?php
/**
 * Guía «Qué puedes enviar a Cuba y qué dice la aduana». Solo estructura y fuentes oficiales: SIEMPRE borrador hasta tener
 * el texto oficial, la fecha y la revisión legal. No se escribe ninguna cifra ni arancel.
 *
 * @package IslaBeya
 */

return array(
	'slug'             => 'que-puedes-enviar-a-cuba-aduana',
	'tipo'             => 'guia',
	'siempre_borrador' => true,
	'titulo'           => 'Qué puedes enviar a Cuba y qué dice la aduana',
	'h1'               => 'Qué puedes enviar a Cuba y qué dice la aduana',
	'meta_title'       => 'Qué puedes enviar a Cuba y qué dice la aduana',
	'meta_desc'        => 'Qué preguntar y dónde mirar antes de enviar productos a Cuba: fuentes oficiales, documentos que conviene guardar y qué hace IslaBeya.',
	'resumen'          => 'Las normas de aduana han cambiado varias veces. Esta guía no repite cifras de memoria: te indica dónde mirar, qué preguntar y qué documentos conviene guardar.',
	'revisado'         => '[VERIFICAR: fecha de revisión y revisión legal]',
	'autor'            => '[VERIFICAR: quién firma]',
	'relacionadas'     => array( 'entrega-por-provincias', 'preguntas-frecuentes' ),
	'bloques'          => array(
		array(
			'tipo'     => 'callout',
			'variante' => 'aviso',
			'titulo'   => 'Las normas cambian',
			'texto'    => 'Confirma siempre con la aduana antes de enviar. IslaBeya no ofrece asesoramiento aduanero. Esta guía se revisó el [VERIFICAR: fecha].',
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'quien-envia',
			'titulo'   => 'Quién envía y quién recibe',
			'parrafos' => array(
				'En IslaBeya compras un producto que se entrega en Cuba. Si el pedido pasa o no por aduana depende de la tienda: [VERIFICAR: modelo logístico real de cada tienda].',
			),
		),
		array(
			'tipo'      => 'tabla',
			'id'        => 'por-categoria',
			'titulo'    => 'Qué dice la norma por categoría',
			'cabeceras' => array( 'Categoría', 'Norma vigente', 'Documentos', 'Fuente' ),
			'filas'     => array(
				array( 'Alimentos', '[VERIFICAR + fuente oficial]', '[VERIFICAR]', '[VERIFICAR]' ),
				array( 'Medicinas y aseo', '[VERIFICAR + fuente oficial]', '[VERIFICAR]', '[VERIFICAR]' ),
				array( 'Electrodomésticos', '[VERIFICAR + fuente oficial]', '[VERIFICAR]', '[VERIFICAR]' ),
				array( 'Equipos solares y baterías de litio', '[VERIFICAR + fuente oficial]', '[VERIFICAR]', '[VERIFICAR]' ),
				array( 'Motos', '[VERIFICAR + fuente oficial]', '[VERIFICAR]', '[VERIFICAR]' ),
				array( 'Materiales de construcción', '[VERIFICAR + fuente oficial]', '[VERIFICAR]', '[VERIFICAR]' ),
			),
		),
		array(
			'tipo'   => 'pasos',
			'id'     => 'como-comprobar',
			'titulo' => 'Cómo comprobar una norma',
			'items'  => array(
				array(
					'titulo' => 'Busca la fuente oficial',
					'texto'  => 'Abre la web de la Aduana General de la República de Cuba y la Gaceta Oficial. No te fíes de resúmenes de terceros.',
				),
				array(
					'titulo' => 'Anota la fecha y el número',
					'texto'  => 'Apunta el número de la norma, su fecha y el artículo que te afecta.',
				),
				array(
					'titulo' => 'Pregunta antes de comprar',
					'texto'  => 'Si algo no está claro, consulta a la aduana. Guarda el comprobante de compra: te lo pedirán al recibir.',
				),
			),
		),
	),
	'fuentes'          => array(
		array( 'texto' => 'Aduana General de la República de Cuba [VERIFICAR: URL y sección vigente]' ),
		array( 'texto' => 'Gaceta Oficial de la República de Cuba [VERIFICAR: números de Gaceta de cada norma, con fecha]' ),
	),
);
