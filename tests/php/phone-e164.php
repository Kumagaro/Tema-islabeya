<?php
/**
 * Autocomprobación de islabeya_phone_e164() (P-056, D6). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/phone-e164.php
 *
 * @package IslaBeya
 */

$islabeya_cases = array(
	array( 'CU', '5 123 4567', '+5351234567' ),
	array( 'CU', '+53 5 123 4567', '+5351234567' ),   // Prefijo repetido.
	array( 'CU', '5312 3456', '+53 53123456' ),       // Empieza por 53 pero es nacional: no se toca.
	array( 'ES', '0612345678', '+34612345678' ),      // Cero inicial.
	array( 'ES', '+34 612 345 678', '+34612345678' ),
	array( 'US', '(305) 555-0100', '+13055550100' ),
	array( 'US', '1 305 555 0100', '+13055550100' ),  // Prefijo repetido (11 cifras).
	array( 'MX', '52 1234 5678', '+525212345678' ),   // 10 cifras que empiezan por 52: nacional.
	array( 'MX', '+52 55 1234 5678', '+525512345678' ),
	array( 'CO', '57 300 123 4567', '+573001234567' ),
	array( 'CO', '300 123 4567', '+573001234567' ),
	array( 'PA', '6123 4567', '+50761234567' ),
	array( 'PE', '51 912 345 678', '+51912345678' ),
	array( 'PE', '912 345 678', '+51912345678' ),
	array( 'UY', '099 123 456', '+59899123456' ),
	array( 'ZZ', '5 123 4567', '' ),                  // País inexistente.
	array( 'CU', '12345', '' ),                       // Demasiado corto.
	array( 'CU', '', '' ),
	array( 'US', '1234567890123456', '' ),            // Más de 15 dígitos.
);

$islabeya_fail = array();
foreach ( $islabeya_cases as $islabeya_case ) {
	$islabeya_got  = islabeya_phone_e164( $islabeya_case[0], $islabeya_case[1] );
	$islabeya_want = str_replace( ' ', '', $islabeya_case[2] );
	if ( $islabeya_got !== $islabeya_want ) {
		$islabeya_fail[] = sprintf( '%s "%s": esperado "%s", obtenido "%s"', $islabeya_case[0], $islabeya_case[1], $islabeya_want, $islabeya_got );
	}
}

if ( $islabeya_fail ) {
	WP_CLI::error( "P-056 falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'P-056: ' . count( $islabeya_cases ) . ' casos de E.164 correctos.' );
