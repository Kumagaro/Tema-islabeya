/**
 * F1: productos de recogida solo para la provincia de la tienda, avisos tempranos y datos de quien recoge
 * (docs/pasos-entrega-v2-f1.md, spec-entrega-v2 §4). Usa los datos de tests/tmp-f1/crear.php (JSON en
 * tests/tmp-f1/sesion.json; se borran con borrar.php). Los pedidos se hacen con f1@example.test para poder borrarlos.
 * Con ISLABEYA_CAPTURAS=<carpeta> guarda capturas. Se ejecuta con --workers=1, un test por comando (-g), con
 * --project=escritorio o movil.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import { execFileSync } from 'node:child_process';

const S = JSON.parse( fs.readFileSync( 'tests/tmp-f1/sesion.json', 'utf8' ) );
const CAP = process.env.ISLABEYA_CAPTURAS;
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) => execFileSync( PHP, [ 'C:/laragon2/bin/wp-cli/wp-cli.phar', '--path=C:/laragon2/www/islabeya-ref', ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();
const PASO = ( n ) => `.islabeya-checkout-step[data-step="${ n }"]`;
const sinCarga = ( page ) => page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 150000 } );
const TEXTO_FICHA = 'Solo se vende para recoger en Villa Clara: no disponible para otras provincias';

test.describe.configure( { timeout: 290000 } );
test.use( { actionTimeout: 90000 } );

const cap = async ( page, nombre ) => {
	if ( CAP ) {
		await page.screenshot( { path: `${ CAP }/${ nombre }-${ page.viewportSize().width }.png`, fullPage: true } );
	}
};

const sinX = async ( page ) => {
	const w = await page.evaluate( () => [ document.documentElement.scrollWidth, document.documentElement.clientWidth ] );
	expect( w[ 0 ], 'desborde horizontal' ).toBeLessThanOrEqual( w[ 1 ] );
};

async function entrar( page ) {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', S.user );
	await page.fill( '#user_pass', S.pass );
	await Promise.all( [ page.waitForURL( ( u ) => ! u.pathname.includes( 'wp-login' ), { timeout: 150000 } ), page.click( '#wp-submit' ) ] );
}

async function agregar( page, items ) {
	for ( const [ id, cantidad ] of items ) {
		const r = await page.request.post( '/?wc-ajax=add_to_cart', { form: { product_id: String( id ), quantity: String( cantidad ) } } );
		expect( r.ok() ).toBeTruthy();
	}
}

async function abrirCheckout( page, items ) {
	await agregar( page, items );
	await page.goto( '/checkout/' );
	await sinCarga( page );
}

async function contacto( page ) {
	await page.fill( '#billing_first_name', 'María' );
	await page.fill( '#billing_last_name', 'González' );
	await page.fill( '#billing_email', 'f1@example.test' );
	await page.fill( '#billing_phone', '55512345' );
	if ( ! ( await page.locator( '#billing_country' ).inputValue() ) ) {
		await page.selectOption( '#billing_country', 'CU' );
	}
	await page.selectOption( '#billing_state', 'La Habana' );
	await sinCarga( page );
	const municipio = await page.locator( '#billing_city option' ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean )[ 0 ] );
	await page.selectOption( '#billing_city', municipio );
	await page.fill( '#billing_address_1', 'Calle 1 #2 entre 3 y 4' );
}

const siguiente = ( page, paso ) => page.locator( `${ PASO( paso ) } .islabeya-checkout-btn--next` ).click();
const activo = ( page, paso ) => expect( page.locator( PASO( paso ) ) ).toHaveClass( /is-active/, { timeout: 150000 } );

async function recalcular( page, accion ) {
	const respuesta = page.waitForResponse( ( r ) => r.url().includes( 'update_order_review' ), { timeout: 150000 } );
	await accion();
	await respuesta;
	await sinCarga( page );
}
const elegirProvincia = ( page, provincia ) => recalcular( page, () => page.selectOption( '#shipping_state', provincia, { force: true } ) );

async function personaQueRecoge( page ) {
	await page.fill( '#shipping_first_name', 'Luis' );
	await page.fill( '#shipping_last_name', 'Gómez' );
	await page.fill( '#shipping_phone', '51234567' );
	await page.fill( '#shipping_identity_card', '85010112345' );
}

test( 'ficha: «Solo se vende para recoger» y, con provincia guardada fuera, «No disponible en tu provincia»', async ( { page } ) => {
	await page.goto( S.urls.solo );
	const caja = page.locator( '.islabeya-pickup' );
	await expect( caja.locator( '.islabeya-pickup__only' ).first() ).toHaveText( TEXTO_FICHA + '.' );
	await expect( caja.getByText( 'No disponible en tu provincia' ) ).toHaveCount( 0 );
	await cap( page, 'ficha-invitado' );
	await sinX( page );

	await entrar( page ); // La clienta de prueba tiene Camagüey guardada.
	await page.goto( S.urls.solo );
	await expect( caja.locator( '.islabeya-pickup__only--no' ) ).toHaveText( 'No disponible en tu provincia' );
	await expect( caja.locator( '.islabeya-pickup__only--no' ) ).toHaveAttribute( 'role', 'status' );
	await cap( page, 'ficha-fuera' );
	await sinX( page );

	// Recogida y domicilio: la tienda y la zona.
	await page.goto( S.urls.dom );
	await expect( caja.locator( '.islabeya-pickup__only' ).first() ).toHaveText( 'Solo se vende para recoger en Villa Clara y con domicilio en Holguín: no disponible para otras provincias.' );
	const axe = await new AxeBuilder( { page } ).include( '.islabeya-pickup' ).withTags( WCAG ).analyze();
	expect( axe.violations.map( ( v ) => v.id + ': ' + v.nodes.map( ( n ) => n.target ).join( ' ' ) ) ).toEqual( [] );
} );

test( 'tarjeta: el badge de recogida lleva title y texto accesible con dónde se vende', async ( { page } ) => {
	await page.goto( '/?s=F1&post_type=product' );
	const badge = page.locator( '.islabeya-pcard', { hasText: 'F1 Solo recogida' } ).locator( '.islabeya-pcard__free--pickup' ).first();
	await expect( badge ).toBeVisible();
	await expect( badge ).toContainText( 'Recogida en Villa Clara' );
	await expect( badge ).toHaveAttribute( 'title', TEXTO_FICHA );
	await expect( badge.locator( '.islabeya-sr-only' ) ).toHaveText( '. ' + TEXTO_FICHA );
	await cap( page, 'tarjeta' );
	await sinX( page );
} );

test( 'carrito y carrito lateral: nota sin provincia conocida y «No disponible» con provincia fuera', async ( { page, isMobile } ) => {
	await agregar( page, [ [ S.ids.solo, 1 ], [ S.ids.libre, 1 ] ] );
	await page.goto( '/carrito/' );
	const solo = page.locator( '.islabeya-cart__item', { hasText: 'F1 Solo recogida' } );
	await expect( solo.locator( '.islabeya-cart__aviso' ) ).toHaveText( 'Solo para recoger en Villa Clara' );
	await expect( page.locator( '.islabeya-cart__item', { hasText: 'F1 Envio gratis' } ).locator( '.islabeya-cart__aviso' ) ).toHaveCount( 0 );
	await cap( page, 'carrito-sin-provincia' );
	await sinX( page );
	// Carrito lateral.
	await page.goto( '/' );
	if ( isMobile ) {
		await page.getByRole( 'button', { name: 'Abrir menú' } ).click();
		await page.locator( '.islabeya-drawer__row[data-islabeya-cart-open]' ).click();
	} else {
		await page.locator( 'a.islabeya-hcart' ).click();
	}
	await expect( page.locator( '.islabeya-cart__panel .islabeya-cart__aviso' ) ).toHaveText( 'Solo para recoger en Villa Clara' );
	await cap( page, 'carrito-lateral-sin-provincia' );

	await entrar( page );
	await page.goto( '/carrito/' );
	await expect( page.locator( '.islabeya-cart__item', { hasText: 'F1 Solo recogida' } ).locator( '.islabeya-cart__aviso.is-error' ) ).toHaveText( 'No disponible en tu provincia' );
	await cap( page, 'carrito-fuera' );
	await sinX( page );
	const axe = await new AxeBuilder( { page } ).withTags( WCAG ).analyze();
	expect( axe.violations.map( ( v ) => v.id + ': ' + v.nodes.map( ( n ) => n.target ).join( ' ' ) ) ).toEqual( [] );
} );

test( 'checkout bloqueado: aviso, error asociado con foco, quitar del carrito y continuar', async ( { page } ) => {
	await abrirCheckout( page, [ [ S.ids.solo, 1 ], [ S.ids.libre, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await expect( page.locator( PASO( 2 ) ) ).toBeVisible();
	await expect( page.locator( '#shipping_state' ) ).toHaveCount( 1 );
	// El paso 2 siempre existe y pide la provincia (obligatoria).
	await elegirProvincia( page, 'Camagüey' );
	const aviso = page.locator( '.islabeya-entrega-bloqueo' );
	await expect( aviso ).toBeVisible();
	await expect( aviso ).toHaveAttribute( 'role', 'alert' );
	await expect( aviso ).toContainText( 'Hay productos que no podemos entregar a Camagüey' );
	await expect( aviso ).toContainText( 'F1 Solo recogida' );
	await expect( aviso ).toContainText( 'Este producto solo se puede comprar para recogerlo en Villa Clara' );
	await expect( aviso.getByRole( 'link', { name: /Quitar del carrito: F1 Solo recogida/ } ) ).toBeVisible();
	await expect( aviso.getByRole( 'link', { name: 'Cambiar provincia' } ) ).toBeVisible();
	await expect( aviso ).not.toContainText( 'F1 Envio gratis' );
	await personaQueRecoge( page );
	await page.fill( '#shipping_address_1', 'Calle 5' ).catch( () => {} );
	await cap( page, 'checkout-bloqueado' );
	await sinX( page );
	const axe = await new AxeBuilder( { page } ).include( PASO( 2 ) ).withTags( WCAG ).analyze();
	expect( axe.violations.map( ( v ) => v.id + ': ' + v.nodes.map( ( n ) => n.target ).join( ' ' ) ) ).toEqual( [] );

	// Continuar: el servidor lo rechaza con el mismo texto, asociado a la provincia y con el foco allí.
	await siguiente( page, 2 );
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toBeVisible( { timeout: 150000 } );
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toContainText( 'No podemos entregar «F1 Solo recogida» a Camagüey' );
	await expect( page.locator( '#shipping_state' ) ).toHaveAttribute( 'aria-invalid', 'true' );
	await expect( page.locator( '#shipping_state-button' ) ).toBeFocused(); // el select nativo reenvía el foco a su botón (isla-select)
	await expect( page.locator( PASO( 2 ) ) ).toHaveClass( /is-active/ );
	await cap( page, 'checkout-bloqueado-error' );

	// «Cambiar provincia» lleva el foco a la provincia.
	await page.locator( '.islabeya-checkout-products__summary' ).click().catch( () => {} );
	await aviso.getByRole( 'link', { name: 'Cambiar provincia' } ).click();
	await expect( page.locator( '#shipping_state-button' ) ).toBeFocused(); // el select nativo reenvía el foco a su botón (isla-select)

	// «Quitar del carrito»: confirma como «Eliminar» de «Tu pedido»; el aviso desaparece y se puede continuar.
	await recalcular( page, async () => {
		await aviso.getByRole( 'link', { name: /Quitar del carrito: F1 Solo recogida/ } ).click();
		await page.locator( '#islabeya-cart-remove-dialog' ).getByRole( 'button', { name: 'Eliminar' } ).click();
	} );
	await expect( page.locator( '.islabeya-entrega-bloqueo' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 1 );
	await expect( page.locator( '#shipping_state' ) ).toBeVisible();
} );

test( 'checkout permitido: persona que recogerá obligatoria, sin dirección, y pedido con carnet', async ( { page } ) => {
	test.setTimeout( 480000 ); // el sitio local tarda minutos en crear el pedido (como f3-pagos)
	await abrirCheckout( page, [ [ S.ids.solo, 1 ] ] );
	await expect( page.locator( '.islabeya-checkout-step__header' ) ).toHaveText( [ /^\s*1\s+Datos de contacto\s*$/, /^\s*2\s+Entrega\s*$/, /^\s*3\s+Método de pago\s*$/ ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await expect( page.locator( `${ PASO( 2 ) } .islabeya-checkout-subtitle` ) ).toHaveText( 'Persona que recogerá' );
	for ( const id of [ '#shipping_state', '#shipping_first_name', '#shipping_last_name', '#shipping_phone', '#shipping_identity_card' ] ) {
		await expect( page.locator( id ) ).toHaveCount( 1 );
	}
	for ( const id of [ '#shipping_city', '#shipping_address_1', '#shipping_house_number', '#billing_identity_card' ] ) {
		await expect( page.locator( id ) ).toHaveCount( 0 );
	}
	await cap( page, 'persona-recoge-vacio' );

	// Todo obligatorio: sin provincia ni datos no se avanza.
	await siguiente( page, 2 );
	await expect( page.locator( '#islabeya-checkout-alert' ) ).toBeVisible( { timeout: 150000 } );
	for ( const t of [ 'Selecciona la provincia', 'Completa el campo', 'El carnet de identidad debe tener 11 dígitos' ] ) {
		await expect( page.locator( '#islabeya-checkout-alert' ) ).toContainText( t );
	}
	await expect( page.locator( '#shipping_state-button' ) ).toBeFocused(); // el select nativo reenvía el foco a su botón (isla-select)

	await elegirProvincia( page, 'Villa Clara' );
	await expect( page.locator( '.islabeya-entrega-bloqueo' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-entrega-bloqueo' ) ).toHaveCount( 0 );
	await personaQueRecoge( page );
	await cap( page, 'persona-recoge-lleno' );
	await sinX( page );
	await siguiente( page, 2 );
	await activo( page, 3 );
	await expect( page.locator( '#islabeya_ack_recogida' ) ).not.toBeChecked();
	await page.locator( '#islabeya_ack_recogida' ).check();
	await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received\/\d+/, { timeout: 240000, waitUntil: 'commit' } );
	const id = page.url().match( /order-received\/(\d+)/ )[ 1 ];
	// El carnet de quien recoge se guarda cifrado y se lee con la función del tema.
	expect( wp( 'eval', `echo islabeya_order_carnet( wc_get_order( ${ id } ) );` ).split( '\n' ).pop().trim() ).toBe( '85010112345' );
	expect( wp( 'eval', `echo wc_get_order( ${ id } )->get_shipping_first_name();` ).split( '\n' ).pop().trim() ).toBe( 'Luis' );
	expect( wp( 'eval', `echo wc_get_order( ${ id } )->get_meta( '_shipping_identity_card' ) === '85010112345' ? 'EN CLARO' : 'cifrado';` ).split( '\n' ).pop().trim() ).toBe( 'cifrado' );
} );

test( 'carrito mixto: solo se bloquea el producto no disponible y el selector sigue pudiendo elegir cualquier provincia', async ( { page } ) => {
	await abrirCheckout( page, [ [ S.ids.solo, 1 ], [ S.ids.libre, 1 ], [ S.ids.provp, 1 ] ] );
	await contacto( page );
	await siguiente( page, 1 );
	await activo( page, 2 );
	await sinCarga( page );
	await elegirProvincia( page, 'Holguín' );
	const aviso = page.locator( '.islabeya-entrega-bloqueo' );
	await expect( aviso.locator( 'li' ) ).toHaveCount( 2 ); // solo recogida y R4 asignado a Villa Clara
	await expect( aviso ).not.toContainText( 'F1 Envio gratis' );
	await elegirProvincia( page, 'Villa Clara' );
	await expect( aviso ).toHaveCount( 0 );
	await cap( page, 'mixto-villa-clara' );
} );
