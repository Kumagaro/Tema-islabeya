/**
 * F3: pedido confirmado, pago pendiente y recibo (T047, RF-216, DV-02, DV-19, RF-046, Art. VIII.10).
 * Los pedidos se crean por WP-CLI con datos personales conocidos (se borran al acabar); un solo pedido se hace de
 * extremo a extremo por el checkout con «Pago de prueba» (mu-plugin islabeya-test-gateway.php, fuera del tema).
 *
 * @see P-083, P-084
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) => execFileSync( PHP, [ 'C:/laragon2/bin/wp-cli/wp-cli.phar', '--path=C:/laragon2/www/islabeya-ref', ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();
const FOTOS = process.env.CO6_DIR; // solo para revisar a ojo: carpeta de capturas
const foto = async ( page, nombre ) => FOTOS && ( await page.waitForTimeout( 5000 ), page.screenshot( { path: `${ FOTOS }/co6-${ nombre }-${ page.viewportSize().width }.png`, fullPage: true } ) );

const PERSONAL = [ 'Quintanar', 'zulema.quintanar@example.com', '5551234', 'Calle Secreta 123' ];
const creados = [];

/** Crea un pedido con datos personales conocidos y devuelve id, clave y las dos URLs. */
function crearPedido( estado, metodo = 'islabeya_test', titulo = 'Pago de prueba (solo local)' ) {
	const salida = wp( 'eval', `
		$o = wc_create_order();
		foreach ( array( array( 151, 2 ), array( 49, 1 ) ) as $l ) { $o->add_product( wc_get_product( $l[0] ), $l[1] ); }
		foreach ( array( 'billing', 'shipping' ) as $t ) {
			$o->{"set_{$t}_first_name"}( 'Zulema' ); $o->{"set_{$t}_last_name"}( 'Quintanar' );
			$o->{"set_{$t}_address_1"}( 'Calle Secreta 123 entre A y B' ); $o->{"set_{$t}_country"}( 'CU' );
			$o->{"set_{$t}_state"}( 'La Habana' ); $o->{"set_{$t}_city"}( 'Plaza de la Revolución' );
		}
		$o->set_billing_email( 'zulema.quintanar@example.com' ); $o->set_billing_phone( '+53 5551234' );
		$o->set_payment_method( '${ metodo }' ); $o->set_payment_method_title( '${ titulo }' );
		$o->calculate_totals(); $o->set_status( '${ estado }' ); $o->save();
		echo $o->get_id() . '|' . $o->get_order_key() . '|' . $o->get_checkout_payment_url() . '|' . $o->get_checkout_order_received_url();
	` );
	const [ id, clave, pago, recibido ] = salida.split( '\n' ).pop().split( '|' ); // sin buzón local, el aviso de correo sale antes
	creados.push( id );
	return { id, clave, pago, recibido };
}

test.afterAll( () => {
	for ( const id of creados ) {
		try {
			wp( 'eval', `$o = wc_get_order( ${ id } ); if ( $o ) { $o->delete( true ); }` );
		} catch ( e ) { /* ya borrado */ }
	}
} );

async function sinDatosPersonales( page ) {
	const html = ( await page.content() ).toLowerCase();
	for ( const dato of PERSONAL ) {
		const i = html.indexOf( dato.toLowerCase() );
		expect( i < 0 ? "" : `«${ dato }»: ${ html.slice( Math.max( 0, i - 80 ), i + 80 ) }`, `no debe aparecer «${ dato }»` ).toBe( "" );
	}
}

test.describe( 'pedido confirmado', () => {
	test( 'tarjeta de coDone con sus textos, filas y botones (P-083)', async ( { page } ) => {
		const p = crearPedido( 'processing' );
		const respuesta = await page.goto( p.recibido );
		expect( respuesta.status() ).toBe( 200 );
		const tarjeta = page.locator( 'section.islabeya-done__card[role="status"]' );
		await expect( tarjeta ).toHaveCount( 1 );
		await expect( tarjeta.locator( 'h1' ) ).toHaveText( '¡Gracias por tu compra, Zulema!' );
		await expect( tarjeta.locator( '.islabeya-done__text' ) ).toHaveText( `Registramos tu pedido ${ p.id }. Te enviaremos la confirmación y el seguimiento a tu correo.` );
		// Un solo mensaje de gracias (RF-046.CA3) y un solo role=status.
		await expect( page.getByText( /Gracias por tu compra/ ) ).toHaveCount( 1 );
		await expect( page.locator( 'main [role="status"]' ) ).toHaveCount( 1 );
		const filas = tarjeta.locator( 'dl.islabeya-done__summary dt' );
		await expect( filas ).toHaveText( [ 'Productos', 'Entrega', 'Pago', 'Total' ] );
		const valores = tarjeta.locator( 'dl.islabeya-done__summary dd' );
		await expect( valores.nth( 0 ) ).toHaveText( '3 productos' );
		await expect( valores.nth( 1 ) ).toContainText( 'La Habana' );
		await expect( valores.nth( 1 ) ).toContainText( /Entrega estimada: del \d+ \w+\.? al \d+ \w+\.?/ );
		await expect( valores.nth( 2 ) ).toHaveText( 'Pago de prueba (solo local)' );
		await expect( valores.nth( 3 ) ).toContainText( '€' );
		await expect( tarjeta.getByRole( 'link', { name: 'Seguir comprando' } ) ).toBeVisible();
		await expect( tarjeta.getByRole( 'link', { name: 'Rastrear mi pedido' } ) ).toHaveAttribute( 'href', /order-tracking/ );
		await expect( page.getByText( 'Ver mi pedido' ) ).toHaveCount( 0 );
		await expect( page.locator( 'header' ).first() ).toBeVisible(); // cabecera normal del sitio
		await foto( page, 'confirmado' );
		await sinDatosPersonales( page );
	} );

	test( 'medidas de la REF', async ( { page, viewport } ) => {
		await page.goto( crearPedido( 'processing' ).recibido );
		const tarjeta = page.locator( '.islabeya-done__card' );
		await expect( tarjeta ).toHaveCSS( 'border-top-left-radius', '20px' );
		await expect( tarjeta ).toHaveCSS( 'row-gap', '14px' );
		await expect( tarjeta ).toHaveCSS( 'text-align', 'center' );
		const caja = await tarjeta.boundingBox();
		expect( caja.width ).toBeLessThanOrEqual( 640 );
		if ( viewport.width >= 700 ) {
			expect( caja.width ).toBe( 640 );
			await expect( tarjeta ).toHaveCSS( 'padding', '40px 32px' );
		}
		await expect( page.locator( '.islabeya-done__summary' ) ).toHaveCSS( 'border-top-left-radius', '12px' );
		await expect( page.locator( '.islabeya-done__actions .islabeya-btn' ).first() ).toHaveCSS( 'min-height', '48px' );
	} );

	test( 'cabeceras: noindex, sin caché y sin pantalla completa (P-083)', async ( { page } ) => {
		const p = crearPedido( 'processing' );
		const r = await page.goto( p.recibido );
		expect( r.headers()[ 'cache-control' ] ).toContain( 'no-store' );
		expect( r.headers()[ 'cache-control' ] ).toContain( 'private' );
		await expect( page.locator( 'meta[name="robots"]' ) ).toHaveAttribute( 'content', /noindex/ );
		await expect( page.locator( 'body' ) ).not.toHaveClass( /fullheight/ );
	} );

	test( 'axe y sin desbordamiento', async ( { page, viewport } ) => {
		await page.goto( crearPedido( 'processing' ).recibido );
		const r = await new AxeBuilder( { page } ).exclude( '#islabeya-tip' ).withTags( WCAG ).analyze();
		expect( r.violations.map( ( v ) => `${ v.id }: ${ v.nodes[ 0 ].target }` ) ).toEqual( [] );
		for ( const ancho of [ viewport.width, 360, 320 ] ) {
			await page.setViewportSize( { width: ancho, height: 800 } );
			expect( await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth ), `ancho ${ ancho }` ).toBeLessThanOrEqual( 0 );
		}
	} );

	test( 'los enlaces tienen foco visible', async ( { page } ) => {
		await page.goto( crearPedido( 'processing' ).recibido );
		await page.locator( '.islabeya-done__actions a' ).first().focus();
		const contorno = await page.locator( '.islabeya-done__actions a' ).first().evaluate( ( e ) => getComputedStyle( e ).outlineStyle );
		expect( contorno ).not.toBe( 'none' );
	} );
} );

test.describe( 'datos solo con la clave del pedido (P-084)', () => {
	test( 'clave errónea, sin clave o pedido inexistente: mensaje neutro, 404 y ningún dato', async ( { page } ) => {
		const p = crearPedido( 'processing' );
		const base = p.recibido.split( '?' )[ 0 ];
		const inexistente = base.replace( /order-received\/\d+/, 'order-received/99999999' );
		const urls = [ `${ base }?key=wc_order_incorrecta`, base, `${ base }?key[]=x`, `${ inexistente }?key=${ p.clave }` ];
		for ( const url of urls ) {
			const r = await page.goto( url );
			expect( r.status(), url ).toBe( 404 );
			await expect( page.locator( 'h1.islabeya-done__title' ) ).toHaveText( 'No podemos mostrar este pedido.' );
			await expect( page.getByRole( 'link', { name: 'Seguir comprando' } ) ).toBeVisible();
			await expect( page.locator( 'main [role="status"], dl.islabeya-done__summary' ) ).toHaveCount( 0 );
			await expect( page.getByText( /Gracias por tu compra|Zulema|Registramos/ ) ).toHaveCount( 0 );
			expect( r.headers()[ 'cache-control' ] ).toContain( 'no-store' );
			await sinDatosPersonales( page );
			await foto( page, 'clave' );
		}
	} );
} );

test.describe( 'pago pendiente', () => {
	// Los pedidos de invitado piden verificar el correo si no vienen de la sesión (WooCommerce).
	async function abrirPago( page, p ) {
		await page.goto( p.pago );
		const verificar = page.locator( 'form.woocommerce-verify-email' );
		if ( await verificar.count() ) {
			await page.fill( '#email', 'zulema.quintanar@example.com' );
			await page.locator( 'button[name="verify"]' ).click();
		}
		await expect( page.locator( '#order_review' ) ).toBeVisible();
	}

	test( 'tarjeta con título, número, total, selector de método y botón «Pagar» (sin direcciones)', async ( { page } ) => {
		const p = crearPedido( 'pending' );
		await abrirPago( page, p );
		const tarjeta = page.locator( '.islabeya-done__card--pay' );
		await expect( tarjeta.locator( 'h1' ) ).toHaveText( 'Finaliza el pago de tu pedido' );
		await expect( tarjeta ).toContainText( `Pedido ${ p.id }` );
		await expect( page.locator( 'input[name="payment_method"]' ) ).toHaveCount( 2 );
		await expect( page.locator( 'li.payment_method_islabeya_test_card' ) ).toHaveCSS( 'border-top-left-radius', '12px' );
		const boton = page.locator( '#place_order' );
		await expect( boton ).toHaveText( /^Pagar €/ );
		await expect( boton ).not.toContainText( '<' );
		await expect( page.locator( 'header' ).first() ).toBeVisible();
		await foto( page, 'pendiente' );
		await sinDatosPersonales( page );
		const r = await page.goto( page.url() );
		expect( r.headers()[ 'cache-control' ] ).toContain( 'no-store' );
		await expect( page.locator( 'meta[name="robots"]' ) ).toHaveAttribute( 'content', /noindex/ );
	} );

	test( 'Tarjeta de prueba: número incorrecto da error; el correcto paga', async ( { page } ) => {
		test.setTimeout( 400000 );
		const p = crearPedido( 'pending', 'islabeya_test_card', 'Tarjeta de prueba (solo local)' );
		await abrirPago( page, p );
		await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
		await page.fill( '#tc-num', '4000 0000 0000 0000' );
		await page.locator( '#place_order' ).click();
		await expect( page.getByText( 'Tarjeta de prueba rechazada' ) ).toBeVisible( { timeout: 150000 } );
		await expect( page.locator( '#order_review' ) ).toBeVisible();
		await foto( page, 'pendiente-error' );
		await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
		await page.fill( '#tc-num', '4242 4242 4242 4242' );
		await page.locator( '#place_order' ).click();
		await expect( page ).toHaveURL( /order-received\/\d+/, { timeout: 150000 } );
		await expect( page.locator( 'h1.islabeya-done__title' ) ).toHaveText( '¡Gracias por tu compra, Zulema!' );
		expect( wp( 'eval', `echo wc_get_order( ${ p.id } )->get_status();` ) ).toBe( 'processing' );
	} );

	test( 'axe y sin desbordamiento', async ( { page, viewport } ) => {
		await abrirPago( page, crearPedido( 'pending' ) );
		const r = await new AxeBuilder( { page } ).exclude( '#islabeya-tip' ).withTags( WCAG ).analyze();
		expect( r.violations.map( ( v ) => `${ v.id }: ${ v.nodes[ 0 ].target }` ) ).toEqual( [] );
		for ( const ancho of [ viewport.width, 360, 320 ] ) {
			await page.setViewportSize( { width: ancho, height: 900 } );
			expect( await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth ), `ancho ${ ancho }` ).toBeLessThanOrEqual( 0 );
		}
	} );
} );

test.describe( 'pago fallido', () => {
	test( 'tarjeta con «El pago no se pudo completar», «Intentar de nuevo» y «Seguir comprando»', async ( { page } ) => {
		const p = crearPedido( 'failed' );
		const r = await page.goto( p.recibido );
		expect( r.status() ).toBe( 200 );
		const tarjeta = page.locator( '.islabeya-done__card' );
		await expect( tarjeta.locator( 'h1' ) ).toHaveText( 'El pago no se pudo completar' );
		await expect( tarjeta.getByRole( 'link', { name: 'Intentar de nuevo' } ) ).toHaveAttribute( 'href', /order-pay\/\d+/ );
		await expect( tarjeta.getByRole( 'link', { name: 'Seguir comprando' } ) ).toBeVisible();
		await expect( page.locator( 'main [role="status"]' ) ).toHaveCount( 0 );
		await expect( page.getByText( 'Gracias por tu compra' ) ).toHaveCount( 0 );
		await foto( page, 'fallo' );
		await sinDatosPersonales( page );
		const axe = await new AxeBuilder( { page } ).exclude( '#islabeya-tip' ).withTags( WCAG ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
	} );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'confirmado y pago pendiente se ven completos', async ( { page } ) => {
		await page.goto( crearPedido( 'processing' ).recibido );
		await expect( page.locator( 'h1.islabeya-done__title' ) ).toHaveText( '¡Gracias por tu compra, Zulema!' );
		await expect( page.locator( 'dl.islabeya-done__summary dt' ) ).toHaveCount( 4 );
		await page.goto( crearPedido( 'pending' ).pago );
		if ( await page.locator( 'form.woocommerce-verify-email' ).count() ) {
			await page.fill( '#email', 'zulema.quintanar@example.com' );
			await page.locator( 'button[name="verify"]' ).click();
		}
		await expect( page.locator( '.payment_box.payment_method_islabeya_test_card' ) ).toBeVisible();
		await expect( page.locator( '#place_order' ) ).toBeVisible();
	} );
} );

test.describe( 'pedido completo por el checkout', () => {
	test( 'Pago de prueba llega a la tarjeta con los datos del pedido', async ( { page } ) => {
		test.setTimeout( 400000 );
		const sinCarga = () => page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 120000 } );
		for ( const [ id, cantidad ] of [ [ 151, 2 ], [ 49, 1 ], [ 153, 1 ] ] ) {
			await page.goto( `/?add-to-cart=${ id }&quantity=${ cantidad }` );
		}
		await page.goto( '/checkout/' );
		await sinCarga();
		await page.fill( '#billing_first_name', 'María' );
		await page.fill( '#billing_last_name', 'González' );
		await page.fill( '#billing_email', 'maria@example.com' );
		await page.fill( '#billing_phone', '55512345' );
		if ( ! ( await page.locator( '#billing_country' ).inputValue() ) ) {
			await page.selectOption( '#billing_country', 'CU' );
		}
		await page.selectOption( '#billing_state', 'La Habana' );
		await sinCarga();
		const municipio = await page.locator( '#billing_city option' ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean )[ 0 ] );
		await page.selectOption( '#billing_city', municipio );
		await page.fill( '#billing_address_1', 'Calle 1 #2 entre 3 y 4' );
		await page.locator( '.islabeya-checkout-step[data-step="1"] .islabeya-checkout-btn--next' ).click();
		await expect( page.locator( '.islabeya-checkout-step[data-step="2"]' ) ).toHaveClass( /is-active/, { timeout: 120000 } );
		await sinCarga();
		// Entrega siempre: con solo recogida se pide la provincia y quien recoge.
		await page.selectOption( '#shipping_state', 'Villa Clara', { force: true } );
		await sinCarga();
		await page.fill( '#shipping_first_name', 'Pedro' );
		await page.fill( '#shipping_last_name', 'Pérez' );
		await page.fill( '#shipping_phone', '55598765' );
		await page.fill( '#shipping_identity_card', '90010112345' );
		await page.locator( '.islabeya-checkout-step[data-step="2"] .islabeya-checkout-btn--next' ).click();
		await expect( page.locator( '.islabeya-checkout-step[data-step="3"]' ) ).toHaveClass( /is-active/, { timeout: 120000 } );
		await sinCarga();
		await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
		await page.locator( '#islabeya_ack_recogida' ).check(); // con recogida, la casilla es obligatoria (entrega v2)
		await page.locator( '#place_order' ).click();
		await expect( page ).toHaveURL( /order-received\/\d+/, { timeout: 150000 } );
		const id = page.url().match( /order-received\/(\d+)/ )[ 1 ];
		creados.push( id );
		await expect( page.locator( 'h1.islabeya-done__title' ) ).toHaveText( '¡Gracias por tu compra, María!' );
		await expect( page.locator( '.islabeya-done__summary dd' ).nth( 0 ) ).toHaveText( '4 productos' );
		const html = ( await page.content() ).toLowerCase();
		for ( const dato of [ 'maria@example.com', '55512345', 'calle 1 #2', 'gonzález', '90010112345' ] ) {
			expect( html ).not.toContain( dato );
		}
	} );
} );
