<?php
/**
 * Autocomprobación de los plurales del buscador (inc/search.php). No toca datos.
 * Se ejecuta con: wp --path=<sitio> eval-file tests/php/search.php
 *
 * @package IslaBeya
 */

( static function () {
	$fail  = array();
	$cases = array(
		'neveras' => 'nevera',
		'NEVERAS' => 'NEVERA',
		'motos'   => 'moto',
		'motores' => 'motor',
		'bases'   => 'base',
		'splits'  => 'split',
		'gas'     => 'gas',
		'tres'    => 'tres',
		'nevera'  => 'nevera',
	);
	foreach ( $cases as $word => $stem ) {
		if ( islabeya_search_stem( $word ) !== $stem ) {
			$fail[] = $word . ' => ' . islabeya_search_stem( $word );
		}
	}
	echo 'Buscador: ' . count( $cases ) . ' comprobaciones, ' . count( $fail ) . " fallos\n";
	foreach ( $fail as $f ) {
		echo "  FALLO: {$f}\n";
	}
} )();
