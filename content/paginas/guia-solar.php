<?php
/**
 * Guía «Cómo dimensionar un sistema solar para una casa en Cuba». Borrador: faltan las horas de sol de Cuba, los factores
 * de pérdida y la firma. Método genérico con supuestos explícitos; sin cifras inventadas.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'guia-solar',
	'tipo'         => 'guia',
	'titulo'       => 'Cómo dimensionar un sistema solar para tu casa en Cuba',
	'h1'           => 'Cómo dimensionar un sistema solar para una casa en Cuba',
	'meta_title'   => 'Dimensionar un sistema solar para casa en Cuba',
	'meta_desc'    => 'Calcula qué batería, qué inversor y cuánta potencia solar necesitas para mantener encendidos tus equipos en Cuba, con un método sencillo paso a paso.',
	'resumen'      => 'Comprar «un kit» sin calcular cuánto consumes es la forma más común de gastar de más o de quedarte corto. Aquí tienes el método de los instaladores, con una libreta y las etiquetas de tus equipos.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'autor'        => '[VERIFICAR: quién firma y revisa la guía]',
	'relacionadas' => array( 'entrega-por-provincias', 'que-puedes-enviar-a-cuba-aduana' ),
	'bloques'      => array(
		array(
			'tipo'     => 'intro',
			'parrafos' => array(
				'En una casa sin electricidad estable, un sistema solar puede mantener funcionando lo esencial durante los apagones: la nevera, las luces, un ventilador o el televisor. Esta guía te enseña a calcular lo que necesitas a partir de tus propios equipos.',
				'Es un método orientativo. No sustituye a un instalador: antes de comprar o conectar nada, confirma las cifras con las fichas del fabricante.',
			),
		),
		array(
			'tipo'     => 'callout',
			'variante' => 'info',
			'titulo'   => 'Qué vendemos hoy',
			'texto'    => 'Por ahora IslaBeya vende inversores, baterías y accesorios; los paneles solares los consigues aparte. El <a href="{armador}">armador de kits</a> te ayuda a elegir las piezas y te lo recuerda.',
		),
		array(
			'tipo'   => 'pasos',
			'id'     => 'metodo',
			'titulo' => 'El método en cinco pasos',
			'intro'  => 'Haz las cuentas en este orden. Cada paso usa el resultado del anterior.',
			'items'  => array(
				array(
					'titulo' => 'Lista tus equipos',
					'texto'  => 'Anota qué quieres mantener encendido en un apagón: nevera, luces, ventilador, televisor, bomba de agua. De cada uno apunta la potencia en vatios (W) que dice su etiqueta y las horas que lo usas al día.',
				),
				array(
					'titulo' => 'Calcula tu consumo diario',
					'texto'  => 'Para cada equipo: consumo diario (Wh) = potencia (W) × horas de uso. Suma todos. Ese total es lo que tu sistema debe producir y guardar cada día. Ejemplo inventado solo para explicar la cuenta: un ventilador de 50 W que funciona 8 horas gasta 50 × 8 = 400 Wh. Usa siempre los datos de tus etiquetas.',
				),
				array(
					'titulo' => 'Dimensiona la batería según tus horas de apagón',
					'texto'  => 'Capacidad de batería (Wh) = potencia de lo que enciendes (W) × horas de apagón que quieres cubrir ÷ profundidad de descarga. La profundidad de descarga es la parte de la batería que el fabricante permite gastar (viene en su ficha). Cuanto más larga sea la autonomía, mayor será la batería.',
				),
				array(
					'titulo' => 'Elige el inversor con margen',
					'texto'  => 'La potencia continua del inversor debe ser mayor que la suma de los equipos que se encienden a la vez. Neveras y bombas necesitan más potencia un instante al arrancar, y la ficha del inversor indica su potencia pico. Comprueba también que el voltaje de la batería y el del inversor coinciden.',
				),
				array(
					'titulo' => 'Calcula la potencia solar',
					'texto'  => 'Potencia de paneles (W) = consumo diario (Wh) ÷ horas de sol pico ÷ rendimiento del sistema. Las horas de sol pico dependen del lugar y de la época del año: consúltalas en las fuentes de abajo.',
				),
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'horas-de-sol',
			'titulo'   => 'Horas de sol en Cuba',
			'parrafos' => array(
				'Las horas de sol pico en Cuba son [VERIFICAR: cifra y rango por estación con su fuente: Global Solar Atlas o NREL PVWatts, citando fecha de consulta].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'rendimiento',
			'titulo'   => 'Pérdidas del sistema',
			'parrafos' => array(
				'Para el rendimiento del sistema usa [VERIFICAR: factor de pérdidas recomendado y fuente técnica].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'bateria',
			'titulo'   => 'Qué batería elegir',
			'parrafos' => array(
				'Hay baterías de litio (LiFePO4) y de plomo. Se diferencian sobre todo en la profundidad de descarga permitida y en los ciclos de carga que soportan. Compara siempre esos dos datos en la ficha del fabricante y no los des por hechos.',
				'Detalle por tipo: [VERIFICAR: profundidad de descarga y ciclos de cada tecnología según fabricantes del catálogo].',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'cargas-a-evitar',
			'titulo'   => 'Cargas que conviene evitar con batería',
			'parrafos' => array(
				'Los equipos que producen calor o frío intensos consumen mucho: aire acondicionado, calentadores de agua, planchas o cocinas eléctricas. Si los conectas, la batería se vacía rápido y el inversor necesita mucha más potencia. Piensa primero en lo esencial.',
			),
		),
		array(
			'tipo'   => 'texto',
			'id'     => 'errores-comunes',
			'titulo' => 'Errores comunes',
			'lista'  => array(
				'Mezclar baterías de distinto voltaje, capacidad o antigüedad.',
				'Usar cables demasiado finos o largos entre batería e inversor.',
				'Colocar los paneles donde les da sombra un árbol o un edificio.',
				'Calcular con la potencia de los equipos nuevos cuando los tuyos son antiguos y gastan más.',
			),
		),
		array(
			'tipo'   => 'enlaces',
			'id'     => 'siguientes-pasos',
			'titulo' => 'Siguientes pasos',
			'items'  => array(
				array(
					'titulo'  => 'Armador de kits solares',
					'texto'   => 'Elige inversor y batería y consulta disponibilidad por WhatsApp.',
					'armador' => true,
				),
				array(
					'titulo'    => 'Energía solar y baterías',
					'texto'     => 'Mira las piezas disponibles.',
					'categoria' => 'energia-solar',
				),
				array(
					'titulo' => 'Cómo se entrega tu pedido',
					'texto'  => 'Domicilio, recogida o cabecera según tu provincia.',
					'pagina' => 'entrega-por-provincias',
				),
			),
		),
	),
	'fuentes'      => array(
		array(
			'texto' => 'Global Solar Atlas (Banco Mundial y Solargis): irradiación por lugar',
			'url'   => 'https://globalsolaratlas.info/',
		),
		array(
			'texto' => 'NREL PVWatts: calculadora de producción solar',
			'url'   => 'https://pvwatts.nrel.gov/',
		),
		array( 'texto' => 'Fichas técnicas del fabricante de cada inversor y batería' ),
	),
);
