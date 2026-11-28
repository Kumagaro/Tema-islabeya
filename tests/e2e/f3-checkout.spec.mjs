/**
 * F3: estructura y campos del checkout (T045 entrega 1). Un h1, tres pasos numerados en orden, campos del paso 1
 * en el orden aprobado con el selector de prefijo, modo none (solo recogida), cupón fuera de form.checkout,
 * funcionamiento sin JS (los tres pasos abiertos y el servidor devuelve los errores) y axe.
 *
 * @see RF-224, RF-040.CA3, DV-04, Art. VII
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const CON_ENVIO = [ [ 39, 1 ], [ 69, 2 ], [ 49, 1 ] ]; // moto (envío), harina y congelador (recogida)
const SOLO_RECOGIDA = [ [ 69, 2 ], [ 49, 1 ], [ 153, 1 ] ];

async function abrirConCarrito( page, items ) {
	for ( const [ id, cantidad ] of items ) {
		await page.goto( `/?add-to-cart=${ id }&quantity=${ cantidad }` );
	}
	await page.goto( '/checkout/' );
}

test( 'estructura: un h1, pasos 1, 2 y 3 en orden y campos del paso 1', async ( { page } ) => {
	await abrirConCarrito( page, CON_ENVIO );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Finalizar compra' );
	await expect( page.locator( '.islabeya-crumbs a' ) ).toHaveText( [ 'Inicio', 'Carrito' ] );

	const pasos = page.locator( '.islabeya-checkout-step__header' );
	await expect( pasos ).toHaveText( [ /^\s*1\s+Datos de contacto\s*$/, /^\s*2\s+Entrega\s*$/, /^\s*3\s+Método de pago\s*$/ ] );

	const ids = await page.locator( '[data-step="1"] .islabeya-checkout-fields input:not([type="hidden"]), [data-step="1"] .islabeya-checkout-fields select' ).evaluateAll( ( els ) => els.map( ( e ) => e.name ) );
	expect( ids ).toEqual( [ 'billing_first_name', 'billing_last_name', 'billing_email', 'billing_phone_country', 'billing_phone', 'billing_country', 'billing_state', 'billing_city', 'billing_address_1' ] );
	await expect( page.locator( '[data-step="1"] .islabeya-checkout-subtitle' ) ).toHaveText( 'Dirección de facturación' );
	await expect( page.locator( '.islabeya-prefix__btn' ) ).toBeVisible();

	// Paso 2: la provincia de envío va primero.
	const envio = await page.locator( '[data-step="2"] .islabeya-checkout-fields input:not([type="hidden"]), [data-step="2"] .islabeya-checkout-fields select' ).evaluateAll( ( els ) => els.map( ( e ) => e.name ) );
	expect( envio ).toEqual( [ 'shipping_state', 'shipping_city', 'shipping_address_1', 'shipping_house_number', 'shipping_first_name', 'shipping_last_name', 'shipping_phone', 'shipping_identity_card' ] );
	await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 3 );
} );

test( 'cupón fuera de form.checkout, sin formularios anidados', async ( { page } ) => {
	await abrirConCarrito( page, CON_ENVIO );
	await expect( page.locator( 'form.checkout form' ) ).toHaveCount( 0 );
	await expect( page.locator( 'form.checkout #islabeya-coupon-form' ) ).toHaveCount( 0 );
	await expect( page.locator( 'form#islabeya-coupon-form' ) ).toHaveCount( 1 );
	const resumen = page.locator( '.islabeya-checkout-coupon__toggle' );
	await expect( resumen ).toHaveText( '¿Tienes un cupón?' );
	await resumen.click();
	await expect( page.locator( '#islabeya-coupon-code' ) ).toBeVisible();
	expect( await page.locator( '#islabeya-coupon-code' ).getAttribute( 'form' ) ).toBe( 'islabeya-coupon-form' );
} );

test( 'modo none: sin paso Entrega y con el carnet del comprador en el paso 1', async ( { page } ) => {
	await abrirConCarrito( page, SOLO_RECOGIDA );
	await expect( page.locator( '.islabeya-checkout-step__header' ) ).toHaveText( [ /^\s*1\s+Datos de contacto\s*$/, /^\s*2\s+Método de pago\s*$/ ] );
	await expect( page.locator( '[data-step="1"] #billing_identity_card' ) ).toHaveCount( 1 );
	await expect( page.locator( '#shipping_state' ) ).toHaveCount( 0 );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'los tres pasos están abiertos y el servidor devuelve los errores', async ( { page } ) => {
		await abrirConCarrito( page, CON_ENVIO );
		await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-js/ );
		for ( const paso of [ 1, 2, 3 ] ) {
			await expect( page.locator( `.islabeya-checkout-step[data-step="${ paso }"] .islabeya-checkout-step__body` ) ).toBeVisible();
		}
		await expect( page.locator( '.islabeya-checkout-btn' ).first() ).toBeHidden();
		await page.locator( '#place_order' ).click();
		await expect( page.locator( '.woocommerce-error li' ).first() ).toBeVisible();
		expect( await page.locator( '.woocommerce-error li' ).count() ).toBeGreaterThan( 3 );
	} );
} );

test( 'axe: sin incumplimientos', async ( { page } ) => {
	await abrirConCarrito( page, CON_ENVIO );
	await page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 90000 } );
	// El aviso para visitantes (.islabeya-tip) es de otra tarea y su contraste lo fijó el aprobador (2026-11-27).
	const resultado = await new AxeBuilder( { page } ).withTags( WCAG ).exclude( '.islabeya-tip' ).analyze();
	expect( resultado.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ' | ' ) }` ) ).toEqual( [] );
} );

for ( const ancho of [ 375, 360, 320 ] ) {
	test( `sin desbordamiento horizontal a ${ ancho } px`, async ( { page } ) => {
		await page.setViewportSize( { width: ancho, height: 800 } );
		await abrirConCarrito( page, CON_ENVIO );
		const medidas = await page.evaluate( () => {
			const tarjeta = document.querySelector( '.islabeya-checkout-card' ).getBoundingClientRect();
			const cortados = [ ...document.querySelectorAll( '.islabeya-checkout-card input:not([type="hidden"]), .islabeya-checkout-card select, .islabeya-checkout-card button' ) ]
				.filter( ( e ) => e.offsetParent )
				.filter( ( e ) => {
					const r = e.getBoundingClientRect();
					return r.right > tarjeta.right + 0.5 || r.left < tarjeta.left - 0.5;
				} )
				.map( ( e ) => e.id || e.name || e.className );
			return { ancho: document.documentElement.scrollWidth, ventana: window.innerWidth, cortados };
		} );
		expect( medidas.ancho ).toBeLessThanOrEqual( medidas.ventana );
		expect( medidas.cortados ).toEqual( [] );
	} );
}

test( 'provincia y municipio: desplegables que se filtran y el servidor valida', async ( { page } ) => {
	await abrirConCarrito( page, CON_ENVIO );
	const provincia = page.locator( '#shipping_state' );
	const municipio = page.locator( '#shipping_city' );
	await expect( provincia ).toHaveJSProperty( 'tagName', 'SELECT' );
	await expect( municipio ).toHaveJSProperty( 'tagName', 'SELECT' );
	const todos = await municipio.locator( 'option' ).count();

	// Elegir la provincia deja solo sus municipios y recalcula la entrega (update_checkout con shipping_state).
	const recalculo = page.waitForRequest( ( r ) => r.url().includes( 'update_order_review' ) && /shipping_state(=|%3D)Villa(\+|%20|%2520|%2B)Clara/.test( r.postData() || '' ), { timeout: 120000 } );
	// El paso 2 está plegado con JS hasta la entrega 2 (navegación): se elige sin esperar a que sea visible.
	await provincia.selectOption( 'Villa Clara', { force: true } );
	await recalculo;
	const propios = await municipio.locator( 'option' ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean ) );
	expect( propios.length ).toBeGreaterThan( 0 );
	expect( propios.length + 1 ).toBeLessThan( todos );
	expect( propios ).not.toContain( 'Arroyo Naranjo' ); // municipio de La Habana
	await municipio.selectOption( propios[ 0 ], { force: true } );

	// El servidor (validación por paso) acepta el par y rechaza un municipio de otra provincia.
	await page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 120000 } );
	const respuesta = ( cambios ) => page.evaluate( async ( c ) => {
		const datos = new FormData( document.querySelector( 'form.checkout' ) );
		Object.entries( c ).forEach( ( [ k, v ] ) => datos.set( k, v ) );
		datos.set( 'action', 'islabeya_checkout_validate_step' );
		datos.set( 'nonce', window.islabeyaCheckoutPasos.stepNonce );
		datos.set( 'step', '2' );
		const r = await fetch( window.islabeyaCheckoutPasos.ajaxUrl, { method: 'POST', body: datos } );
		return ( await r.json() ).errors.map( ( e ) => e.code );
	}, cambios );
	expect( await respuesta( {} ) ).not.toContain( 'islabeya_shipping_geo' );
	expect( await respuesta( { shipping_city: 'Arroyo Naranjo' } ) ).toContain( 'islabeya_shipping_geo' );
} );

test( 'la carga de WooCommerce acaba sola (el resumen no queda atenuado)', async ( { page } ) => {
	await abrirConCarrito( page, CON_ENVIO );
	await page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 120000 } );
	await page.waitForTimeout( 5000 );
	await expect( page.locator( '.blockUI' ) ).toHaveCount( 0 );
	await expect( page.locator( '#order_review.processing' ) ).toHaveCount( 0 );
} );

test.describe( 'sin JavaScript (municipios)', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'un único desplegable de municipios agrupado por provincia', async ( { page } ) => {
		await abrirConCarrito( page, CON_ENVIO );
		await expect( page.locator( '#shipping_state' ) ).toHaveJSProperty( 'tagName', 'SELECT' );
		expect( await page.locator( '#shipping_city optgroup' ).count() ).toBeGreaterThan( 10 );
		expect( await page.locator( '#shipping_city optgroup[label="Villa Clara"] option' ).count() ).toBeGreaterThan( 0 );
	} );
} );
