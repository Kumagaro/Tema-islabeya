/**
 * E4: checkout con entrega mixta (docs/pasos-entrega-v2-e4.md, spec-entrega-v2 §4).
 * Usa los datos de tests/tmp-e4/crear.php (JSON en tests/tmp-e4/sesion.json; se borran con borrar.php) y la pasarela
 * de prueba «Pago de prueba» (islabeya_test). Los pedidos se hacen con e4@example.test para poder borrarlos.
 * Con ISLABEYA_CAPTURAS=<carpeta> guarda capturas; ISLABEYA_VW=1024|768 cambia el ancho de escritorio.
 * Se ejecuta con --workers=1, un test por comando (-g), con --project=escritorio o movil.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import { execFileSync } from 'node:child_process';

const S = JSON.parse( fs.readFileSync( 'tests/tmp-e4/sesion.json', 'utf8' ) );
const CAP = process.env.ISLABEYA_CAPTURAS;
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) => execFileSync( PHP, [ 'C:/laragon2/bin/wp-cli/wp-cli.phar', '--path=C:/laragon2/www/islabeya-ref', ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();
const PASO = ( n ) => `.islabeya-checkout-step[data-step="${ n }"]`;
const sinCarga = ( page ) => page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 150000 } );

test.describe.configure( { timeout: 290000 } );
test.use( { actionTimeout: 90000 } );
if ( process.env.ISLABEYA_VW ) {
	test.use( { viewport: { width: Number( process.env.ISLABEYA_VW ), height: 900 } } );
}

const cap = async ( page, nombre ) => {
	if ( CAP ) {
		await page.screenshot( { path: `${ CAP }/${ nombre }-${ page.viewportSize().width }.png`, fullPage: true } );
	}
};

/** Carrito por AJAX de WooCommerce (sin pintar páginas) y apertura del checkout. */
async function abrir( page, items ) {
	for ( const [ id, cantidad ] of items ) {
		const r = await page.request.post( '/?wc-ajax=add_to_cart', { form: { product_id: String( id ), quantity: String( cantidad ) } } );
		expect( r.ok() ).toBeTruthy();
	}
	await page.goto( '/checkout/' );
	await sinCarga( page );
}

async function contacto( page ) {
	await page.fill( '#billing_first_name', 'María' );
	await page.fill( '#billing_last_name', 'González' );
	await page.fill( '#billing_email', 'e4@example.test' );
	await page.fill( '#billing_phone', '55512345' );
	if ( ! ( await page.locator( '#billing_country' ).inputValue() ) ) {
		await page.selectOption( '#billing_country', 'CU' );
	}
	await page.selectOption( '#billing_state', 'La Habana' );
	await sinCarga( page );
	const municipio = await page.locator( '#billing_city option' ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean )[ 0 ] );
	await page.selectOption( '#billing_city', municipio );
	if ( await page.locator( '[data-step="1"] #billing_identity_card' ).count() ) {
		await page.fill( '#billing_identity_card', '90010112345' );
	}
	await page.fill( '#billing_address_1', 'Calle 1 #2 entre 3 y 4' );
}

const siguiente = async ( page, paso ) => {
	await page.locator( `${ PASO( paso ) } .islabeya-checkout-btn--next` ).click();
};
const activo = ( page, paso ) => expect( page.locator( PASO( paso ) ) ).toHaveClass( /is-active/, { timeout: 150000 } );

/** Cambia un control y espera el recálculo del pedido (update_order_review). */
async function recalcular( page, accion ) {
	const respuesta = page.waitForResponse( ( r ) => r.url().includes( 'update_order_review' ), { timeout: 150000 } );
	await accion();
	await respuesta;
	await sinCarga( page );
}

const elegirProvincia = ( page, provincia ) => recalcular( page, () => page.selectOption( '#shipping_state', provincia, { force: true } ) );
const linea = ( page, nombre ) => page.locator( '.islabeya-entrega-paso .islabeya-entrega__linea', { hasText: nombre } );
const elegir = ( page, nombre, que ) => recalcular( page, () => linea( page, nombre ).getByText( que === 'domicilio' ? 'Quiero que me lo lleven' : 'Lo recojo en la tienda' ).click() );

async function destinatario( page, { municipio, direccion = true } ) {
	if ( municipio ) {
		await recalcular( page, () => page.selectOption( '#shipping_city', municipio, { force: true } ) );
	}
	await page.fill( '#shipping_first_name', 'Luis' );
	await page.fill( '#shipping_last_name', 'Gómez' );
	await page.fill( '#shipping_phone', '51234567' );
	await page.fill( '#shipping_identity_card', '85010112345' );
	if ( direccion ) {
		await page.fill( '#shipping_address_1', 'Calle 5 entre 6 y 7' );
		await page.fill( '#shipping_house_number', '12' );
	}
}

const bloque = ( page, forma, donde = '' ) => page.locator( `${ donde } .islabeya-entrega-bloque--${ forma }` );
const colorIcono = ( loc ) => loc.locator( '.islabeya-entrega-bloque__icono' ).first().evaluate( ( e ) => getComputedStyle( e ).backgroundColor );
const COLOR = { domicilio: 'rgb(10, 107, 71)', recogida: 'rgb(143, 59, 0)', cabecera: 'rgb(11, 79, 156)' };

async function pagarYConfirmar( page ) {
	await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
	const t0 = Date.now();
	page.on( 'response', async ( r ) => {
		if ( r.url().includes( 'wc-ajax=checkout' ) ) {
			console.log( `checkout ${ r.status() } en ${ Math.round( ( Date.now() - t0 ) / 1000 ) } s: ${ ( await r.text().catch( () => '' ) ).slice( 0, 160 ) }` );
		}
	} );
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received\/\d+/, { timeout: 240000, waitUntil: 'commit' } ); // la página de confirmación puede tardar en terminar de cargar
	await expect( page.locator( '.islabeya-done__title' ) ).toBeVisible( { timeout: 200000 } );
	return page.url().match( /order-received\/(\d+)/ )[ 1 ];
}

const sinX = async ( page ) => {
	const w = await page.evaluate( () => [ document.documentElement.scrollWidth, document.documentElement.clientWidth ] );
	expect( w[ 0 ], 'desborde horizontal' ).toBeLessThanOrEqual( w[ 1 ] );
};

test( 'solo recogida: paso de entrega con la persona que recoge, bloque naranja y casilla obligatoria', async ( { page } ) => {
	await abrir( page, [ [ S.ids.solo, 2 ], [ S.ids.solo2, 1 ] ] );
	await expect( page.locator( '.islabeya-checkout-step__header' ) ).toHaveText( [ /^\s*1\s+Datos de contacto\s*$/, /^\s*2\s+Entrega\s*$/, /^\s*3\s+Método de pago\s*$/ ] );
	await expect( page.locator( '.islabeya-checkout-products__item .islabeya-forma--recogida' ) ).toHaveCount( 2 );
	await cap( page, 'recogida-0-inicio' );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Villa Clara' ); // la de las dos tiendas: la provincia es obligatoria y limita la compra
	await expect( page.locator( '.islabeya-entrega-bloqueo' ) ).toHaveCount( 0 );
	await destinatario( page, { direccion: false } );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	const b = bloque( page, 'recogida', PASO( 3 ) );
	await expect( b ).toBeVisible();
	await expect( b.locator( 'h4' ) ).toHaveText( 'Lo recoges tú' );
	expect( await colorIcono( b ) ).toBe( COLOR.recogida );
	await expect( page.locator( `${ PASO( 3 ) } .islabeya-entrega__aviso` ) ).toHaveCount( 0 ); // una sola forma: sin aviso
	for ( const t of [ 'Tienda Uno E4', 'Tienda Tres E4', 'Calle 1 n.º 2 entre A y B', '+5355550000', 'Santa Clara, Villa Clara', 'Remedios, Villa Clara' ] ) {
		await expect( b ).toContainText( t );
	}
	await expect( bloque( page, 'domicilio', PASO( 3 ) ) ).toHaveCount( 0 );
	await expect( page.locator( '#islabeya_ack_recogida' ) ).not.toBeChecked();
	await cap( page, 'recogida-1-pago' );
	await sinX( page );

	// Sin la casilla no se crea el pedido: alerta, mensaje asociado al campo y foco.
	await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
	await page.locator( '#place_order' ).click();
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toBeVisible( { timeout: 150000 } );
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toContainText( 'Marca la casilla para confirmar que recogerás estos productos en la tienda' );
	await expect( page ).not.toHaveURL( /order-received/ );
	const casilla = page.locator( '#islabeya_ack_recogida' );
	await expect( casilla ).toBeFocused();
	await expect( casilla ).toHaveAttribute( 'aria-invalid', 'true' );
	const error = page.locator( '#islabeya_ack_recogida-error' );
	await expect( error ).toContainText( 'casilla' );
	expect( await casilla.getAttribute( 'aria-describedby' ) ).toMatch( /islabeya_ack_recogida(-error|_description)/ );
	await cap( page, 'recogida-2-error-casilla' );

	// Marcada la casilla, el error se va y el pedido se crea.
	await casilla.check();
	await expect( error ).toHaveCount( 0 );
	const id = await pagarYConfirmar( page );
	await expect( page.locator( '.islabeya-entrega-pedido .islabeya-entrega-bloque--recogida' ) ).toBeVisible();
	await expect( page.locator( '.islabeya-entrega-pedido' ) ).toContainText( 'Tienda Tres E4' );
	await expect( page.locator( '.islabeya-entrega-pedido .islabeya-entrega-bloque--domicilio' ) ).toHaveCount( 0 );
	await page.waitForTimeout( 5000 );
	await cap( page, 'recogida-3-confirmacion' );
	const lineas = JSON.parse( wp( 'eval', `$o = wc_get_order( ${ id } ); $r = array(); foreach ( $o->get_items() as $i ) { $d = islabeya_order_line_delivery( $i ); $r[] = array( $d['forma'], $d['tienda']['nombre'] ); } echo wp_json_encode( array( $r, (int) $o->get_meta( '_islabeya_ack_recogida' ) > 0, count( $o->get_fees() ) ) );` ) );
	expect( lineas[ 0 ] ).toEqual( [ [ 'recogida', 'Tienda Uno E4' ], [ 'recogida', 'Tienda Tres E4' ] ] );
	expect( lineas[ 1 ] ).toBe( true );
	expect( lineas[ 2 ] ).toBe( 0 );
} );

test( 'recogida con domicilio: se elige por producto, costo y plazo en la opción, cargo por tienda', async ( { page } ) => {
	await abrir( page, [ [ S.ids.domA, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	// Sin provincia: es recogida y la provincia es obligatoria (para comprobar dónde se vende).
	await expect( bloque( page, 'recogida', PASO( 2 ) ) ).toBeVisible();
	await expect( page.locator( '#shipping_state' ) ).toHaveAttribute( 'aria-required', 'true' );
	await expect( linea( page, 'E4 Recogida o domicilio Uno' ) ).toContainText( 'Solo se vende para recoger en Villa Clara' );
	await cap( page, 'domicilio-0-sin-provincia' );

	await elegirProvincia( page, 'Villa Clara' );
	const eleccion = linea( page, 'E4 Recogida o domicilio Uno' ).locator( '.islabeya-entrega-eleccion' );
	await expect( eleccion ).toBeVisible();
	await expect( eleccion.locator( 'input[value="recogida"]' ) ).toBeChecked(); // por defecto, recogida
	const opcionDomicilio = eleccion.locator( '.islabeya-entrega-opcion--domicilio' );
	await expect( opcionDomicilio ).toContainText( /3[.,]50/ );
	await expect( opcionDomicilio ).toContainText( '2 a 4 días' );
	await expect( opcionDomicilio ).toContainText( 'Santa Clara (cabecera), Caibarién' );
	await expect( eleccion.locator( '.islabeya-entrega-opcion--recogida' ) ).toContainText( 'Gratis' );
	await cap( page, 'domicilio-1-provincia' );

	// Quiero que me lo lleven: el producto pasa al bloque verde, aparece la dirección y el cargo.
	await elegir( page, 'E4 Recogida o domicilio Uno', 'domicilio' );
	await expect( bloque( page, 'domicilio', PASO( 2 ) ).locator( '.islabeya-entrega__linea', { hasText: 'E4 Recogida o domicilio Uno' } ) ).toBeVisible();
	await expect( bloque( page, 'recogida', PASO( 2 ) ) ).toHaveCount( 0 );
	expect( await colorIcono( bloque( page, 'domicilio', PASO( 2 ) ) ) ).toBe( COLOR.domicilio );
	await expect( linea( page, 'E4 Recogida o domicilio Uno' ).locator( 'input[value="domicilio"]' ) ).toBeFocused(); // el foco no se pierde al recalcular
	await expect( page.locator( '#shipping_address_1' ) ).toBeVisible();
	await expect( page.locator( '#shipping_house_number' ) ).toBeVisible();
	const cargo = page.locator( '.islabeya-review-table__fila.fee' );
	await expect( cargo ).toHaveCount( 1 );
	await expect( cargo ).toContainText( 'Domicilio – Tienda Uno E4' );
	await expect( cargo ).toContainText( /3[.,]50/ );
	await expect( page.locator( '.islabeya-review-table__fila--total' ) ).toContainText( /23[.,]50/ );
	await expect( page.locator( '.islabeya-checkout-products__item .islabeya-forma--domicilio' ) ).toHaveCount( 1 );
	await cap( page, 'domicilio-2-elegido' );

	// Volver a recogida quita el cargo y la dirección.
	await elegir( page, 'E4 Recogida o domicilio Uno', 'recogida' );
	await expect( page.locator( '.islabeya-review-table__fila.fee' ) ).toHaveCount( 0 );
	await expect( page.locator( '#shipping_address_1' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-review-table__fila--total' ) ).toContainText( /20[.,]00/ );
	await elegir( page, 'E4 Recogida o domicilio Uno', 'domicilio' );

	// Municipio fuera de la zona: el servidor lo rechaza con el mensaje en el campo.
	await destinatario( page, { municipio: 'Remedios' } );
	await expect( linea( page, 'E4 Recogida o domicilio Uno' ) ).toContainText( 'Ese municipio no está en la zona de entrega de este producto' );
	await siguiente( page, 2 );
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toBeVisible( { timeout: 150000 } );
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toContainText( 'No llevamos «E4 Recogida o domicilio Uno» a domicilio a ese municipio' );
	await expect( page.locator( '#shipping_city-button, #shipping_city' ).first() ).toBeVisible();
	await cap( page, 'domicilio-3-municipio-fuera' );

	// Con un municipio de la zona avanza; en el pago no hay casilla (nada que recoger).
	await destinatario( page, { municipio: 'Caibarién' } );
	await expect( linea( page, 'E4 Recogida o domicilio Uno' ).locator( '.islabeya-entrega__motivo.is-error' ) ).toHaveCount( 0 );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	await expect( bloque( page, 'domicilio', PASO( 3 ) ) ).toBeVisible();
	await expect( page.locator( '#islabeya_ack_recogida' ) ).toHaveCount( 0 );
	await cap( page, 'domicilio-4-pago' );
	const id = await pagarYConfirmar( page );
	await expect( page.locator( '.islabeya-entrega-pedido .islabeya-entrega-bloque--domicilio' ) ).toContainText( 'Caibarién' );
	await page.waitForTimeout( 5000 );
	await cap( page, 'domicilio-5-confirmacion' );
	const r = JSON.parse( wp( 'eval', `$o = wc_get_order( ${ id } ); $f = array_values( $o->get_fees() ); $i = array_values( $o->get_items() ); $d = islabeya_order_line_delivery( $i[0] ); $m = $f[0]->get_meta( '_islabeya_entrega' ); echo wp_json_encode( array( $o->get_total(), $f[0]->get_name(), (float) $f[0]->get_total(), (float) $f[0]->get_total_tax(), $d['forma'], $d['costo'], $d['destino']['municipio'], $m['tienda'], $m['v'] ) );` ) );
	expect( r ).toEqual( [ '23.50', 'Domicilio – Tienda Uno E4', 3.5, 0, 'domicilio', 3.5, 'Caibarién', 'Tienda Uno E4', 1 ] );
} );

test( 'mixto de 3 formas: aviso, bloques por color e icono, resumen de pago y casilla', async ( { page } ) => {
	await abrir( page, [ [ S.ids.moto, 1 ], [ S.ids.domA, 1 ], [ S.ids.solo, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Villa Clara' );
	await elegir( page, 'E4 Recogida o domicilio Uno', 'domicilio' );

	const paso = PASO( 2 );
	await expect( page.locator( `${ paso } .islabeya-entrega__aviso` ) ).toContainText( 'Tu pedido tiene 3 formas de entrega' );
	for ( const forma of [ 'domicilio', 'cabecera', 'recogida' ] ) {
		await expect( bloque( page, forma, paso ) ).toHaveCount( 1 );
		expect( await colorIcono( bloque( page, forma, paso ) ), forma ).toBe( COLOR[ forma ] );
	}
	await expect( bloque( page, 'domicilio', paso ).locator( 'h4' ) ).toHaveText( 'Te lo llevamos a casa' );
	await expect( bloque( page, 'cabecera', paso ).locator( 'h4' ) ).toHaveText( 'Entrega en la cabecera de Villa Clara' );
	await expect( bloque( page, 'recogida', paso ).locator( 'h4' ) ).toHaveText( 'Lo recoges tú' );
	await expect( bloque( page, 'cabecera', paso ) ).toContainText( 'Hasta las cabeceras de provincia' );
	await expect( bloque( page, 'recogida', paso ) ).toContainText( 'Tienda Uno E4' );
	// Cada bloque tiene su icono propio (no solo color).
	const iconos = await page.locator( `${ paso } .islabeya-entrega-bloque__icono use` ).evaluateAll( ( us ) => us.map( ( u ) => u.getAttribute( 'href' ).split( '#' )[ 1 ] ) );
	expect( iconos ).toEqual( [ 'truck-fast', 'location-dot', 'box' ] );
	// «Tu pedido» de la izquierda repite la forma de cada línea con el mismo color e icono.
	await expect( page.locator( '.islabeya-checkout-products__item .islabeya-forma--domicilio' ) ).toHaveCount( 1 );
	await expect( page.locator( '.islabeya-checkout-products__item .islabeya-forma--cabecera' ) ).toContainText( 'Entrega en la cabecera de Villa Clara' );
	await expect( page.locator( '.islabeya-checkout-products__item .islabeya-forma--recogida' ) ).toContainText( 'Lo recoges tú' );
	await cap( page, 'mixto-1-entrega' );

	// La dirección vale para lo que va a domicilio.
	await destinatario( page, { municipio: 'Santa Clara' } );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	const pago = PASO( 3 );
	await expect( page.locator( `${ pago } .islabeya-entrega-pago` ) ).toBeVisible();
	await expect( page.locator( `${ pago } .islabeya-entrega__aviso` ) ).toContainText( 'Tu pedido tiene 3 formas de entrega' );
	for ( const forma of [ 'domicilio', 'cabecera', 'recogida' ] ) {
		await expect( bloque( page, forma, pago ) ).toHaveCount( 1 );
	}
	await expect( page.locator( '#islabeya_ack_recogida' ) ).toBeVisible();
	await expect( page.locator( '.islabeya-entrega-ack' ) ).toContainText( 'Entiendo que debo recoger estos productos en la tienda' );
	await cap( page, 'mixto-2-pago' );
	await sinX( page );
	await page.locator( '#islabeya_ack_recogida' ).check();
	const id = await pagarYConfirmar( page );
	const conf = page.locator( '.islabeya-entrega-pedido' );
	await expect( conf.locator( '.islabeya-entrega__aviso' ) ).toContainText( '3 formas de entrega' );
	for ( const forma of [ 'domicilio', 'cabecera', 'recogida' ] ) {
		await expect( bloque( page, forma, '.islabeya-entrega-pedido' ) ).toHaveCount( 1 );
	}
	await page.waitForTimeout( 5000 );
	await cap( page, 'mixto-3-confirmacion' );
	const r = JSON.parse( wp( 'eval', `$o = wc_get_order( ${ id } ); $r = array(); foreach ( $o->get_items() as $i ) { $d = islabeya_order_line_delivery( $i ); $r[] = array( $d['forma'], $d['regla'], $d['costo'] ); } echo wp_json_encode( array( $r, $o->get_shipping_city(), $o->get_shipping_state() ) );` ) );
	expect( r[ 0 ].map( ( x ) => x[ 0 ] ).sort() ).toEqual( [ 'cabecera', 'domicilio', 'recogida' ] );
	expect( r[ 0 ].find( ( x ) => x[ 0 ] === 'domicilio' ) ).toEqual( [ 'domicilio', 'R1D', 3.5 ] );
	expect( r[ 2 ] ).toBe( 'Villa Clara' );
} );

test( 'moto sola: solo la provincia, entrega en la cabecera, sin casilla', async ( { page } ) => {
	await abrir( page, [ [ S.ids.moto, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await expect( page.locator( '#shipping_city' ) ).toHaveCount( 0 ); // la moto solo llega a la cabecera: nunca se pide municipio
	await elegirProvincia( page, 'Villa Clara' );
	await expect( page.locator( '#shipping_city' ) ).toHaveCount( 0 );
	await expect( page.locator( '#shipping_address_1' ) ).toHaveCount( 0 );
	await expect( page.locator( '#shipping_house_number' ) ).toHaveCount( 0 );
	await expect( page.locator( '#shipping_state' ) ).toHaveCount( 1 );
	await expect( bloque( page, 'cabecera', PASO( 2 ) ).locator( 'h4' ) ).toHaveText( 'Entrega en la cabecera de Villa Clara' );
	await expect( bloque( page, 'cabecera', PASO( 2 ) ) ).toContainText( 'Se entrega en Santa Clara' );
	await expect( page.locator( `${ PASO( 2 ) } .islabeya-entrega__aviso` ) ).toHaveCount( 0 );
	await cap( page, 'moto-1-entrega' );
	await destinatario( page, { direccion: false } );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	await expect( bloque( page, 'cabecera', PASO( 3 ) ) ).toBeVisible();
	await expect( page.locator( '#islabeya_ack_recogida' ) ).toHaveCount( 0 );
	await cap( page, 'moto-2-pago' );
	const id = await pagarYConfirmar( page );
	await expect( bloque( page, 'cabecera', '.islabeya-entrega-pedido' ) ).toContainText( 'Entrega en la cabecera de Villa Clara' );
	await page.waitForTimeout( 5000 );
	await cap( page, 'moto-3-confirmacion' );
	const r = JSON.parse( wp( 'eval', `$o = wc_get_order( ${ id } ); $i = array_values( $o->get_items() ); $d = islabeya_order_line_delivery( $i[0] ); echo wp_json_encode( array( $d['forma'], $o->get_shipping_city(), $o->get_shipping_address_1(), $o->get_shipping_state() ) );` ) );
	expect( r ).toEqual( [ 'cabecera', 'Santa Clara', 'Cabecera de Villa Clara', 'Villa Clara' ] );
} );

test( 'dos tiendas con costos distintos: un cargo por tienda', async ( { page } ) => {
	await abrir( page, [ [ S.ids.domA, 1 ], [ S.ids.domB, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Villa Clara' );
	await elegir( page, 'E4 Recogida o domicilio Uno', 'domicilio' );
	await elegir( page, 'E4 Recogida o domicilio Dos', 'domicilio' );
	const cargos = page.locator( '.islabeya-review-table__fila.fee' );
	await expect( cargos ).toHaveCount( 2 );
	await expect( cargos.nth( 0 ) ).toContainText( 'Domicilio – Tienda Uno E4' );
	await expect( cargos.nth( 0 ) ).toContainText( /3[.,]50/ );
	await expect( cargos.nth( 1 ) ).toContainText( 'Domicilio – Tienda Dos E4' );
	await expect( cargos.nth( 1 ) ).toContainText( /2[.,]00/ );
	await expect( page.locator( '.islabeya-review-table__fila--total' ) ).toContainText( /40[.,]50/ ); // 20 + 15 + 3,50 + 2
	await expect( bloque( page, 'domicilio', PASO( 2 ) ).locator( '.islabeya-entrega__linea' ) ).toHaveCount( 2 );
	await expect( bloque( page, 'recogida', PASO( 2 ) ) ).toHaveCount( 0 );
	await cap( page, 'tiendas-1-entrega' );
	await destinatario( page, { municipio: 'Santa Clara' } );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	await cap( page, 'tiendas-2-pago' );
	const id = await pagarYConfirmar( page );
	await page.waitForTimeout( 5000 );
	await cap( page, 'tiendas-3-confirmacion' );
	const r = JSON.parse( wp( 'eval', `$o = wc_get_order( ${ id } ); $r = array(); foreach ( $o->get_fees() as $f ) { $m = $f->get_meta( '_islabeya_entrega' ); $r[ $f->get_name() ] = array( (float) $f->get_total(), $m['vendor_id'] === (int) get_post_field( 'post_author', $m['lineas'][0] ) ); } echo wp_json_encode( array( $r, $o->get_total() ) );` ) );
	expect( r[ 0 ] ).toEqual( { 'Domicilio – Tienda Uno E4': [ 3.5, true ], 'Domicilio – Tienda Dos E4': [ 2, true ] } );
	expect( r[ 1 ] ).toBe( '40.50' );
} );

test( 'el servidor rechaza lo manipulado y avisa con mensajes claros', async ( { page } ) => {
	await abrir( page, [ [ S.ids.domC, 1 ], [ S.ids.solo, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Villa Clara' );
	// En la provincia de la tienda sin domicilio (la zona es Holguín), todo pasa a recogida obligatoria y se marca.
	await expect( linea( page, 'E4 Domicilio a Holguín' ) ).toContainText( 'No lo llevamos a domicilio a Villa Clara: solo se recoge en la tienda.' );
	await expect( page.locator( '.islabeya-entrega-eleccion' ) ).toHaveCount( 0 );
	await cap( page, 'errores-1-recogida-obligatoria' );
	// Se manipula el formulario: «domicilio» para un producto que ahí no se lleva y un costo inventado.
	await page.evaluate( () => {
		const clave = document.querySelector( '.islabeya-checkout-products__item' ).dataset.key;
		const f = document.querySelector( 'form.checkout' );
		for ( const [ n, v ] of [ [ `islabeya_entrega[${ clave }]`, 'domicilio' ], [ 'islabeya_costo', '0' ] ] ) {
			const i = document.createElement( 'input' );
			i.type = 'hidden';
			i.name = n;
			i.value = v;
			f.append( i );
		}
	} );
	const respuesta = await page.evaluate( async () => {
		const datos = new FormData( document.querySelector( 'form.checkout' ) );
		datos.set( 'action', 'islabeya_checkout_validate_step' );
		datos.set( 'nonce', window.islabeyaCheckoutPasos.stepNonce );
		datos.set( 'step', '2' );
		return ( await fetch( window.islabeyaCheckoutPasos.ajaxUrl, { method: 'POST', body: datos } ) ).json();
	} );
	expect( respuesta.errors.map( ( e ) => e.code ) ).toContain( 'islabeya_entrega_zona' );
	expect( respuesta.ok ).toBe( false );
	// El envío final también lo rechaza (y la casilla falta).
	await page.evaluate( () => {
		document.querySelectorAll( '.islabeya-checkout-step' ).forEach( ( p ) => p.classList.remove( 'is-pending' ) );
	} );
	const final = await page.evaluate( async () => {
		const datos = new FormData( document.querySelector( 'form.checkout' ) );
		const r = await fetch( window.wc_checkout_params.checkout_url, { method: 'POST', body: datos } );
		return r.json();
	} );
	expect( final.result ).toBe( 'failure' );
	expect( final.messages ).toContain( 'no se puede llevar a domicilio a la provincia elegida' );
	expect( final.messages ).toContain( 'Marca la casilla para confirmar que recogerás estos productos en la tienda' );
} );

test( 'con sesión: pedido mixto completo hasta la confirmación', async ( { page, context } ) => {
	await context.addCookies( S.cookies.map( ( c ) => ( { ...c, domain: 'islabeya-ref.test', path: '/' } ) ) );
	await abrir( page, [ [ S.ids.domA, 1 ], [ S.ids.solo, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Villa Clara' );
	await elegir( page, 'E4 Recogida o domicilio Uno', 'domicilio' );
	await destinatario( page, { municipio: 'Caibarién' } );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	await page.locator( '#islabeya_ack_recogida' ).check();
	await pagarYConfirmar( page );
	await expect( bloque( page, 'domicilio', '.islabeya-entrega-pedido' ) ).toHaveCount( 1 );
	await expect( bloque( page, 'recogida', '.islabeya-entrega-pedido' ) ).toHaveCount( 1 );
	await expect( page.locator( '.islabeya-entrega-pedido .islabeya-entrega__aviso' ) ).toContainText( '2 formas de entrega' );
} );

test( 'axe: paso de entrega mixto, pago y confirmación', async ( { page } ) => {
	await abrir( page, [ [ S.ids.moto, 1 ], [ S.ids.domA, 1 ], [ S.ids.solo, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Villa Clara' );
	await elegir( page, 'E4 Recogida o domicilio Uno', 'domicilio' );
	const axe = async ( etapa ) => {
		const r = await new AxeBuilder( { page } ).withTags( WCAG ).exclude( '.islabeya-tip' ).analyze();
		expect( r.violations.map( ( v ) => `${ etapa } ${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ' | ' ) }` ), etapa ).toEqual( [] );
	};
	await axe( 'entrega' );
	await destinatario( page, { municipio: 'Santa Clara' } );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await sinCarga( page );
	await axe( 'pago' );
	await page.locator( '#islabeya_ack_recogida' ).check();
	await pagarYConfirmar( page );
	await page.waitForTimeout( 5000 );
	await axe( 'confirmación' );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'los bloques, la casilla y el aviso salen del servidor y el pedido sin casilla se rechaza', async ( { page } ) => {
		for ( const id of [ S.ids.moto, S.ids.domA, S.ids.solo ] ) {
			await page.request.post( '/?wc-ajax=add_to_cart', { form: { product_id: String( id ), quantity: '1' } } );
		}
		await page.goto( '/checkout/' );
		await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-js/ );
		await expect( page.locator( '.islabeya-entrega-paso .islabeya-entrega__aviso' ) ).toContainText( 'Tu pedido tiene 2 formas de entrega' );
		await expect( bloque( page, 'cabecera', PASO( 2 ) ) ).toBeVisible();
		await expect( bloque( page, 'recogida', PASO( 2 ) ) ).toBeVisible();
		await expect( page.locator( '#islabeya_ack_recogida' ) ).toBeVisible();
		await expect( page.locator( '.islabeya-checkout-products__item .islabeya-forma' ) ).toHaveCount( 3 );
		await page.locator( '#place_order' ).click();
		await expect( page.locator( '.woocommerce-error li' ).first() ).toBeVisible( { timeout: 150000 } );
		await expect( page.locator( '.woocommerce-error' ) ).toContainText( 'Marca la casilla para confirmar que recogerás estos productos en la tienda' );
	} );
} );
