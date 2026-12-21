/**
 * F3: estructura y campos del checkout (T045 entrega 1). Un h1, tres pasos numerados en orden, campos del paso 1
 * en el orden aprobado con el selector de prefijo, solo recogida (paso Entrega con la persona que recoge), cupón fuera de form.checkout,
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

	const nombres = ( paso ) => page.locator( `[data-step="${ paso }"] .islabeya-checkout-fields input[name]:not([type="hidden"]), [data-step="${ paso }"] .islabeya-checkout-fields select[name]` ).evaluateAll( ( els ) => [ ...new Set( els.map( ( e ) => e.name ) ) ] ); // el municipio son dos controles con un mismo nombre
	const ids = await nombres( 1 );
	expect( ids ).toEqual( [ 'billing_first_name', 'billing_last_name', 'billing_email', 'billing_phone_country', 'billing_phone', 'billing_country', 'billing_state', 'billing_city', 'billing_address_1' ] );
	await expect( page.locator( '[data-step="1"] .islabeya-checkout-subtitle' ) ).toHaveText( 'Dirección de facturación' );
	await expect( page.locator( '.islabeya-select--prefix .islabeya-select__btn' ) ).toBeVisible();

	// Paso 2: la provincia de envío va primero.
	const envio = await nombres( 2 );
	expect( envio ).toEqual( [ 'shipping_country', 'shipping_state', 'shipping_city', 'shipping_address_1', 'shipping_house_number', 'shipping_first_name', 'shipping_last_name', 'shipping_phone', 'shipping_identity_card' ] );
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

test( 'solo recogida: el paso Entrega siempre existe y pide la persona que recoge, sin dirección ni carnet del comprador', async ( { page } ) => {
	await abrirConCarrito( page, SOLO_RECOGIDA );
	await expect( page.locator( '.islabeya-checkout-step__header' ) ).toHaveText( [ /^\s*1\s+Datos de contacto\s*$/, /^\s*2\s+Entrega\s*$/, /^\s*3\s+Método de pago\s*$/ ] );
	await expect( page.locator( '#billing_identity_card' ) ).toHaveCount( 0 );
	await expect( page.locator( '[data-step="2"] .islabeya-checkout-subtitle' ) ).toHaveText( 'Persona que recogerá' );
	for ( const id of [ '#shipping_state', '#shipping_first_name', '#shipping_last_name', '#shipping_phone', '#shipping_identity_card' ] ) {
		await expect( page.locator( id ) ).toHaveCount( 1 );
	}
	for ( const id of [ '#shipping_city', '#shipping_address_1', '#shipping_house_number' ] ) {
		await expect( page.locator( id ) ).toHaveCount( 0 );
	}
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
		await expect( page.locator( '#islabeya-checkout-alert' ) ).toBeHidden();
		await expect( page.locator( '#place_order' ) ).toBeEnabled();
		await expect( page.locator( '.islabeya-checkout-step__summary' ) ).toHaveCount( 0 );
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
	test.setTimeout( 400000 ); // el sitio de referencia local es lento: dos recálculos seguidos pueden pasar de 3 min
	await abrirConCarrito( page, CON_ENVIO );
	const provincia = page.locator( '#shipping_state' );
	const municipio = page.locator( '#shipping_city' );
	await expect( provincia ).toHaveJSProperty( 'tagName', 'SELECT' );
	await expect( municipio ).toHaveJSProperty( 'tagName', 'SELECT' );
	// El municipio está bloqueado hasta elegir la provincia y no lista municipios sueltos.
	await expect( municipio ).toBeDisabled();
	await expect( page.locator( '#shipping_city-button' ) ).toContainText( 'Primero selecciona provincia' );
	expect( await municipio.locator( 'option' ).count() ).toBe( 1 );

	// Elegir la provincia deja solo sus municipios y recalcula la entrega (update_checkout con shipping_state).
	const recalculo = page.waitForRequest( ( r ) => r.url().includes( 'update_order_review' ) && /shipping_state(=|%3D)Villa(\+|%20|%2520|%2B)Clara/.test( r.postData() || '' ), { timeout: 120000 } );
	// El paso 2 está plegado con JS hasta la entrega 2 (navegación): se elige sin esperar a que sea visible.
	await provincia.selectOption( 'Villa Clara', { force: true } );
	await recalculo;
	const propios = await municipio.locator( 'option' ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean ) );
	expect( propios.length ).toBeGreaterThan( 0 );
	await expect( municipio ).toBeEnabled();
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

/* ---------- Pasos con JS (T045 entrega 2) ---------- */
const PASO = ( n ) => `.islabeya-checkout-step[data-step="${ n }"]`;
const sinCarga = ( page ) => page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 120000 } );
const clickContinuar = ( page, n ) => page.locator( `${ PASO( n ) } .islabeya-checkout-btn--next` ).click();
const activo = ( page, n ) => expect( page.locator( PASO( n ) ) ).toHaveClass( /is-active/, { timeout: 120000 } );

async function axeLimpio( page ) {
	const resultado = await new AxeBuilder( { page } ).withTags( WCAG ).exclude( '.islabeya-tip' ).analyze();
	expect( resultado.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ' | ' ) }` ) ).toEqual( [] );
}

async function elegirProvincia( page, prefijo, provincia ) {
	await page.selectOption( `#${ prefijo }_state`, provincia );
	await sinCarga( page );
	const municipio = await page.locator( `#${ prefijo }_city option` ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean )[ 0 ] );
	await page.selectOption( `#${ prefijo }_city`, municipio );
}

async function rellenarContacto( page, carnet ) {
	await page.fill( '#billing_first_name', 'María' );
	await page.fill( '#billing_last_name', 'González' );
	await page.fill( '#billing_email', 'maria@example.com' );
	await page.fill( '#billing_phone', '55512345' );
	if ( ! ( await page.locator( '#billing_country' ).inputValue() ) ) {
		await page.selectOption( '#billing_country', 'CU' );
	}
	await elegirProvincia( page, 'billing', 'La Habana' );
	await page.fill( '#billing_address_1', 'Calle 1 #2 entre 3 y 4' );
	if ( carnet ) {
		await page.fill( '#billing_identity_card', carnet );
	}
}

/** Solo recogida: provincia y datos de quien recoge (sin municipio ni dirección). */
async function rellenarRecoge( page, carnet ) {
	await page.selectOption( '#shipping_state', 'Villa Clara', { force: true } );
	await sinCarga( page );
	await page.fill( '#shipping_first_name', 'Pedro' );
	await page.fill( '#shipping_last_name', 'Pérez' );
	await page.fill( '#shipping_phone', '55598765' );
	await page.fill( '#shipping_identity_card', carnet );
}

async function rellenarEnvio( page, carnet ) {
	await elegirProvincia( page, 'shipping', 'Villa Clara' );
	await page.fill( '#shipping_address_1', 'Calle 5 #6' );
	await page.fill( '#shipping_house_number', '12' );
	await page.fill( '#shipping_first_name', 'Pedro' );
	await page.fill( '#shipping_last_name', 'Pérez' );
	await page.fill( '#shipping_phone', '55598765' );
	await page.fill( '#shipping_identity_card', carnet );
}

test.describe( 'pasos con JS', () => {
	test( 'Continuar con el paso 1 vacío no avanza: alerta con enlaces y foco en el primer error', async ( { page } ) => {
		await abrirConCarrito( page, CON_ENVIO );
		await sinCarga( page );
		await expect( page.locator( 'form.checkout' ) ).toHaveJSProperty( 'noValidate', true );
		await expect( page.locator( '#place_order' ) ).toBeDisabled();
		await expect( page.locator( '#place_order' ) ).toHaveAttribute( 'aria-disabled', 'true' );
		await axeLimpio( page ); // paso 1 activo
		await clickContinuar( page, 1 );
		const alerta = page.locator( '#islabeya-checkout-alert' );
		await expect( alerta ).toBeVisible( { timeout: 120000 } );
		await expect( alerta ).toHaveAttribute( 'role', 'alert' );
		await expect( alerta ).toContainText( 'Faltan datos para completar tu compra' );
		await activo( page, 1 );
		const enlaces = alerta.locator( 'a' );
		expect( await enlaces.count() ).toBeGreaterThan( 3 );
		await expect( page.locator( '#billing_first_name' ) ).toBeFocused();
		await expect( page.locator( '#billing_first_name' ) ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( page.locator( '#billing_first_name' ) ).toHaveAttribute( 'aria-describedby', /billing_first_name-error/ );
		await expect( page.locator( '#billing_first_name-error' ) ).toBeVisible();
		await axeLimpio( page ); // paso 1 con errores
		// El enlace de la alerta enfoca su campo y, al corregirlo, el error desaparece.
		await enlaces.nth( 1 ).click();
		const destino = await enlaces.nth( 1 ).getAttribute( 'href' );
		await expect( page.locator( destino ) ).toBeFocused();
		await page.locator( '#billing_first_name' ).fill( 'María' );
		await expect( page.locator( '#billing_first_name-error' ) ).toHaveCount( 0 );
		await expect( page.locator( '#billing_first_name' ) ).not.toHaveAttribute( 'aria-invalid', 'true' );
	} );

	test( 'datos válidos pliegan el paso 1 con su resumen; Editar lo reabre; Volver no valida', async ( { page } ) => {
		await abrirConCarrito( page, CON_ENVIO );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await expect( page.locator( PASO( 1 ) ) ).toHaveClass( /is-completed/ );
		await expect( page.locator( `${ PASO( 1 ) } .islabeya-checkout-step__summary p` ) ).toHaveText( /^María González · maria@example\.com · \+53 ?55512345$/ );
		await expect( page.locator( `${ PASO( 1 ) } .islabeya-checkout-step__body` ) ).toBeHidden();
		await expect( page.locator( `${ PASO( 3 ) } .islabeya-checkout-step__body` ) ).toBeHidden();
		await expect( page.locator( '#islabeya-checkout-anuncio' ) ).toHaveText( 'Paso 2 de 3: Entrega' );
		const editar = page.locator( `${ PASO( 1 ) } .islabeya-checkout-step__edit` );
		await expect( editar ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( editar ).toHaveAttribute( 'aria-label', 'Editar datos de contacto' );
		await expect( editar ).toHaveAttribute( 'aria-controls', 'islabeya-step-1-body' );
		await expect( page.locator( '#place_order' ) ).toBeDisabled();
		await axeLimpio( page ); // paso 2 activo con el 1 plegado
		// Volver abre el paso 1 sin validar; Continuar de nuevo lo da por bueno (los datos siguen ahí).
		await page.locator( `${ PASO( 2 ) } .islabeya-checkout-btn--back` ).click();
		await activo( page, 1 );
		await expect( page.locator( PASO( 2 ) ) ).toHaveClass( /is-pending/ );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await editar.click();
		await activo( page, 1 );
		await expect( page.locator( '#billing_first_name' ) ).toBeVisible();
	} );

	test( 'tres pasos: «Confirmar pedido» solo activo en el 3, con 1 y 2 plegados', async ( { page } ) => {
		await abrirConCarrito( page, CON_ENVIO );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await expect( page.locator( '#place_order' ) ).toBeDisabled();
		await rellenarEnvio( page, '90010112345' );
		await sinCarga( page );
		await clickContinuar( page, 2 );
		await activo( page, 3 );
		await expect( page.locator( `${ PASO( 2 ) } .islabeya-checkout-step__summary p` ) ).toHaveText( /^Villa Clara · .+ · Calle 5 #6$/ );
		await expect( page.locator( '#place_order' ) ).toBeEnabled();
		await expect( page.locator( '#place_order' ) ).not.toHaveAttribute( 'aria-disabled', 'true' );
		await expect( page.locator( '#islabeya-checkout-anuncio' ) ).toHaveText( 'Paso 3 de 3: Método de pago' );
		await expect( page.locator( `${ PASO( 1 ) } .islabeya-checkout-step__num` ) ).toHaveCSS( 'font-size', '0px' ); // el ✓ ocupa su lugar
		await axeLimpio( page ); // paso 3 activo con 1 y 2 plegados
		// Editar el paso 2 deja el 3 pendiente y el botón vuelve a quedar desactivado.
		await page.locator( `${ PASO( 2 ) } .islabeya-checkout-step__edit` ).click();
		await activo( page, 2 );
		await expect( page.locator( '#place_order' ) ).toBeDisabled();
	} );

	test( 'Intro en un campo del paso 1 equivale a Continuar y no envía el pedido', async ( { page } ) => {
		const envios = [];
		page.on( 'request', ( r ) => r.url().includes( 'wc-ajax=checkout' ) && envios.push( r.url() ) );
		await abrirConCarrito( page, CON_ENVIO );
		await sinCarga( page );
		await page.locator( '#billing_first_name' ).press( 'Enter' );
		await expect( page.locator( '#islabeya-checkout-alert' ) ).toBeVisible( { timeout: 120000 } );
		await activo( page, 1 );
		expect( envios ).toEqual( [] );
		await expect( page.locator( '#billing_first_name' ) ).toBeFocused();
	} );

	test( 'solo recogida: del paso 1 se pasa a Entrega (persona que recoge) y de ahí al pago (paso 3 de 3)', async ( { page } ) => {
		await abrirConCarrito( page, SOLO_RECOGIDA );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await rellenarRecoge( page, '90010112345' );
		await clickContinuar( page, 2 );
		await activo( page, 3 );
		await expect( page.locator( PASO( 3 ) ) ).toHaveClass( /islabeya-checkout-step--payment/ );
		await expect( page.locator( '#islabeya-checkout-anuncio' ) ).toHaveText( 'Paso 3 de 3: Método de pago' );
		await expect( page.locator( '#place_order' ) ).toBeEnabled();
		await axeLimpio( page );
	} );

	test( 'el envío final con error del servidor vuelve al paso del primer error', async ( { page } ) => {
		// El servidor da por buenos los pasos 1 y 2 para llegar al pago; el error llega con el envío final.
		await page.route( '**/admin-ajax.php*', ( ruta ) => ( ruta.request().postData() || '' ).includes( 'islabeya_checkout_validate_step' ) ? ruta.fulfill( { json: { ok: true, errors: [], mode: 'full' } } ) : ruta.continue() );
		await abrirConCarrito( page, CON_ENVIO );
		await sinCarga( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await clickContinuar( page, 2 );
		await activo( page, 3 );
		await page.locator( '#place_order' ).click();
		await activo( page, 1 );
		const alerta = page.locator( '#islabeya-checkout-alert' );
		await expect( alerta ).toBeVisible( { timeout: 120000 } );
		await expect( page.locator( '.woocommerce-NoticeGroup-checkout' ) ).toHaveCount( 0 );
		await expect( page.locator( '#billing_first_name' ) ).toBeFocused();
		await expect( alerta.locator( 'a[href="#billing_first_name"]' ) ).toBeVisible();

		// Con el contacto bien y el carnet del destinatario mal, el primer error es del paso 2.
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await rellenarEnvio( page, '123' );
		await sinCarga( page );
		// Clic directo en Continuar con el carnet recién escrito (sin salir antes del campo): el clic no se pierde.
		await clickContinuar( page, 2 );
		await activo( page, 3 );
		await page.locator( '#place_order' ).click();
		await activo( page, 2 );
		await expect( alerta.locator( 'a[href="#shipping_identity_card"]' ) ).toBeVisible( { timeout: 120000 } );
		await expect( page.locator( '#shipping_identity_card' ) ).toBeFocused();
		await expect( page.locator( '#shipping_identity_card-error' ) ).toBeVisible();
	} );

	// El error en vivo (blur) no puede desplazar el botón a mitad de un clic: el clic directo tras escribir un valor
	// inválido llega a «Continuar», se muestra el error y no se avanza.
	async function carnetInvalidoYContinuar( page, pulsar ) {
		await abrirConCarrito( page, SOLO_RECOGIDA );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await rellenarRecoge( page, '123' );
		await sinCarga( page );
		await expect( page.locator( '#shipping_identity_card' ) ).toBeFocused();
		await pulsar( page.locator( `${ PASO( 2 ) } .islabeya-checkout-btn--next` ) );
		const alerta = page.locator( '#islabeya-checkout-alert' );
		await expect( alerta.locator( 'a[href="#shipping_identity_card"]' ) ).toBeVisible( { timeout: 120000 } );
		await activo( page, 2 );
		await expect( page.locator( PASO( 3 ) ) ).not.toHaveClass( /is-active/ );
		const error = page.locator( '#shipping_identity_card-error' );
		await expect( error ).toBeVisible();
		await expect( page.locator( '#shipping_identity_card' ) ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( page.locator( '#shipping_identity_card' ) ).toHaveAttribute( 'aria-describedby', /shipping_identity_card-error/ );
		await expect( error ).toHaveCount( 1 );
	}

	test( 'clic directo con ratón en Continuar tras un carnet inválido: error visible y no avanza', async ( { page } ) => {
		await carnetInvalidoYContinuar( page, ( boton ) => boton.click() );
	} );

	test( 'toque directo en Continuar tras un carnet inválido (móvil 375): error visible y no avanza', async ( { page } ) => {
		test.skip( ( page.viewportSize()?.width ?? 1440 ) > 699, 'solo móvil táctil' );
		await carnetInvalidoYContinuar( page, ( boton ) => boton.tap() );
	} );

	test( 'el error en vivo sigue saliendo al tabular fuera del campo', async ( { page } ) => {
		await abrirConCarrito( page, SOLO_RECOGIDA );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await page.fill( '#shipping_identity_card', '123' );
		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '#shipping_identity_card-error' ) ).toBeVisible();
	} );

	test( 'móvil: Continuar a todo el ancho y Volver centrado debajo', async ( { page } ) => {
		test.skip( ( page.viewportSize()?.width ?? 1440 ) > 699, 'solo móvil' );
		await abrirConCarrito( page, CON_ENVIO );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		const cuerpo = await page.locator( `${ PASO( 2 ) } .islabeya-checkout-step__body` ).boundingBox();
		const continuar = await page.locator( `${ PASO( 2 ) } .islabeya-checkout-btn--next` ).boundingBox();
		const volver = await page.locator( `${ PASO( 2 ) } .islabeya-checkout-btn--back` ).boundingBox();
		expect( Math.abs( continuar.width - cuerpo.width ) ).toBeLessThan( 2 );
		expect( volver.y ).toBeGreaterThan( continuar.y + continuar.height - 1 );
		expect( Math.abs( volver.x + volver.width / 2 - ( continuar.x + continuar.width / 2 ) ) ).toBeLessThan( 2 );
	} );

	const REDUCIDO = process.env.ISLABEYA_PRODUCTO_REDUCIDO; // id de un producto con provincias asignadas (R4/R5): no hay ninguno en el catálogo de pruebas.
	test( 'solo recogida por R5: con una provincia fuera de la cobertura el paso Entrega pide provincia y quien recoge, sin dirección', async ( { page } ) => {
		test.skip( ! REDUCIDO, 'sin ISLABEYA_PRODUCTO_REDUCIDO (producto R4/R5)' );
		await abrirConCarrito( page, [ [ Number( REDUCIDO ), 1 ] ] );
		await sinCarga( page );
		await rellenarContacto( page );
		await clickContinuar( page, 1 );
		await activo( page, 2 );
		await expect( page.locator( '#shipping_address_1' ) ).toHaveCount( 1 );
		await page.selectOption( '#shipping_state', 'Holguín' );
		await sinCarga( page );
		await expect( page.locator( '#shipping_address_1' ) ).toHaveCount( 0 );
		await expect( page.locator( '.islabeya-checkout-aviso' ) ).toContainText( 'quién recogerá el pedido' );
		await expect( page.locator( '#shipping_identity_card' ) ).toBeVisible();
		await expect( page.locator( '#shipping_state' ) ).toHaveValue( 'Holguín' );
		await page.fill( '#shipping_first_name', 'Pedro' );
		await page.fill( '#shipping_last_name', 'Pérez' );
		await page.fill( '#shipping_phone', '55598765' );
		await page.fill( '#shipping_identity_card', '90010112345' );
		await clickContinuar( page, 2 );
		await activo( page, 3 );
		await expect( page.locator( `${ PASO( 2 ) } .islabeya-checkout-step__summary p` ) ).toHaveText( 'Recogida en tienda · Holguín' );
		await expect( page.locator( '#place_order' ) ).toBeEnabled();
		await axeLimpio( page );
	} );
} );

/* ---------- T045 entrega 3: columna «Tu pedido» editable ---------- */
const LINEA = ( page, n ) => page.locator( '.islabeya-checkout-products__item' ).nth( n );
const TOTAL = ( page ) => page.locator( '.islabeya-checkout-products__total' ).first();
const CONFIRMAR = ( page ) => page.locator( '#islabeya-cart-remove-dialog' ).getByRole( 'button', { name: 'Eliminar' } );

async function abrirPedido( page, items ) {
	await abrirConCarrito( page, items );
	await sinCarga( page );
	// En móvil la lista va plegada en «Ver tu pedido».
	if ( ! ( await page.locator( '.islabeya-checkout-products__details' ).evaluate( ( d ) => d.open ) ) ) {
		await page.locator( '.islabeya-checkout-products__summary' ).click();
	}
}

test.describe( 'Tu pedido editable (con JS)', () => {
	test( 'cada línea: imagen, nombre, vendedor, −/+, Eliminar, importe y unitario; entrega y plazo por línea', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		const moto = LINEA( page, 0 );
		await expect( moto.locator( '.islabeya-checkout-products__media img' ) ).toBeVisible();
		await expect( moto.locator( '.islabeya-checkout-products__name' ) ).toContainText( 'Moto Torvan' );
		await expect( moto.locator( '.islabeya-checkout-products__seller' ) ).toHaveText( /^Vendedor: \S+/ );
		await expect( moto.getByRole( 'button', { name: /^Quitar una unidad de Moto Torvan/ } ) ).toBeVisible();
		await expect( moto.getByRole( 'button', { name: /^Añadir una unidad de Moto Torvan/ } ) ).toBeVisible();
		await expect( moto.getByRole( 'link', { name: /^Eliminar Moto Torvan/ } ) ).toBeVisible();
		await expect( moto.locator( '.islabeya-checkout-products__line' ) ).toContainText( '€' );
		await expect( moto.locator( '.islabeya-checkout-products__unit' ) ).toHaveText( /€.+\sEUR\sc\/u$/ );
		await expect( moto.locator( '.islabeya-forma--domicilio' ) ).toHaveText( 'Te lo llevamos a casa' );
		await expect( moto.locator( '.islabeya-entrega__dato' ) ).toContainText( 'Envío gratis' );
		await expect( moto.locator( '.islabeya-entrega__eta' ) ).toHaveText( /Entrega estimada: del \d+ \S+ al \d+ \S+/ );
		for ( const n of [ 1, 2 ] ) {
			const linea = LINEA( page, n );
			await expect( linea.locator( '.islabeya-forma--recogida' ) ).toHaveText( 'Lo recoges tú' );
			await expect( linea.locator( '.islabeya-entrega__eta' ) ).toHaveCount( 0 );
			await expect( linea.locator( '.islabeya-entrega__tienda' ) ).toHaveCount( 1 );
		}
		await expect( page.locator( '.islabeya-checkout-products__more' ) ).toHaveText( 'Seguir comprando' );
	} );

	test( '+ sube la cantidad, cambia el total y el foco vuelve al mismo control', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		const antes = await TOTAL( page ).innerText();
		await LINEA( page, 0 ).getByRole( 'button', { name: /^Añadir una unidad/ } ).click();
		await expect( LINEA( page, 0 ).locator( '.islabeya-cart__n' ) ).toHaveText( '2', { timeout: 120000 } );
		await sinCarga( page );
		expect( await TOTAL( page ).innerText() ).not.toBe( antes );
		await expect( page.locator( '.islabeya-checkout-head__count' ) ).toHaveText( '5 productos' );
		await expect( page.locator( '.islabeya-checkout-products__label' ) ).toContainText( '5 productos' );
		await expect( page.locator( '*:focus' ) ).toHaveAttribute( 'aria-label', /^Añadir una unidad de Moto/ );
		await expect( page.locator( '#islabeya-checkout-anuncio' ) ).toContainText( 'Cantidad de Moto' );
		await LINEA( page, 0 ).getByRole( 'button', { name: /^Quitar una unidad/ } ).click();
		await expect( LINEA( page, 0 ).locator( '.islabeya-cart__n' ) ).toHaveText( '1', { timeout: 120000 } );
	} );

	test( '− con una unidad abre el diálogo de eliminar; Cancelar no quita nada', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		await LINEA( page, 0 ).getByRole( 'button', { name: /^Quitar una unidad/ } ).click();
		await expect( page.locator( '#islabeya-cart-remove-dialog' ) ).toHaveAttribute( 'data-open', 'true' );
		await expect( page.locator( '#islabeya-cart-remove-dialog [data-islabeya-cart-remove-name]' ) ).toContainText( 'Moto Torvan' );
		await page.locator( '#islabeya-cart-remove-dialog' ).getByRole( 'button', { name: 'Cancelar' } ).click();
		await expect( page.locator( '#islabeya-cart-remove-dialog' ) ).toHaveAttribute( 'data-open', 'false' );
		await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 3 );
	} );

	test( 'eliminar con confirmación quita la línea y recalcula', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		const antes = await TOTAL( page ).innerText();
		await LINEA( page, 1 ).getByRole( 'link', { name: /^Eliminar/ } ).click();
		await CONFIRMAR( page ).click();
		await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 2, { timeout: 120000 } );
		await sinCarga( page );
		expect( await TOTAL( page ).innerText() ).not.toBe( antes );
		await expect( page.locator( '.islabeya-checkout-products__name', { hasText: 'Harina' } ) ).toHaveCount( 0 );
		await expect( page.locator( '*:focus' ) ).toHaveClass( /islabeya-checkout-products__name/ );
	} );

	test( 'eliminar la última línea lleva al carrito vacío', async ( { page } ) => {
		await abrirPedido( page, [ [ 49, 1 ] ] );
		await LINEA( page, 0 ).getByRole( 'link', { name: /^Eliminar/ } ).click();
		await CONFIRMAR( page ).click();
		await page.waitForURL( /\/(cart|carrito)\/?/, { timeout: 120000 } );
		await expect( page.getByText( 'Tu carrito está vacío' ).first() ).toBeVisible();
	} );

	test( 'un cambio de cantidad no borra lo escrito ni cambia el paso activo', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		await page.fill( '#billing_first_name', 'María' );
		await page.fill( '#billing_email', 'maria@example.com' );
		await LINEA( page, 1 ).getByRole( 'button', { name: /^Añadir una unidad/ } ).click();
		await expect( LINEA( page, 1 ).locator( '.islabeya-cart__n' ) ).toHaveText( '3', { timeout: 120000 } );
		await sinCarga( page );
		await expect( page.locator( '#billing_first_name' ) ).toHaveValue( 'María' );
		await expect( page.locator( '#billing_email' ) ).toHaveValue( 'maria@example.com' );
		await activo( page, 1 );
	} );

	test( 'eliminar la única línea de envío conserva lo escrito y el paso Entrega permanece (Entrega v2)', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		await page.fill( '#billing_first_name', 'María' );
		await LINEA( page, 0 ).getByRole( 'link', { name: /^Eliminar/ } ).click();
		await CONFIRMAR( page ).click();
		await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 2, { timeout: 120000 } );
		await expect( page.locator( '.islabeya-checkout-step--shipping' ) ).toHaveCount( 1, { timeout: 120000 } ); // Entrega v2: el paso Entrega siempre existe
		await sinCarga( page );
		await expect( page.locator( '#billing_first_name' ) ).toHaveValue( 'María' );
	} );

	test( 'el navegador no guarda el carnet (ni de entrega ni de facturación)', async ( { page } ) => {
		const CARNET = '90010112345';
		// Registra todo lo que se escribe en el almacenamiento (en window.name, que sobrevive a la recarga).
		await page.addInitScript( () => {
			const original = Storage.prototype.setItem;
			Storage.prototype.setItem = function ( clave, valor ) {
				window.name += `|${ clave }=${ valor }`;
				return original.call( this, clave, valor );
			};
		} );
		await abrirPedido( page, CON_ENVIO );
		await page.fill( '#billing_first_name', 'María' );
		await page.evaluate( ( carnet ) => {
			document.querySelectorAll( 'input[name$="identity_card"]' ).forEach( ( c ) => { c.value = carnet; } );
		}, CARNET );
		await LINEA( page, 0 ).getByRole( 'link', { name: /^Eliminar/ } ).click();
		await CONFIRMAR( page ).click();
		await expect( page.locator( '.islabeya-checkout-step--shipping' ) ).toHaveCount( 1, { timeout: 120000 } ); // Entrega v2: el paso Entrega siempre existe
		await sinCarga( page );
		await expect( page.locator( '#billing_first_name' ) ).toHaveValue( 'María' );
		const { registro, volcado } = await page.evaluate( () => ( { registro: window.name, volcado: JSON.stringify( [ { ...sessionStorage }, { ...localStorage } ] ) } ) );
		// Entrega v2 quitó el borrador del navegador (islabeyaCheckoutBorrador): solo se comprueba que el carnet no llega al almacenamiento.
		expect( registro ).not.toContain( CARNET );
		expect( volcado ).not.toContain( CARNET );
	} );

	test( 'axe con la lista abierta', async ( { page } ) => {
		await abrirPedido( page, CON_ENVIO );
		const resultado = await new AxeBuilder( { page } ).withTags( WCAG ).exclude( '.islabeya-tip' ).analyze();
		expect( resultado.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ' | ' ) }` ) ).toEqual( [] );
	} );

	for ( const ancho of [ 375, 360, 320 ] ) {
		test( `lista editable sin desbordamiento a ${ ancho } px y con área táctil de 44 px`, async ( { page } ) => {
			await page.setViewportSize( { width: ancho, height: 800 } );
			await abrirPedido( page, CON_ENVIO );
			const medidas = await page.evaluate( () => {
				const lista = document.querySelector( '.islabeya-checkout-products' ).getBoundingClientRect();
				const fuera = [ ...document.querySelectorAll( '.islabeya-checkout-products__item *' ) ]
					.filter( ( e ) => e.offsetParent )
					.filter( ( e ) => {
						const r = e.getBoundingClientRect();
						return r.right > lista.right + 0.5 || r.left < lista.left - 0.5;
					} )
					.map( ( e ) => e.className.baseVal ?? e.className );
				const tactil = [ ...document.querySelectorAll( '.islabeya-checkout-products .islabeya-cart__step, .islabeya-checkout-products .islabeya-cart__del' ) ].map( ( b ) => {
					b.scrollIntoView( { block: 'center' } );
					const r = b.getBoundingClientRect();
					const x = r.left + r.width / 2;
					const arriba = document.elementFromPoint( x, r.top - 1.5 );
					const abajo = document.elementFromPoint( x, r.bottom + 1.5 );
					return b.classList.contains( 'islabeya-cart__del' )
						? r.height >= 44
						: ( r.height >= 40 && ( b.contains( arriba ) || b.contains( abajo ) ) );
				} );
				return { ancho: document.documentElement.scrollWidth, ventana: window.innerWidth, fuera, tactil };
			} );
			expect( medidas.ancho ).toBeLessThanOrEqual( medidas.ventana );
			expect( medidas.fuera ).toEqual( [] );
			expect( medidas.tactil.every( Boolean ) ).toBe( true );
		} );
	}
} );

test.describe( 'Tu pedido sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'sin −/+ y «Eliminar» es el enlace de WooCommerce que vuelve al checkout', async ( { page } ) => {
		await abrirConCarrito( page, CON_ENVIO );
		await expect( page.locator( '.islabeya-checkout-products .islabeya-cart__qty' ).first() ).toBeHidden();
		await expect( page.locator( '.islabeya-checkout-products__qty' ).first() ).toHaveText( 'Cantidad: 1' );
		const enlace = LINEA( page, 1 ).getByRole( 'link', { name: /^Eliminar/ } );
		expect( await enlace.getAttribute( 'href' ) ).toContain( '_wpnonce=' );
		await enlace.click();
		await page.waitForURL( /\/checkout\//, { timeout: 120000 } );
		await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 2 );
	} );
} );
