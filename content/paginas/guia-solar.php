<?php
/**
 * Guía «Cómo dimensionar un sistema solar para una casa en Cuba». Borrador: horas de sol (NASA POWER) y baterías integradas el 2026-12-22; falta la fecha de revisión y confirmar el
 * factor de pérdidas en la fuente oficial de NREL. Sin cifras inventadas.
 *
 * @package IslaBeya
 */

return array(
	'slug'         => 'guia-solar',
	'tipo'         => 'guia',
	'borrador_inicial' => true, // Guías retiradas del sitio (2026-12-25).
	'titulo'       => 'Cómo dimensionar un sistema solar para tu casa en Cuba',
	'h1'           => 'Cómo dimensionar un sistema solar para una casa en Cuba',
	'meta_title'   => 'Dimensionar un sistema solar para casa en Cuba',
	'meta_desc'    => 'Calcula qué batería, qué inversor y cuánta potencia solar necesitas para mantener encendidos tus equipos en Cuba, con un método sencillo paso a paso.',
	'resumen'      => 'Comprar «un kit» sin calcular cuánto consumes es la forma más común de gastar de más o de quedarte corto. Aquí tienes el método de los instaladores, con una libreta y las etiquetas de tus equipos.',
	'revisado'     => '[VERIFICAR: fecha de revisión]',
	'autor'        => 'Equipo IslaBeya',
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
					'texto'  => 'Para cada equipo: consumo diario (Wh) = potencia (W) × horas de uso. Suma todos. Ese total es lo que tu sistema debe producir y guardar cada día. Ejemplo para explicar la cuenta: un ventilador de 50 W que funciona 8 horas gasta 50 × 8 = 400 Wh al día. Usa siempre los datos de tus etiquetas.',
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
				'Una «hora de sol pico» equivale a 1 kWh de energía solar por metro cuadrado. En Cuba, de media anual, hay unas 5,2 o 5,3 al día en todo el país: la diferencia entre provincias es menor de 0,15. Lo que cambia de verdad es la estación.',
				'En La Habana, la media de diciembre a febrero ronda 3,9 horas (diciembre, el peor mes, 3,5; enero, 3,7); de marzo a mayo, 6,2; de junio a agosto, 6,2; y de septiembre a noviembre, 4,7. Santiago de Cuba, Pinar del Río y el centro del país dan cifras muy parecidas (en diciembre, entre 3,8 y 4,0).',
				'<strong>Dimensiona con el mes malo</strong> (unas 3,5 horas), no con la media: si el sistema te basta en diciembre, te sobra el resto del año.',
			),
			'despues'  => array( 'Datos: NASA POWER, climatología 2001–2025, irradiación sobre superficie horizontal con cielo real, en puntos de referencia de cada zona; consultados el 21 de diciembre de 2026. Un panel inclinado hacia el sur recibe algo más. Son cifras orientativas, no mediciones de tu tejado.' ),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'rendimiento',
			'titulo'   => 'Pérdidas del sistema',
			'parrafos' => array(
				'Los paneles no rinden el 100 % de su placa: se pierde energía por suciedad, sombras, cableado, calor y conversión. Como rendimiento del sistema puedes usar 0,86 (pérdidas del 14 %). [VERIFICAR: confirmar el 14 % por defecto de PVWatts en la documentación oficial de NREL, https://developer.nrel.gov/docs/solar/pvwatts/v8/]',
				'Con el ejemplo del ventilador (400 Wh al día): con el mes malo (3,5 horas), 400 ÷ 3,5 ÷ 0,86 ≈ 133 W de paneles; con la media anual (5,26 horas), ≈ 88 W.',
			),
		),
		array(
			'tipo'     => 'texto',
			'id'       => 'bateria',
			'titulo'   => 'Qué batería elegir',
			'parrafos' => array(
				'Hay baterías de litio (LiFePO4) y de plomo. Se diferencian sobre todo en la profundidad de descarga permitida y en los ciclos de carga que soportan. Compara siempre esos dos datos en la ficha del fabricante y no los des por hechos.',
				'Las baterías LiFePO4 Sako del catálogo (de 5,12 a 32 kWh, 51,2 V) declaran, según el fabricante, <strong>más de 6000 ciclos (10 años)</strong> y <strong>5 años de garantía</strong>.',
			),
			'lista'    => array(
				'El <a href="{armador}">armador de kits</a> calcula la batería contando solo el 90 % de su capacidad (más margen de seguridad) y el inversor con un margen de 1,25 sobre lo que enciendes. Son supuestos del armador, no datos del fabricante.',
				'Profundidad de descarga recomendada por el fabricante: [VERIFICAR: pedir al proveedor; las fichas del catálogo no la declaran].',
			),
			'despues'  => array( 'Ejemplo con el ventilador (400 Wh al día): 400 ÷ 0,9 ≈ 445 Wh de batería; cualquier batería del catálogo lo cubre.' ),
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
					'categoria' => 'energia',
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
		array(
			'texto' => 'NASA POWER: datos de irradiación solar (climatología 2001–2025)',
			'url'   => 'https://power.larc.nasa.gov/',
		),
	),
);
