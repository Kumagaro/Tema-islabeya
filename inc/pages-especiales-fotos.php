<?php
/**
 * Fotos de Wikimedia Commons de las guías (assets/img/guias): texto alternativo, autor, licencia, origen y
 * alto de la versión de 960 px. La atribución se pinta al pie de cada guía.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Catálogo de fotos.
 *
 * @return array[] clave => { alt, autor, licencia, url, alto }
 */
function islabeya_pe_catalogo() {
	return array(
		'madrid' => array( 'Gran Vía de Madrid', 'Felipe Gabaldón from Spain', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Gran_V%C3%ADa_(Madrid)_42.jpg', 639 ),
		'malecon-auto' => array( 'Auto clásico azul por el Malecón de La Habana', 'Ezarate This is a retouched picture, which means that it has been digital', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:AvMalecon-LaHabanaCuba-04735.jpg', 624 ),
		'auto-amarillo' => array( 'Auto clásico amarillo en una calle de La Habana', 'Wolf Schram wolfbroadcast', 'CC0', 'https://commons.wikimedia.org/wiki/File:Yellow_vintage_car_Havana_(Unsplash).jpg', 452 ),
		'miami' => array( 'Edificios de Miami frente a la bahía', 'Wilfredo Rodríguez (Wilfredor)', 'CC0', 'https://commons.wikimedia.org/wiki/File:Miami_skyline_across_Biscayne_Bay_02.jpg', 640 ),
		'malecon' => array( 'El Malecón de La Habana junto al mar', 'RenaatPeeters', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Malec%C3%B3n_0197_crp.jpg', 540 ),
		'capitolio-autos' => array( 'Autos clásicos frente al Capitolio de La Habana', 'Fraganda', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:National-Capitol-and-classic-cars-in-Havana-Cuba-225-031-061A.jpg', 640 ),
		'panama' => array( 'Ciudad de Panamá vista desde la bahía', 'Ángel López', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Panama_City_Skyline_2017.jpg', 471 ),
		'letrero-cuba' => array( 'Letrero de Cuba y bandera cubana', 'Marcel601', 'CC0', 'https://commons.wikimedia.org/wiki/File:Cuba_sign_with_Cuban_flag_Malecon_Havana_2026.jpg', 540 ),
		'auto-verde' => array( 'Auto clásico verde en una avenida de La Habana', 'Tony Hisgett from Birmingham, UK', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:American_car_Havana_(3202922201).jpg', 580 ),
		'vinales' => array( 'Valle de Viñales, Pinar del Río', 'Severin.stalder', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Vi%C3%B1ales_Valley.jpg', 540 ),
		'calle-habana' => array( 'Calle de La Habana con un auto verde', 'Eva Blue evablue', 'CC0', 'https://commons.wikimedia.org/wiki/File:Vintage_car_driving_in_Centro_Havana_(Unsplash).jpg', 632 ),
		'malecon-calle' => array( 'Calle junto al Malecón de La Habana', 'Bryan Ledgard', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Malecon,_Havana_(14173993073).jpg', 640 ),
		'casa-solar' => array( 'Casa de campo con un panel solar', 'Óðinn', 'CC BY-SA 2.5 ca', 'https://commons.wikimedia.org/wiki/File:Aguada_Pico_Cuba.jpg', 621 ),
		'instalador' => array( 'Técnico montando paneles solares', 'Sgt. Adrian Borunda', 'Public domain', 'https://commons.wikimedia.org/wiki/File:A_renewable_GTMO_141121-Z-CZ735-033.jpg', 640 ),
		'paneles' => array( 'Paneles solares en el patio de una casa', 'Ji-Elle', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Lomas_de_Banao-Panneaux_solaires_(3).jpg', 720 ),
		'moto-capitolio' => array( 'Moto circulando frente al Capitolio de La Habana', 'AndyLeungHK', 'CC0', 'https://commons.wikimedia.org/wiki/File:Cuba_Havana_Caribbean_Old_Habana_Building_Travel.jpg', 640 ),
		'motos-mural' => array( 'Dos motos aparcadas junto a un mural en Cuba', 'Anagoria', 'CC BY 3.0', 'https://commons.wikimedia.org/wiki/File:2012-Havanna_Haeuserwand_anagoria.JPG', 640 ),
		'motos-calle' => array( 'Dos motos aparcadas en una calle de La Habana', 'Wiki.cullin', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Motorcycles_in_Old_Havana.jpg', 640 ),
		'barrio-chino' => array( 'Moto en el Barrio Chino de La Habana', 'Rômulo Ferreira', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Chinatown_in_Havana_(39021898870).jpg', 720 ),
		'carguero' => array( 'Barco de carga en la bahía de La Habana', 'Thomassin Mickaël', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Leyden_freighter,_Havana_Harbor.jpg', 640 ),
		'muelle' => array( 'Barco atracado en el puerto de La Habana', 'Adam Jones Adam63', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Couple_at_Harborfront_-_Habana_Vieja_-_Havana_-_Cuba.JPG', 720 ),
		'puerto-autos' => array( 'Autos aparcados frente al puerto de La Habana', 'Gorupdebesanez', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Chevrolet_classic_car_in_Havana_Harbor_(April_2003).jpg', 638 ),
		'valle' => array( 'Mogotes y palmas en el valle de Viñales', 'DominiqueMichel', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Vi%C3%B1ales.jpg', 638 ),
		'taxi' => array( 'Taxi clásico azul en La Habana', 'Pedro Szekely from Los Angeles, USA', 'CC BY-SA 2.0', 'https://commons.wikimedia.org/wiki/File:Havana_(33381582211).jpg', 640 ),
		'oleaje' => array( 'Olas contra el muro del Malecón', 'PLBechly', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:1_Malecon_Havana.jpg', 718 ),
		'camioneta' => array( 'Camioneta roja clásica en una calle cubana', 'Adam Jones Adam63', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Street_Scene_in_Habana_Vieja_-_Havana_-_Cuba.jpg', 720 ),
		'palmas' => array( 'Palmas reales en Viñales', 'UnifiedFunctionality', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Valle_de_Vi%C3%B1ales_-_July_2023.jpg', 720 ),
		'cuba-cielo' => array( 'Avenida del Malecón bajo un cielo azul', 'Devyn Caldwell', 'CC BY 2.0', 'https://commons.wikimedia.org/wiki/File:Cuba_Trip_Feb-2018-003.jpg', 720 ),
		'capitolio' => array( 'Autos clásicos junto al Capitolio', 'Laslovarga', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Classic_cars_in_Cuba,_Havana_-_Laslovarga004.JPG', 720 ),
		'bohio' => array( 'Bohío campesino en Viñales', 'Hyppolyte de Saint-Rambert', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Vi%C3%B1ales_Cuba_HDSR_S5is_Cuba1_392.jpg', 720 ),
	);
}
