<?php
/**
 * Batería común de la política de contraseñas (P-051, D12). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/password-policy.php
 * Los mismos casos (tests/fixtures/password-cases.json) los ejecuta tests/e2e/f4-password.spec.mjs contra el JS.
 *
 * @package IslaBeya
 */

$islabeya_cases = json_decode( file_get_contents( __DIR__ . '/../fixtures/password-cases.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Archivo local.
$islabeya_fail  = 0;

foreach ( $islabeya_cases as $islabeya_case ) {
	$islabeya_got = islabeya_password_policy_failed( $islabeya_case['password'] );
	$islabeya_ok  = $islabeya_got === $islabeya_case['failed']
		&& count( islabeya_password_policy_errors( $islabeya_case['password'] ) ) === count( $islabeya_case['failed'] );
	if ( ! $islabeya_ok ) {
		++$islabeya_fail;
		WP_CLI::warning( sprintf( 'FALLA «%s»: esperado [%s], obtenido [%s]', $islabeya_case['nota'], implode( ',', $islabeya_case['failed'] ), implode( ',', $islabeya_got ) ) );
	}
}

// Los errores no culpan y salen en español; sin incumplimientos la lista queda vacía.
if ( array() !== islabeya_password_policy_errors( 'abcdefg1' ) ) {
	++$islabeya_fail;
	WP_CLI::warning( 'abcdefg1 debería cumplir.' );
}

if ( $islabeya_fail ) {
	WP_CLI::error( "$islabeya_fail casos con fallo." );
}
WP_CLI::success( count( $islabeya_cases ) . ' casos de contraseña correctos.' );
