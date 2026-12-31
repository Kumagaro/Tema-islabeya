/**
 * Ficha de un producto de una sola unidad: con él en el carrito quedan solo "Ir al carrito" y "Eliminar", también en
 * la barra de móvil. Marca "vendido individualmente" en la moto y el casco de la REF y lo deshace al acabar.
 */
import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const CAPTURAS = process.env.CAPTURAS;
const SIMPLE = '/product/moto-torvan-raptor-180cc-fibra-de-carbono/';
const VARIABLE = '/product/casco-torvan-de-prueba/';

const unaUnidad = ( si ) => execFileSync( PHP, [ WPCLI, `--path=${ SITIO }`, 'eval',
	`foreach ( array( 39, 180 ) as $id ) { $p = wc_get_product( $id ); $p->set_sold_individually( ${ si } ); $p->save(); }` ], { stdio: 'ignore' } );

test.beforeAll( () => unaUnidad( 'true' ) );
test.afterAll( () => unaUnidad( 'false' ) );

const acciones = ( page ) => page.locator( '.islabeya-buy__actions' );
const comprar = ( page ) => acciones( page ).getByRole( 'button', { name: 'Comprar ahora' } );
const anadir = ( page ) => acciones( page ).getByRole( 'button', { name: 'Añadir al carrito' } );
const ir = ( page ) => acciones( page ).getByRole( 'link', { name: 'Ir al carrito' } );
const eliminar = ( page ) => acciones( page ).getByRole( 'link', { name: 'Eliminar' } );

async function estado( page, dentro ) {
	await expect( comprar( page ) ).toBeVisible( { visible: ! dentro } );
	await expect( anadir( page ) ).toBeVisible( { visible: ! dentro } );
	await expect( ir( page ) ).toBeVisible( { visible: dentro } );
	await expect( eliminar( page ) ).toBeVisible( { visible: dentro } );
}

async function anadirYEsperar( page ) {
	await anadir( page ).click();
	await expect( ir( page ) ).toBeVisible( { timeout: 120000 } );
	await expect( page.locator( '#islabeya-cart-ids[data-keys*=":"]' ) ).toBeAttached( { timeout: 120000 } ); // fragmentos
}

async function captura( page, nombre ) {
	if ( CAPTURAS ) {
		await page.screenshot( { path: `${ CAPTURAS }/${ nombre }.png` } );
	}
}

for ( const ancho of [ 320, 390, 768, 1440 ] ) {
	test( `${ ancho } px: añadir, eliminar en la ficha y desde el cajón`, async ( { page } ) => {
		await page.setViewportSize( { width: ancho, height: 800 } );
		await page.goto( SIMPLE );
		await estado( page, false );
		await anadirYEsperar( page );
		await estado( page, true );
		await acciones( page ).scrollIntoViewIfNeeded();
		await captura( page, `ficha-${ ancho }` );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth ) ).toBeLessThanOrEqual( 0 );

		if ( ancho < 700 ) {
			await page.locator( '.islabeya-pdetails' ).evaluate( ( el ) => el.scrollIntoView() );
			const barra = page.locator( '[data-islabeya-buybar]' );
			await expect( barra.getByRole( 'link', { name: 'Ir al carrito' } ) ).toBeVisible();
			await expect( barra.getByRole( 'button', { name: 'Comprar' } ) ).toBeHidden();
			await captura( page, `barra-${ ancho }` );
			await barra.getByRole( 'link', { name: 'Eliminar del carrito' } ).click();
			await expect( barra.getByRole( 'button', { name: 'Comprar' } ) ).toBeVisible( { timeout: 60000 } );
			await captura( page, `barra-sin-${ ancho }` );
			await estado( page, false );
			await anadirYEsperar( page );
		}

		// En la ficha, sin recargar y con aviso del tema.
		await page.evaluate( () => ( window.sinRecarga = true ) );
		await eliminar( page ).click();
		await estado( page, false );
		await expect( page.locator( '.islabeya-toast' ) ).toContainText( 'Quitado del carrito' );
		expect( await page.evaluate( () => window.sinRecarga ) ).toBe( true );
		await expect( page.locator( '.woocommerce-message:visible' ) ).toHaveCount( 0 );

		// Desde el cajón.
		await anadirYEsperar( page );
		await ir( page ).click();
		const cajon = page.locator( '#islabeya-cart' );
		await cajon.locator( '.islabeya-cart__del' ).click();
		await page.locator( '#islabeya-cart-remove-dialog' ).getByRole( 'button', { name: 'Eliminar' } ).click();
		await expect( cajon.locator( '.islabeya-cart__item' ) ).toHaveCount( 0, { timeout: 60000 } );
		await page.keyboard.press( 'Escape' );
		await estado( page, false );
	} );
}

test( 'variable: el estado sigue a la variación elegida', async ( { page } ) => {
	await page.goto( VARIABLE );
	const elegir = ( n ) => page.locator( 'form.variations_form select' ).evaluateAll( ( selects, i ) => selects.forEach( ( s ) => window.jQuery( s ).val( s.options[ i ]?.value || s.options[ 1 ].value ).trigger( 'change' ) ), n );
	await elegir( 1 );
	await estado( page, false );
	await anadirYEsperar( page ).catch( async () => {
		await elegir( 1 ); // Tras recargar puede no volver la selección.
	} );
	await elegir( 1 );
	await estado( page, true );
	await elegir( 2 );
	await estado( page, false );
	await elegir( 1 );
	await estado( page, true );
	await eliminar( page ).click();
	await estado( page, false );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );
	test( '"Ir al carrito" y "Eliminar" son enlaces', async ( { page } ) => {
		await page.goto( SIMPLE );
		await anadir( page ).click();
		await page.goto( SIMPLE );
		await estado( page, true );
		await expect( ir( page ) ).toHaveAttribute( 'href', /\/(cart|carrito)\/$/ );
		await expect( eliminar( page ) ).toHaveAttribute( 'href', /remove_item=/ );
		await eliminar( page ).click();
		await page.goto( SIMPLE );
		await estado( page, false );
	} );
} );
