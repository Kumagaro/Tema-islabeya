<?php
/**
 * «Sobre nosotros». Borrador hasta tener los datos de la empresa (razón social, NIF, dirección, contacto, pagos).
 * Sustituye al Lorem ipsum de /about/ (301 cuando esta página esté publicada).
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'sobre-nosotros',
	'tipo'         => 'sobre-nosotros',
	'titulo'       => 'Sobre nosotros',
	'h1'           => 'Sobre IslaBeya',
	'meta_title'   => 'Sobre IslaBeya: tiendas y entrega en Cuba por provincias',
	'meta_desc'    => 'Conoce IslaBeya, el marketplace donde tiendas independientes venden productos para Cuba, con entrega a domicilio, recogida en tienda o en la cabecera.',
	'resumen'      => 'IslaBeya reúne tiendas independientes que venden productos para Cuba. Compras en un solo sitio y cada tienda entrega lo suyo, según la provincia.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'autor'        => '',
	'relacionadas' => array( 'entrega-por-provincias', 'preguntas-frecuentes' ),
	'bloques'      => array(
		array(
			'tipo'     => 'texto',
			'id'       => 'quienes-somos',
			'titulo'   => 'Quiénes somos',
			'parrafos' => array(
				'IslaBeya es un marketplace para comprar productos que se entregan en Cuba. Cada tienda publica sus productos, fija sus condiciones de entrega y atiende a sus clientes. Tú compras desde donde estés y el pedido se entrega en Cuba a la persona que indiques.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'la-empresa',
			'titulo'   => 'La empresa',
			'parrafos' => array(
				'IslaBeya está operada por [VERIFICAR: razón social y forma jurídica], con NIF [VERIFICAR: NIF/CIF] y domicilio en [VERIFICAR: dirección completa]. Puedes escribirnos a [VERIFICAR: correo de atención] o por WhatsApp al [VERIFICAR: teléfono].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'marketplace',
			'titulo'   => 'Cómo funciona un marketplace',
			'parrafos' => array(
				'En IslaBeya no compras a una sola tienda: cada producto lo vende una tienda concreta, cuyo nombre ves en la ficha y en su página. Puedes llenar un carrito con productos de varias tiendas y pagar una sola vez. Cada tienda prepara y entrega lo suyo, así que en un mismo pedido puedes tener formas de entrega distintas; te lo mostramos con claridad antes de pagar.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'como-llega',
			'titulo'   => 'Cómo llega tu pedido',
			'parrafos' => array( 'Hay tres formas de entrega y cada ficha te dice cuál aplica:' ),
			'lista'    => array(
				'<strong>Te lo llevamos a casa.</strong> Entrega a domicilio en la provincia y el municipio que elijas, dentro de las zonas de esa tienda.',
				'<strong>Lo recoges tú.</strong> Recoges el producto en la tienda, cuya dirección aparece en la ficha.',
				'<strong>Entrega en la cabecera de provincia.</strong> Las motos viajan con un transportista y se entregan en la cabecera de la provincia que elijas.',
			),
			'despues'  => array( 'Todo el detalle está en la guía de <a href="{pagina:entrega-por-provincias}">entrega por provincias</a>.' ),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'pagos',
			'titulo'   => 'Pagos',
			'parrafos' => array(
				'Puedes pagar con [VERIFICAR: métodos activos hoy]. El importe y la moneda se muestran en el carrito antes de confirmar: [VERIFICAR: moneda de cobro y recargos]. IslaBeya no ofrece envío de dinero ni remesas: vendemos productos que se entregan en Cuba.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'atencion',
			'titulo'   => 'Atención al cliente',
			'parrafos' => array(
				'Atendemos por [VERIFICAR: canales] en horario [VERIFICAR: horario y zona horaria]. Puedes seguir tu pedido desde «Mi cuenta» y en la página de seguimiento.',
			),
		),
		array(
			'tipo'   => 'texto',
			'id'     => 'confianza',
			'titulo' => 'Confianza',
			'lista'  => array(
				'Cada tienda tiene su página pública con productos, ubicación y condiciones.',
				'Los productos de recogida muestran la dirección de la tienda.',
				'Conserva el comprobante: te lo pedirán al recibir o recoger.',
				'Lee los <a href="{pagina:terminos-y-condiciones-compradores}">términos y condiciones</a> y la <a href="{pagina:politica-de-devoluciones}">política de devoluciones</a>.',
			),
		),
	),
	'fuentes'      => array(),
);
