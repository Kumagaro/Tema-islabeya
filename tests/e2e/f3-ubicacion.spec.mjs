/**
 * F3: selector único con búsqueda (isla-select) y ubicación del checkout (país, provincia, municipio), resumen del
 * pedido sin fila de envío de WooCommerce, validación en vivo, cupones con ×, barra de pasos clicable, columna
 * izquierda fija, radios de pago, Mi cuenta y registro de vendedor con el mismo componente, y el pedido completo
 * como invitado y con sesión (docs/pasos-checkout-v3.md).
 *
 * El sitio de referencia local es lento: los tests de cada bloque comparten una página (modo por defecto, sin
 * `serial`: un fallo no salta el resto) y cada uno deja la página como la encontró.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) => execFileSync( PHP, [ process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar', `--path=${ process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref' }`, ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();
const ultimo = ( t ) => t.split( '\n' ).pop().trim();
const CAPTURAS = process.env.ISLABEYA_CAPTURAS || '';

const CON_ENVIO = [ [ 39, 1 ], [ 69, 2 ], [ 49, 1 ] ]; // moto (envío), harina y congelador (recogida)
const PASO = ( n ) => `.islabeya-checkout-step[data-step="${ n }"]`;
const sinCarga = ( page ) => page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 150000 } );
const activo = ( page, n ) => expect( page.locator( PASO( n ) ) ).toHaveClass( /is-active/, { timeout: 150000 } );
const continuar = ( page, n ) => page.locator( `${ PASO( n ) } .islabeya-checkout-btn--next` ).click();
const axeLimpio = async ( page, incluir ) => {
	let constructor = new AxeBuilder( { page } ).withTags( WCAG ).exclude( '.islabeya-tip' );
	if ( incluir ) {
		constructor = constructor.include( incluir );
	}
	const r = await constructor.analyze();
	expect( r.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) + ' ' + n.any.map( ( a ) => a.message ).join( '; ' ) ).join( ' | ' ) }` ) ).toEqual( [] );
};

// Selector único: disparador (combobox), cuadro «Buscar…» y lista de un select por su id.
const BTN = ( page, id ) => page.locator( `#${ id }-button` );
const BUSCAR = ( page, id ) => page.locator( `#${ id }-pop .islabeya-select__input` );
const OPCIONES = ( page, id ) => page.locator( `#${ id }-list li[role="option"]` );
const ACTIVA = ( page, id ) => page.locator( `#${ id }-list li.is-active` );

async function elegir( page, id, texto ) {
	await BTN( page, id ).click();
	await BUSCAR( page, id ).fill( texto );
	await page.keyboard.press( 'Enter' );
}

async function abrirConCarrito( page, items = CON_ENVIO ) {
	for ( const [ producto, cantidad ] of items ) {
		await page.goto( `/?add-to-cart=${ producto }&quantity=${ cantidad }` );
	}
	await page.goto( '/checkout/' );
	await sinCarga( page );
	await page.locator( 'html.islabeya-js' ).waitFor( { state: 'attached' } );
	await expect( BTN( page, 'billing_state' ) ).toBeVisible( { timeout: 150000 } );
}

async function contactoValido( page, extranjero = false ) {
	await page.fill( '#billing_first_name', 'María' );
	await page.fill( '#billing_last_name', 'González' );
	await page.fill( '#billing_email', 'maria@example.com' );
	await page.fill( '#billing_phone', '55512345' );
	if ( extranjero ) {
		// Facturación fuera de Cuba: estado de WooCommerce y ciudad de texto.
		await page.selectOption( '#billing_country', 'ES' );
		await page.selectOption( '#billing_state', 'M' );
		await page.fill( '#billing_city', 'Madrid' );
	} else {
		await page.selectOption( '#billing_country', 'CU' );
		await page.selectOption( '#billing_state', 'La Habana' );
		await page.selectOption( '#billing_city', 'Plaza de la Revolución' );
	}
	await page.fill( '#billing_address_1', 'Calle 1 #2 entre 3 y 4' );
}

async function entregaValida( page ) {
	await page.selectOption( '#shipping_state', 'Villa Clara' );
	await sinCarga( page );
	const municipio = await page.locator( '#shipping_city option' ).evaluateAll( ( os ) => os.map( ( o ) => o.value ).filter( Boolean )[ 0 ] );
	await page.selectOption( '#shipping_city', municipio );
	await page.fill( '#shipping_address_1', 'Calle 5 #6' );
	await page.fill( '#shipping_house_number', '12' );
	await page.fill( '#shipping_first_name', 'Pedro' );
	await page.fill( '#shipping_last_name', 'Pérez' );
	await page.fill( '#shipping_phone', '55598765' );
	await page.fill( '#shipping_identity_card', '90010112345' );
}

const creados = [];
test.afterAll( () => {
	for ( const id of creados ) {
		try {
			wp( 'eval', `$o = wc_get_order( ${ id } ); if ( $o ) { $o->delete( true ); }` );
		} catch ( e ) { /* ya borrado */ }
	}
} );

test.describe( 'checkout como invitado', () => {
	test.describe.configure( { timeout: 600000 } );
	let ctx;
	let page;

	test.beforeAll( async ( { browser } ) => {
		test.setTimeout( 600000 ); // el checkout frío del sitio local tarda minutos
		const { viewport, isMobile, hasTouch } = test.info().project.use;
		ctx = await browser.newContext( { viewport, isMobile, hasTouch } );
		page = await ctx.newPage();
		page.on( 'framenavigated', ( f ) => f === page.mainFrame() && console.log( 'NAV', f.url() ) );
		page.on( 'pageerror', ( e ) => console.log( 'PAGEERROR', e.message.slice( 0, 200 ) ) );
		await abrirConCarrito( page );
		// El aviso para visitantes (fijo) no debe interceptar los clics de las pruebas.
		await page.addStyleTag( { content: '.islabeya-tip { display: none !important; }' } );
	} );
	test.afterAll( async () => {
		await ctx?.close();
	} );
	test.beforeEach( async () => {
		await page.keyboard.press( 'Escape' ); // sin listas abiertas de un test anterior
	} );
	test.afterEach( async ( {}, info ) => {
		if ( info.status !== info.expectedStatus ) {
			await page.screenshot( { path: info.outputPath( 'fallo.png' ), fullPage: true } ).catch( () => {} );
		}
	} );

	test( 'invitado: nada autocompletado salvo el país por defecto, y barra de pasos con el paso 1 actual', async () => {
		for ( const id of [ 'billing_first_name', 'billing_email', 'billing_phone', 'billing_address_1' ] ) {
			await expect( page.locator( `#${ id }` ) ).toHaveValue( '' );
		}
		await expect( page.locator( '#billing_state' ) ).toHaveValue( '' );
		await expect( page.locator( '#billing_city' ) ).toHaveValue( '' );
		const barra = page.locator( '.islabeya-checkout-stepper__link' );
		await expect( barra ).toHaveCount( 3 );
		await expect( barra.nth( 0 ) ).toHaveAttribute( 'aria-current', 'step' );
		await expect( barra.nth( 1 ) ).toHaveAttribute( 'aria-disabled', 'true' );
		await expect( barra.nth( 2 ) ).toHaveAttribute( 'aria-disabled', 'true' );
	} );

	test( 'columna «Tu pedido»: sticky a 1440 y sin pegarse por debajo de 1024', async () => {
		const ancho = page.viewportSize().width;
		test.skip( ancho < 1024, 'el sticky solo existe en escritorio' );
		await page.setViewportSize( { width: 1440, height: 900 } );
		const columna = page.locator( '.islabeya-checkout-products' );
		await expect( columna ).toHaveCSS( 'position', 'sticky' );
		await page.evaluate( () => window.scrollTo( 0, 500 ) );
		const arriba = await columna.evaluate( ( e ) => e.getBoundingClientRect().top );
		expect( arriba ).toBeGreaterThan( 0 );
		expect( arriba ).toBeLessThan( 220 ); // pegada bajo la cabecera, sin salirse por arriba
		await page.evaluate( () => window.scrollTo( 0, 0 ) );
		await page.setViewportSize( { width: 1000, height: 900 } );
		await expect( columna ).not.toHaveCSS( 'position', 'sticky' );
		await page.evaluate( () => window.scrollTo( 0, 500 ) );
		expect( await columna.evaluate( ( e ) => e.getBoundingClientRect().top ) ).toBeLessThan( 0 );
		await page.evaluate( () => window.scrollTo( 0, 0 ) );
		await page.setViewportSize( { width: ancho, height: 900 } );
	} );

	test( 'resumen: sin fila de envío de WooCommerce y con la nota de identificación en cada línea', async () => {
		if ( ! ( await page.locator( '.islabeya-checkout-products__details' ).evaluate( ( d ) => d.open ) ) ) {
			await page.locator( '.islabeya-checkout-products__summary' ).click();
		}
		const resumen = page.locator( '#order_review' );
		await expect( resumen ).not.toContainText( /Envío/i );
		await expect( resumen ).not.toContainText( 'Gratis' );
		await expect( page.locator( '.woocommerce-shipping-totals, tr.shipping, .shipping-method, .woocommerce-shipping-methods' ) ).toHaveCount( 0 );
		await expect( page.locator( '.islabeya-review-table__label' ) ).toHaveText( [ /^Productos \(4\)$/, /^Total$/ ] );
		const linea = ( n ) => page.locator( '.islabeya-checkout-products__item' ).nth( n );
		await expect( page.locator( '.islabeya-checkout-products__item' ) ).toHaveCount( 3 );
		for ( const n of [ 0, 1, 2 ] ) {
			await expect( linea( n ).locator( '.islabeya-checkout-products__id' ) ).toContainText( 'Presentar identificación y comprobante de compra' );
		}
		// Cada producto conserva su propio tipo de envío bajo el vendedor (única fuente de la entrega) y el total no cambia.
		await expect( linea( 0 ).locator( '.islabeya-forma--domicilio' ) ).toHaveText( 'Te lo llevamos a casa' );
		await expect( linea( 0 ).locator( '.islabeya-entrega__dato' ) ).toContainText( 'Envío gratis a domicilio' );
		await expect( linea( 1 ).locator( '.islabeya-forma--recogida' ) ).toHaveText( 'Lo recoges tú' );
		const subtotal = ( await page.locator( '.islabeya-review-table__fila' ).first().locator( '.islabeya-review-table__valor' ).innerText() ).replace( /\s+/g, ' ' ).trim();
		await expect( page.locator( '.islabeya-review-table__fila--total .islabeya-review-table__valor' ) ).toContainText( subtotal );
	} );

	test( 'selector con teclado: abrir, filtrar, flechas, Inicio/Fin, Intro, Escape y foco', async () => {
		const boton = BTN( page, 'billing_state' );
		const buscar = BUSCAR( page, 'billing_state' );
		await expect( boton ).toHaveAttribute( 'role', 'combobox' );
		await expect( boton ).toHaveAttribute( 'aria-haspopup', 'listbox' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( boton ).toHaveAccessibleName( /Provincia/ );
		await boton.focus();
		// Intro abre; el foco pasa al cuadro «Buscar…» con la lista asociada.
		await page.keyboard.press( 'Enter' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( buscar ).toBeFocused();
		await expect( buscar ).toHaveAttribute( 'placeholder', 'Buscar…' );
		await expect( buscar ).toHaveAttribute( 'aria-controls', 'billing_state-list' );
		await expect( page.locator( '#billing_state-list' ) ).toHaveAttribute( 'role', 'listbox' );
		await expect( OPCIONES( page, 'billing_state' ) ).toHaveCount( 15 );
		await axeLimpio( page, '#billing_state_field' );
		// Escribir filtra (sin tildes ni mayúsculas) y avisa a lectores.
		await page.keyboard.type( 'vIlLa' );
		await expect( OPCIONES( page, 'billing_state' ) ).toHaveText( [ /Villa Clara/ ] );
		await expect( buscar ).toHaveAttribute( 'aria-activedescendant', /billing_state-o\d+/ );
		await page.keyboard.press( 'Control+A' );
		await page.keyboard.type( 'zzz' );
		await expect( OPCIONES( page, 'billing_state' ) ).toHaveCount( 0 );
		await expect( page.locator( '#billing_state-pop .islabeya-select__status' ) ).toHaveText( 'Sin resultados' );
		await page.keyboard.press( 'Control+A' );
		await page.keyboard.press( 'Backspace' );
		await expect( OPCIONES( page, 'billing_state' ) ).toHaveCount( 15 );
		// Flechas, Inicio y Fin (con el cuadro vacío) mueven el elemento activo.
		const primera = await OPCIONES( page, 'billing_state' ).first().innerText();
		const ultima = await OPCIONES( page, 'billing_state' ).last().innerText();
		await page.keyboard.press( 'End' );
		await expect( ACTIVA( page, 'billing_state' ) ).toHaveText( ultima );
		await page.keyboard.press( 'ArrowUp' );
		await expect( ACTIVA( page, 'billing_state' ) ).not.toHaveText( ultima );
		await page.keyboard.press( 'Home' );
		await expect( ACTIVA( page, 'billing_state' ) ).toHaveText( primera );
		await page.keyboard.press( 'ArrowDown' );
		const segunda = await ACTIVA( page, 'billing_state' ).innerText();
		// Escape cierra sin elegir y devuelve el foco al disparador.
		await page.keyboard.press( 'Escape' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( boton ).toBeFocused();
		await expect( page.locator( '#billing_state' ) ).toHaveValue( '' );
		// Flecha abajo abre; Intro elige y dispara «change» en el select real.
		const cambio = page.evaluate( () => new Promise( ( resolver ) => document.getElementById( 'billing_state' ).addEventListener( 'change', () => resolver( document.getElementById( 'billing_state' ).value ), { once: true } ) ) );
		await page.keyboard.press( 'ArrowDown' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'true' );
		await page.keyboard.press( 'ArrowDown' );
		await page.keyboard.press( 'Enter' );
		expect( await cambio ).toBe( segunda );
		await expect( boton ).toBeFocused();
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( boton ).toContainText( await page.locator( '#billing_state' ).inputValue() );
		// Espacio abre, una letra en el disparador abre y filtra, Tab cierra.
		await page.keyboard.press( 'Space' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'true' );
		await page.keyboard.press( 'Escape' );
		await page.keyboard.type( 'h' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( buscar ).toHaveValue( 'h' );
		await page.keyboard.press( 'Tab' );
		await expect( boton ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( boton ).not.toBeFocused();
		// Objetivo táctil: opciones de al menos 44 px.
		await boton.click();
		const alto = await OPCIONES( page, 'billing_state' ).first().evaluate( ( e ) => e.getBoundingClientRect().height );
		expect( alto ).toBeGreaterThanOrEqual( 44 );
		expect( ( await boton.boundingBox() ).height ).toBeGreaterThanOrEqual( 44 );
		await page.keyboard.press( 'Escape' );
		await page.selectOption( '#billing_state', '' );
	} );

	test( 'municipio bloqueado hasta elegir provincia y solo lista los de esa provincia', async () => {
		const ciudad = BTN( page, 'billing_city' );
		await expect( page.locator( '#billing_state' ) ).toHaveValue( '' );
		await expect( ciudad ).toBeDisabled();
		await expect( ciudad ).toContainText( 'Primero selecciona provincia' );
		await expect( page.locator( '#billing_city' ) ).toBeDisabled();
		await elegir( page, 'billing_state', 'La Habana' );
		await expect( ciudad ).toBeEnabled();
		await ciudad.click();
		const habana = await OPCIONES( page, 'billing_city' ).allInnerTexts();
		expect( habana.length ).toBeGreaterThan( 5 );
		expect( habana ).toContain( 'Plaza de la Revolución' );
		expect( habana ).not.toContain( 'Camajuaní' ); // municipio de Villa Clara
		await BUSCAR( page, 'billing_city' ).fill( 'plaza' );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#billing_city' ) ).toHaveValue( 'Plaza de la Revolución' );
		// Cambiar de provincia limpia el municipio y lista los nuevos.
		await elegir( page, 'billing_state', 'Villa Clara' );
		await expect( page.locator( '#billing_city' ) ).toHaveValue( '' );
		await expect( ciudad ).toContainText( 'Selecciona un municipio' );
		await ciudad.click();
		const clara = await OPCIONES( page, 'billing_city' ).allInnerTexts();
		expect( clara ).toContain( 'Camajuaní' );
		expect( clara ).not.toContain( 'Plaza de la Revolución' );
		await page.keyboard.press( 'Escape' );
		// Sin provincia vuelve a bloquearse.
		await page.selectOption( '#billing_state', '' );
		await expect( ciudad ).toBeDisabled();
		await expect( ciudad ).toContainText( 'Primero selecciona provincia' );
	} );

	test( 'país del paso 1: lista completa; CU → ES → US → CU con estados, ciudad de texto y sin provincia', async () => {
		const pais = page.locator( '#billing_country' );
		expect( await pais.evaluate( ( e ) => e.options.length ) ).toBeGreaterThan( 240 );
		const codigos = await pais.evaluate( ( e ) => [ ...e.options ].map( ( o ) => o.value ) );
		for ( const codigo of [ 'CU', 'ES', 'US', 'MX', 'FR' ] ) {
			expect( codigos ).toContain( codigo );
		}
		await expect( pais ).toHaveValue( 'CU' );
		await expect( BTN( page, 'billing_country' ) ).toContainText( 'Cuba' );
		// Del municipio solo se envía UN control (el activo): ninguno mientras el select está bloqueado sin provincia.
		const enviados = () => page.evaluate( () => new FormData( document.querySelector( 'form.checkout' ) ).getAll( 'billing_city' ).length );
		expect( await enviados() ).toBe( 0 );
		await elegir( page, 'billing_state', 'Camagüey' );

		// España: estados de WooCommerce, ciudad como texto con la etiqueta «Ciudad».
		await elegir( page, 'billing_country', 'espana' );
		await expect( pais ).toHaveValue( 'ES' );
		await expect( page.locator( '#billing_state_field' ) ).toBeVisible();
		await expect( page.locator( '#billing_state' ) ).toHaveValue( '' ); // Camagüey no es de España
		await BTN( page, 'billing_state' ).click();
		const estadosES = await OPCIONES( page, 'billing_state' ).allInnerTexts();
		expect( estadosES.length ).toBeGreaterThan( 40 );
		expect( estadosES ).toContain( 'Madrid' );
		expect( estadosES ).not.toContain( 'Camagüey' );
		await BUSCAR( page, 'billing_state' ).fill( 'madrid' );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#billing_state' ) ).toHaveValue( 'M' );
		await expect( page.locator( '#billing_city' ) ).toHaveJSProperty( 'tagName', 'INPUT' );
		await expect( page.locator( '#billing_city' ) ).toBeVisible();
		await expect( page.locator( '#billing_city_field label' ) ).toContainText( 'Ciudad' );
		await expect( page.locator( '#billing_city_alt' ) ).toBeDisabled();
		await expect( page.locator( '#billing_city_alt' ) ).toBeHidden();
		await expect( BTN( page, 'billing_city_alt' ) ).toBeHidden();
		await page.fill( '#billing_city', 'Madrid' );
		expect( await enviados() ).toBe( 1 );

		// Estados Unidos: otra lista; se conserva «Madrid» como ciudad escrita pero la provincia se limpia.
		await page.selectOption( '#billing_country', 'US' );
		await expect( pais ).toHaveValue( 'US' );
		await expect( page.locator( '#billing_state' ) ).toHaveValue( '' );
		await BTN( page, 'billing_state' ).click();
		const estadosUS = await OPCIONES( page, 'billing_state' ).allInnerTexts();
		expect( estadosUS ).toContain( 'Florida' );
		expect( estadosUS ).not.toContain( 'Madrid' );
		await page.keyboard.press( 'Escape' );
		await expect( page.locator( '#billing_city' ) ).toHaveJSProperty( 'tagName', 'INPUT' );

		// Un país sin estados en WooCommerce: la provincia no aplica y se oculta.
		await page.selectOption( '#billing_country', 'AD' );
		await expect( page.locator( '#billing_state_field' ) ).toBeHidden();
		await expect( page.locator( '#billing_state' ) ).toBeDisabled();
		await expect( page.locator( '#billing_city' ) ).toBeVisible();

		// De vuelta a Cuba: 15 provincias, municipio bloqueado y con su etiqueta.
		await elegir( page, 'billing_country', 'cuba' );
		await expect( pais ).toHaveValue( 'CU' );
		await expect( page.locator( '#billing_state_field' ) ).toBeVisible();
		await BTN( page, 'billing_state' ).click();
		await expect( OPCIONES( page, 'billing_state' ) ).toHaveCount( 15 );
		await page.keyboard.press( 'Escape' );
		await expect( BTN( page, 'billing_city' ) ).toBeVisible();
		await expect( BTN( page, 'billing_city' ) ).toBeDisabled();
		await expect( page.locator( '#billing_city_field label' ) ).toContainText( 'Municipio' );
		await expect( page.locator( '#billing_city' ) ).toHaveJSProperty( 'tagName', 'SELECT' );
		await expect( page.locator( '#billing_city_alt' ) ).toHaveJSProperty( 'tagName', 'INPUT' );
		expect( await enviados() ).toBe( 0 );
		// Y la provincia/municipio elegidos en Cuba siguen funcionando tras el ciclo.
		await elegir( page, 'billing_state', 'Holguín' );
		await expect( BTN( page, 'billing_city' ) ).toBeEnabled();
		await page.selectOption( '#billing_state', '' );
		await page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 150000 } );
	} );

	test( 'validación en vivo al salir del campo, con mensaje asociado y mensajes específicos', async () => {
		const nombre = page.locator( '#billing_first_name' );
		await nombre.click();
		await page.locator( '#billing_last_name' ).click();
		await expect( page.locator( '#billing_first_name-error' ) ).toHaveText( /Completa el campo «Nombre»/ );
		await expect( nombre ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( nombre ).toHaveAttribute( 'aria-describedby', /billing_first_name-error/ );
		await nombre.fill( 'María' );
		await expect( page.locator( '#billing_first_name-error' ) ).toHaveCount( 0 );
		await expect( nombre ).not.toHaveAttribute( 'aria-invalid', 'true' );

		await page.fill( '#billing_email', 'ana@' );
		await page.locator( '#billing_phone' ).click();
		await expect( page.locator( '#billing_email-error' ) ).toHaveText( /correo electrónico válido/ );
		await page.fill( '#billing_email', 'ana@example.com' );
		await expect( page.locator( '#billing_email-error' ) ).toHaveCount( 0 );

		// Provincia: Tab fuera del disparador sin elegir.
		await BTN( page, 'billing_state' ).focus();
		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '#billing_state-error' ) ).toHaveText( /Selecciona la provincia/ );
		await expect( BTN( page, 'billing_state' ) ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( BTN( page, 'billing_state' ) ).toHaveAttribute( 'aria-describedby', /billing_state-error/ );
		await elegir( page, 'billing_state', 'La Habana' );
		await expect( page.locator( '#billing_state-error' ) ).toHaveCount( 0 );
		await expect( BTN( page, 'billing_state' ) ).not.toHaveAttribute( 'aria-invalid', 'true' );
		// Municipio.
		await BTN( page, 'billing_city' ).focus();
		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '#billing_city-error' ) ).toHaveText( /Selecciona el municipio/ );
		await elegir( page, 'billing_city', 'plaza' );
		await expect( page.locator( '#billing_city-error' ) ).toHaveCount( 0 );
		// Ciudad de texto fuera de Cuba.
		await page.selectOption( '#billing_country', 'AD' );
		await page.fill( '#billing_city', '' );
		await page.locator( '#billing_city' ).click();
		await page.locator( '#billing_address_1' ).click();
		await expect( page.locator( '#billing_city-error' ) ).toHaveText( /Escribe la ciudad/ );
		await page.selectOption( '#billing_country', 'CU' );
		await elegir( page, 'billing_state', 'La Habana' );
		await elegir( page, 'billing_city', 'plaza' );
		await expect( page.locator( '.islabeya-field-error' ).filter( { hasText: 'Selecciona' } ) ).toHaveCount( 0 );
		// Sin botones deshabilitados por los errores: «Continuar» sigue activo.
		await expect( page.locator( `${ PASO( 1 ) } .islabeya-checkout-btn--next` ) ).toBeEnabled();
		await page.fill( '#billing_first_name', '' );
		await page.fill( '#billing_email', '' );
		await page.locator( '#billing_phone' ).click();
		await page.locator( '#billing_address_1' ).click();
		await page.evaluate( () => document.querySelectorAll( '.islabeya-field-error' ).forEach( ( e ) => e.remove() ) );
	} );

	test( 'cupón: se aplica y se quita con la × de la lista de cupones aplicados', async () => {
		const codigo = `islatest${ Date.now() % 100000 }`;
		wp( 'eval', `$c = new WC_Coupon(); $c->set_code( '${ codigo }' ); $c->set_discount_type( 'percent' ); $c->set_amount( 10 ); $c->save();` );
		try {
			if ( ! ( await page.locator( '.islabeya-checkout-products__details' ).evaluate( ( d ) => d.open ) ) ) {
				await page.locator( '.islabeya-checkout-products__summary' ).click();
			}
			const total = () => page.locator( '.islabeya-review-table__fila--total .islabeya-review-table__valor' ).innerText();
			const antes = await total();
			await page.locator( '.islabeya-checkout-coupon__toggle' ).click();
			await page.fill( '#islabeya-coupon-code', codigo );
			await page.locator( '.islabeya-coupon-btn' ).click();
			const chip = page.locator( '.islabeya-checkout-coupon__item' );
			await expect( chip ).toHaveCount( 1, { timeout: 150000 } );
			await expect( chip ).toContainText( codigo );
			await sinCarga( page );
			expect( await total() ).not.toBe( antes );
			await expect( page.locator( '.islabeya-review-table__fila.cart-discount' ) ).toHaveCount( 1 );
			await expect( page.locator( '.woocommerce-remove-coupon' ) ).toHaveCount( 0 ); // una sola forma de quitarlo
			const quitar = page.getByRole( 'link', { name: `Quitar el cupón ${ codigo }` } );
			await expect( quitar ).toBeVisible();
			expect( ( await quitar.boundingBox() ).height ).toBeGreaterThanOrEqual( 36 );
			await axeLimpio( page, '.islabeya-checkout-coupon' );
			await quitar.click();
			await expect( chip ).toHaveCount( 0, { timeout: 150000 } );
			await sinCarga( page );
			await expect( page.locator( '.islabeya-review-table__fila.cart-discount' ) ).toHaveCount( 0 );
			expect( await total() ).toBe( antes );
		} finally {
			try {
				wp( 'eval', `$id = wc_get_coupon_id_by_code( '${ codigo }' ); if ( $id ) { wp_delete_post( $id, true ); }` );
			} catch ( e ) { /* ya borrado */ }
		}
	} );

	test( 'axe: checkout con el paso 1 y la lista de provincias abierta', async () => {
		await page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 150000 } );
		// El aviso para visitantes (fijo, arriba a la derecha) puede quedar sobre la lista y falsea el contraste de lo que tapa.
		await page.addStyleTag( { content: '.islabeya-tip { display: none !important; }' } );
		await BTN( page, 'billing_country' ).click();
		await axeLimpio( page );
		await page.keyboard.press( 'Escape' );
		await BTN( page, 'billing_state' ).click();
		await axeLimpio( page );
		await page.keyboard.press( 'Escape' );
	} );

	test( 'pasos: la barra solo vuelve atrás; entrega con país fijo y municipio bloqueado; radios alineados', async () => {
		await contactoValido( page, true ); // facturación en España; la entrega sigue siendo Cuba
		await continuar( page, 1 );
		await activo( page, 2 );
		const barra = page.locator( '.islabeya-checkout-stepper__link' );
		await expect( barra.nth( 1 ) ).toHaveAttribute( 'aria-current', 'step' );
		await expect( barra.nth( 0 ) ).not.toHaveAttribute( 'aria-disabled', 'true' );
		await expect( barra.nth( 0 ) ).toHaveAccessibleName( /Volver al paso 1 Datos de contacto/ );
		await expect( barra.nth( 2 ) ).toHaveAttribute( 'aria-disabled', 'true' );
		// No salta hacia delante.
		await barra.nth( 2 ).evaluate( ( e ) => e.click() ); // clic directo: una cabecera fija podría tapar el punto del ratón
		await activo( page, 2 );
		// Entrega: país de entrega fijo (solo Cuba), visible y bloqueado; provincia y municipio con búsqueda.
		const fijo = page.locator( '#shipping_country' );
		expect( await fijo.evaluate( ( e ) => [ ...e.options ].map( ( o ) => o.value ) ) ).toEqual( [ 'CU' ] );
		await expect( fijo ).toHaveValue( 'CU' );
		await expect( BTN( page, 'shipping_country' ) ).toBeVisible();
		await expect( BTN( page, 'shipping_country' ) ).toContainText( 'Cuba' );
		await expect( BTN( page, 'shipping_country' ) ).toHaveAttribute( 'aria-disabled', 'true' );
		await BTN( page, 'shipping_country' ).evaluate( ( e ) => e.click() );
		await expect( BTN( page, 'shipping_country' ) ).toHaveAttribute( 'aria-expanded', 'false' );
		expect( await page.evaluate( () => new FormData( document.querySelector( 'form.checkout' ) ).get( 'shipping_country' ) ) ).toBe( 'CU' );
		await expect( BTN( page, 'shipping_city' ) ).toBeDisabled();
		await BTN( page, 'shipping_state' ).click();
		await expect( OPCIONES( page, 'shipping_state' ) ).toHaveCount( 15 );
		await page.keyboard.press( 'Escape' );
		await axeLimpio( page, PASO( 2 ) );
		// La barra devuelve al paso 1 y, con los datos intactos, se vuelve a avanzar.
		await barra.nth( 0 ).click();
		await activo( page, 1 );
		await expect( barra.nth( 0 ) ).toHaveAttribute( 'aria-current', 'step' );
		await expect( page.locator( '#billing_first_name' ) ).toHaveValue( 'María' );
		await continuar( page, 1 );
		await activo( page, 2 );
		await entregaValida( page );
		await sinCarga( page );
		await continuar( page, 2 );
		await activo( page, 3 );
		await sinCarga( page );
		await expect( barra.nth( 2 ) ).toHaveAttribute( 'aria-current', 'step' );
		// Radios de pago alineados con la primera línea de su etiqueta (≤ 2 px).
		const desfases = await page.evaluate( () => [ ...document.querySelectorAll( '.wc_payment_methods > li' ) ].map( ( li ) => {
			const radio = li.querySelector( 'input[type="radio"]' ).getBoundingClientRect();
			const etiqueta = li.querySelector( 'label' );
			const texto = document.createTreeWalker( etiqueta, NodeFilter.SHOW_TEXT, { acceptNode: ( n ) => ( n.textContent.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT ) } ).nextNode();
			const rango = document.createRange();
			rango.selectNodeContents( texto );
			const linea = rango.getClientRects()[ 0 ];
			return Math.abs( radio.top + radio.height / 2 - ( linea.top + linea.height / 2 ) );
		} ) );
		expect( desfases.length ).toBeGreaterThan( 0 );
		for ( const d of desfases ) {
			expect( d ).toBeLessThanOrEqual( 2 );
		}
		await axeLimpio( page, PASO( 3 ) );
	} );

	test( 'pedido completo como invitado (facturación en España, entrega en Cuba): carrito → checkout → confirmación', async () => {
		await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
		await page.locator( '#islabeya_ack_recogida' ).check(); // con recogida, la casilla es obligatoria (entrega v2)
		await page.locator( '#place_order' ).click();
		await expect( page ).toHaveURL( /order-received\/\d+/, { timeout: 180000 } );
		const id = page.url().match( /order-received\/(\d+)/ )[ 1 ];
		creados.push( id );
		await expect( page.locator( 'h1.islabeya-done__title' ) ).toContainText( 'Gracias por tu compra' );
		const datos = ultimo( wp( 'eval', `$o = wc_get_order( ${ id } ); echo implode( '|', array( $o->get_billing_country(), $o->get_billing_state(), $o->get_billing_city(), $o->get_shipping_country(), $o->get_shipping_state(), $o->get_shipping_city(), $o->get_total() ) );` ) ).split( '|' );
		expect( datos.slice( 0, 5 ) ).toEqual( [ 'ES', 'M', 'Madrid', 'CU', 'Villa Clara' ] );
		expect( datos[ 5 ] ).not.toBe( '' );
	} );
} );

test.describe( 'checkout con sesión: autocompletado y pedido completo', () => {
	test.describe.configure( { timeout: 600000 } );
	const sufijo = `${ Date.now() }${ Math.floor( Math.random() * 1000 ) }`;
	const CORREO = `ubicacion-${ sufijo }@example.test`;
	const CLAVE = 'Prueba123x';
	let usuario = '';

	test.beforeAll( () => {
		usuario = ultimo( wp( 'user', 'create', `ubicacion-${ sufijo }`, CORREO, '--role=customer', `--user_pass=${ CLAVE }`, '--first_name=Ana', '--last_name=Prueba', '--porcelain' ) );
		for ( const [ clave, valor ] of [
			[ 'shipping_country', 'CU' ], [ 'shipping_state', 'Villa Clara' ], [ 'shipping_city', 'Camajuaní' ], [ 'shipping_address_1', 'Calle Guardada 7' ],
		] ) {
			wp( 'user', 'meta', 'update', usuario, clave, valor );
		}
	} );
	test.afterAll( () => {
		try {
			wp( 'user', 'delete', usuario, '--yes' );
		} catch ( e ) { /* ya borrado */ }
	} );

	test( 'con sesión, provincia y municipio salen de la dirección guardada en Mi cuenta; el pedido se completa', async ( { page } ) => {
		await page.goto( '/mi-cuenta/' );
		await page.fill( 'input[name="username"]', CORREO );
		await page.fill( 'input[name="password"]', CLAVE );
		await page.locator( 'form button[type="submit"]' ).first().click();
		await page.waitForURL( ( u ) => ! u.pathname.startsWith( '/mi-cuenta' ), { timeout: 180000 } ).catch( () => {} );
		await abrirConCarrito( page );
		// Entrega: lo guardado en Mi cuenta. Facturación: lo mismo si no tiene dirección propia.
		await expect( page.locator( '#shipping_state' ) ).toHaveValue( 'Villa Clara' );
		await expect( page.locator( '#shipping_city' ) ).toHaveValue( 'Camajuaní' );
		await expect( page.locator( '#shipping_address_1' ) ).toHaveValue( 'Calle Guardada 7' );
		await expect( page.locator( '#billing_state' ) ).toHaveValue( 'Villa Clara' );
		await expect( page.locator( '#billing_city' ) ).toHaveValue( 'Camajuaní' );
		await expect( BTN( page, 'billing_city' ) ).toBeEnabled();
		await expect( BTN( page, 'billing_state' ) ).toContainText( 'Villa Clara' );
		await page.fill( '#billing_first_name', 'Ana' );
		await page.fill( '#billing_last_name', 'Prueba' );
		await page.fill( '#billing_email', CORREO );
		await page.fill( '#billing_phone', '55512345' );
		await page.fill( '#billing_address_1', 'Calle 1 #2' );
		await continuar( page, 1 );
		await activo( page, 2 );
		await expect( BTN( page, 'shipping_city' ) ).toContainText( 'Camajuaní' );
		await page.fill( '#shipping_house_number', '12' );
		await page.fill( '#shipping_first_name', 'Pedro' );
		await page.fill( '#shipping_last_name', 'Pérez' );
		await page.fill( '#shipping_phone', '55598765' );
		await page.fill( '#shipping_identity_card', '90010112345' );
		await sinCarga( page );
		await continuar( page, 2 );
		await activo( page, 3 );
		await sinCarga( page );
		await page.locator( 'label[for="payment_method_islabeya_test"]' ).click();
		await page.locator( '#islabeya_ack_recogida' ).check(); // con recogida, la casilla es obligatoria (entrega v2)
		await page.locator( '#place_order' ).click();
		await expect( page ).toHaveURL( /order-received\/\d+/, { timeout: 180000 } );
		const id = page.url().match( /order-received\/(\d+)/ )[ 1 ];
		creados.push( id );
		const datos = ultimo( wp( 'eval', `$o = wc_get_order( ${ id } ); echo implode( '|', array( $o->get_customer_id(), $o->get_shipping_state(), $o->get_shipping_city(), $o->get_billing_state() ) );` ) ).split( '|' );
		expect( datos ).toEqual( [ usuario, 'Villa Clara', 'Camajuaní', 'Villa Clara' ] );
	} );

	test( 'Mi cuenta → Dirección: provincia y municipio con el mismo componente; municipio bloqueado hasta la provincia', async ( { page } ) => {
		await page.goto( '/mi-cuenta/' );
		await page.fill( 'input[name="username"]', CORREO );
		await page.fill( 'input[name="password"]', CLAVE );
		await page.locator( 'form button[type="submit"]' ).first().click();
		await page.waitForURL( ( u ) => ! u.pathname.startsWith( '/mi-cuenta' ), { timeout: 180000 } ).catch( () => {} );
		await page.goto( '/mi-cuenta/edit-address/' );
		await expect( BTN( page, 'acct_shipping_state' ) ).toHaveAttribute( 'role', 'combobox' );
		await expect( BTN( page, 'acct_shipping_state' ) ).toContainText( 'Villa Clara' );
		await expect( BTN( page, 'acct_shipping_city' ) ).toContainText( 'Camajuaní' );
		await page.selectOption( '#acct_shipping_state', '' );
		await expect( BTN( page, 'acct_shipping_city' ) ).toBeDisabled();
		await expect( BTN( page, 'acct_shipping_city' ) ).toContainText( 'Primero selecciona provincia' );
		await BTN( page, 'acct_shipping_state' ).focus();
		await page.keyboard.press( 'Enter' );
		await page.keyboard.type( 'matan' );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#acct_shipping_state' ) ).toHaveValue( 'Matanzas' );
		await expect( BTN( page, 'acct_shipping_city' ) ).toBeEnabled();
		await BTN( page, 'acct_shipping_city' ).click();
		const municipios = await OPCIONES( page, 'acct_shipping_city' ).allInnerTexts();
		expect( municipios.length ).toBeGreaterThan( 5 );
		expect( municipios ).not.toContain( 'Camajuaní' );
		await axeLimpio( page, '.islabeya-acct__form' );
		await page.keyboard.press( 'Escape' );
		if ( CAPTURAS ) {
			mkdirSync( CAPTURAS, { recursive: true } );
			await BTN( page, 'acct_shipping_state' ).click();
			await page.screenshot( { path: `${ CAPTURAS }/cuenta-direccion-${ page.viewportSize().width }.png`, fullPage: true } );
		}
	} );
} );

test.describe( 'registro de vendedor', () => {
	test.describe.configure( { timeout: 400000 } );

	test( 'el prefijo telefónico es el mismo componente: teclado, búsqueda y axe', async ( { page } ) => {
		await page.goto( '/registro/?tipo=vendedor' );
		const boton = BTN( page, 'reg_phone_country' );
		await expect( boton ).toBeVisible();
		await expect( boton ).toHaveAttribute( 'role', 'combobox' );
		await expect( page.locator( '.islabeya-select--prefix' ) ).toHaveCount( 1 );
		await expect( page.locator( 'script[src*="phone-prefix"], link[href*="phone-prefix"]' ) ).toHaveCount( 0 );
		await boton.focus();
		await page.keyboard.press( 'ArrowDown' );
		await expect( BUSCAR( page, 'reg_phone_country' ) ).toBeFocused();
		await page.keyboard.type( 'colombia' );
		await expect( OPCIONES( page, 'reg_phone_country' ) ).toHaveCount( 1 );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#reg_phone_country' ) ).toHaveValue( 'CO' );
		await expect( boton ).toContainText( '+57' );
		await boton.click();
		await axeLimpio( page, 'form.islabeya-auth__card' );
		if ( CAPTURAS ) {
			mkdirSync( CAPTURAS, { recursive: true } );
			await page.screenshot( { path: `${ CAPTURAS }/registro-vendedor-${ page.viewportSize().width }.png`, fullPage: true } );
		}
	} );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'el select nativo es usable: país, provincia y municipios agrupados', async ( { page } ) => {
		test.setTimeout( 400000 );
		await abrirConCarritoSinJs( page );
		await expect( page.locator( '#billing_country' ) ).toHaveJSProperty( 'tagName', 'SELECT' );
		await expect( page.locator( '#billing_state' ) ).toBeVisible();
		await expect( page.locator( '#billing_city' ) ).toBeEnabled();
		expect( await page.locator( '#billing_city optgroup' ).count() ).toBeGreaterThan( 10 );
		await expect( page.locator( '.islabeya-select__btn' ) ).toHaveCount( 0 );
		await expect( page.locator( '#shipping_country' ) ).toHaveValue( 'CU' );
	} );
} );

async function abrirConCarritoSinJs( page ) {
	for ( const [ producto, cantidad ] of CON_ENVIO ) {
		await page.goto( `/?add-to-cart=${ producto }&quantity=${ cantidad }` );
	}
	await page.goto( '/checkout/' );
}
