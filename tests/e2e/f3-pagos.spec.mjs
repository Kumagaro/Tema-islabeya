/**
 * F3: pagos (T046). Selector de método con el estilo de la REF, cajas de campos por pasarela, pedido de extremo a
 * extremo y error de pasarela. Usa las pasarelas de prueba del sitio de referencia (mu-plugin
 * islabeya-test-gateway.php, fuera del tema): «Pago de prueba» (islabeya_test) y «Tarjeta de prueba»
 * (islabeya_test_card, que solo acepta 4242 4242 4242 4242).
 *
 * @see RF-224, RF-045, DV-02, V-201, Art. VII
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const SOLO_RECOGIDA = [ [ 69, 2 ], [ 49, 1 ], [ 153, 1 ] ];
const PASO = ( n ) => `.islabeya-checkout-step[data-step="${ n }"]`;
const PAGO = PASO( 3 ); // el paso Entrega (persona que recoge) siempre va antes del pago
const sinCarga = ( page ) => page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 120000 } );
const FOTOS = process.env.CO4_DIR; // solo para revisar a ojo: carpeta de capturas

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) => execFileSync( PHP, [ 'C:/laragon2/bin/wp-cli/wp-cli.phar', '--path=C:/laragon2/www/islabeya-ref', ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();

async function abrirConCarrito( page ) {
	for ( const [ id, cantidad ] of SOLO_RECOGIDA ) {
		await page.goto( `/?add-to-cart=${ id }&quantity=${ cantidad }` );
	}
	await page.goto( '/checkout/' );
	await sinCarga( page );
}

async function rellenarContacto( page ) {
	await page.fill( '#billing_first_name', 'María' );
	await page.fill( '#billing_last_name', 'González' );
	await page.fill( '#billing_email', 'maria@example.com' );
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

/** Paso Entrega con solo recogida: provincia y datos de quien recoge. */
async function rellenarRecoge( page ) {
	await page.selectOption( '#shipping_state', 'Villa Clara', { force: true } );
	await sinCarga( page );
	await page.fill( '#shipping_first_name', 'Pedro' );
	await page.fill( '#shipping_last_name', 'Pérez' );
	await page.fill( '#shipping_phone', '55598765' );
	await page.fill( '#shipping_identity_card', '90010112345' );
}

async function hastaElPago( page ) {
	await abrirConCarrito( page );
	await rellenarContacto( page );
	await page.locator( `${ PASO( 1 ) } .islabeya-checkout-btn--next` ).click();
	await expect( page.locator( PASO( 2 ) ) ).toHaveClass( /is-active/, { timeout: 120000 } );
	await rellenarRecoge( page );
	await page.locator( `${ PASO( 2 ) } .islabeya-checkout-btn--next` ).click();
	await expect( page.locator( PAGO ) ).toHaveClass( /is-active/, { timeout: 120000 } );
	await sinCarga( page );
}

const foto = ( page, nombre ) => FOTOS && page.screenshot( { path: `${ FOTOS }/co4-${ nombre }-${ page.viewportSize().width }.png`, fullPage: true } );

test.describe( 'selector de método (con JS)', () => {
	test( 'dos métodos: tarjetas seleccionables; cambiar de método cambia la caja', async ( { page } ) => {
		await hastaElPago( page );
		const radios = page.locator( 'input[name="payment_method"]' );
		await expect( radios ).toHaveCount( 2 );
		await expect( page.locator( '.islabeya-pay--single' ) ).toHaveCount( 0 );
		const cajaPrueba = page.locator( '.payment_box.payment_method_islabeya_test' );
		const cajaTarjeta = page.locator( '.payment_box.payment_method_islabeya_test_card' );
		const elegido = await page.locator( 'input[name="payment_method"]:checked' ).inputValue();
		expect( [ 'islabeya_test', 'islabeya_test_card' ] ).toContain( elegido );

		await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
		await expect( cajaPrueba ).toBeVisible();
		await expect( cajaTarjeta ).toBeHidden();
		const tarjeta = page.locator( 'label[for="payment_method_islabeya_test"]' );
		await expect( tarjeta ).toHaveCSS( 'border-top-width', /^1(.5)?px$/ );
		await expect( tarjeta ).toHaveCSS( 'border-top-left-radius', '12px' );
		await expect( tarjeta ).toHaveCSS( 'background-color', 'rgb(227, 245, 232)' ); // brand-soft: elegida
		await expect( page.locator( 'label[for="payment_method_islabeya_test_card"]' ) ).toHaveCSS( 'background-color', 'rgb(255, 255, 255)' );
		await foto( page, 'selector' );

		await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
		await expect( cajaTarjeta ).toBeVisible();
		await expect( cajaPrueba ).toBeHidden();
		await expect( page.locator( '#tc-num' ) ).toBeVisible();
		await expect( cajaTarjeta ).toHaveCSS( 'border-top-left-radius', '12px' );
		await foto( page, 'tarjeta' );

		// Teclado: las flechas cambian de método y el foco se ve; el botón dice lo de la REF, sin marcado.
		await page.locator( '#payment_method_islabeya_test_card' ).focus();
		await page.keyboard.press( 'ArrowUp' );
		await expect( page.locator( '#payment_method_islabeya_test' ) ).toBeChecked();
		await expect( page.locator( '#payment_method_islabeya_test' ) ).toBeFocused();
		await expect( page.locator( '#place_order' ) ).toHaveText( 'Confirmar pedido' );
		expect( await page.locator( '#place_order *' ).count() ).toBe( 0 );
	} );

	test( 'el método elegido se conserva tras recalcular el pedido', async ( { page } ) => {
		await hastaElPago( page );
		await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
		const respuesta = page.waitForResponse( ( r ) => r.url().includes( 'update_order_review' ), { timeout: 120000 } );
		await page.evaluate( () => window.jQuery( document.body ).trigger( 'update_checkout' ) );
		await respuesta;
		await sinCarga( page );
		await expect( page.locator( '#payment_method_islabeya_test_card' ) ).toBeChecked();
		await expect( page.locator( '.payment_box.payment_method_islabeya_test_card' ) ).toBeVisible();
	} );

	test( 'axe: sin incumplimientos con el paso de pago abierto', async ( { page } ) => {
		await hastaElPago( page );
		const r = await new AxeBuilder( { page } ).withTags( WCAG ).exclude( '.islabeya-tip' ).analyze();
		expect( r.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ' | ' ) }` ) ).toEqual( [] );
	} );

	for ( const ancho of [ 375, 360, 320 ] ) {
		test( `sin desbordamiento horizontal a ${ ancho } px`, async ( { page } ) => {
			test.setTimeout( 400000 ); // el paso Entrega añade un recálculo en el sitio local lento
			await page.setViewportSize( { width: ancho, height: 800 } );
			await hastaElPago( page );
			await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
			const m = await page.evaluate( () => {
				const caja = document.querySelector( '.islabeya-checkout-card' ).getBoundingClientRect();
				const cortados = [ ...document.querySelectorAll( '#payment input, #payment label, #payment .payment_box, #payment button' ) ]
					.filter( ( e ) => e.offsetParent )
					.filter( ( e ) => {
						const r = e.getBoundingClientRect();
						return r.right > caja.right + 0.5 || r.left < caja.left - 0.5;
					} )
					.map( ( e ) => e.id || e.className );
				return { ancho: document.documentElement.scrollWidth, ventana: window.innerWidth, cortados };
			} );
			expect( m.ancho ).toBeLessThanOrEqual( m.ventana );
			expect( m.cortados ).toEqual( [] );
		} );
	}
} );

test.describe( 'pedido con las pasarelas de prueba (con JS)', () => {
	test( 'Pago de prueba: llega a pedido recibido y el pedido queda en proceso', async ( { page } ) => {
		test.setTimeout( 400000 );
		await hastaElPago( page );
		await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
		await page.locator( '#islabeya_ack_recogida' ).check(); // con recogida, la casilla es obligatoria (entrega v2)
		await page.locator( '#place_order' ).click();
		await expect( page ).toHaveURL( /order-received\/\d+/, { timeout: 150000 } );
		const id = page.url().match( /order-received\/(\d+)/ )[ 1 ];
		await page.waitForTimeout( 6000 ); // el loader de la página se retira solo
		await foto( page, 'recibido' );
		try {
			expect( wp( 'eval', `$o = wc_get_order( ${ id } ); echo $o->get_status() . "|" . $o->get_payment_method();` ) ).toBe( 'processing|islabeya_test' );
		} finally {
			wp( 'eval', `wc_get_order( ${ id } )->delete( true );` );
		}
	} );

	test( 'Tarjeta de prueba con número incorrecto: vuelve al pago con la alerta y foco', async ( { page } ) => {
		test.setTimeout( 400000 );
		await hastaElPago( page );
		await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
		await page.fill( '#tc-num', '4000 0000 0000 0000' );
		await page.locator( '#islabeya_ack_recogida' ).check();
		await page.locator( '#place_order' ).click();
		const alerta = page.locator( '#islabeya-checkout-alert' );
		await expect( alerta ).toBeVisible( { timeout: 150000 } );
		await expect( alerta ).toContainText( 'Tarjeta de prueba rechazada' );
		await expect( page.locator( PAGO ) ).toHaveClass( /is-active/ );
		await expect( page.locator( '#place_order' ) ).not.toHaveAttribute( 'aria-busy', 'true' );
		await expect( page.locator( '#payment_method_islabeya_test_card' ) ).toBeChecked();
		await foto( page, 'error' );
		await expect( page ).not.toHaveURL( /order-received/ );
	} );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'todas las cajas visibles, el método se elige con el radio y el formulario envía', async ( { page } ) => {
		await abrirConCarrito( page );
		await expect( page.locator( '.payment_box.payment_method_islabeya_test' ) ).toBeVisible();
		await expect( page.locator( '.payment_box.payment_method_islabeya_test_card' ) ).toBeVisible();
		await page.locator( 'label[for="payment_method_islabeya_test_card"]' ).click();
		await expect( page.locator( '#payment_method_islabeya_test_card' ) ).toBeChecked();
		await page.locator( '#place_order' ).click();
		// Vacío: el servidor devuelve los errores del formulario (el envío llegó).
		await expect( page.locator( '.woocommerce-error li' ).first() ).toBeVisible( { timeout: 150000 } );
	} );
} );
