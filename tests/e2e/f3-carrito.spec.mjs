/**
 * F3: carrito lateral (T042). Contrato islabeya_cart_update con sus 3 errores (P-069), cajón con foco atrapado,
 * Escape y devolución del foco (P-071), cantidades y eliminación con confirmación (RF-222), papelera de la
 * tarjeta (ACLARAR-123), axe, y nada del carrito en el HTML cacheable (P-073).
 *
 * @see RF-215, RF-222, DT-08
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const CATEGORIA = '/tienda/'; // listado con tarjetas (la categoría «transporte» no existe en la REF local)
const ajax = ( request, data ) => request.post( '/wp-admin/admin-ajax.php', { form: { action: 'islabeya_cart_update', ...data } } );

async function abrir( page, url ) {
	await page.goto( url );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
	const aviso = page.getByRole( 'button', { name: 'Cerrar aviso' } );
	if ( await aviso.isVisible() ) {
		await aviso.click();
	}
}

async function añadirPrimero( page ) {
	// Primera tarjeta comprable (las piezas de consulta/Sako no llevan botón de añadir); se marca para no perderla al cambiar su estado.
	await page.locator( '.islabeya-pcard:has(.add_to_cart_button)' ).first().evaluate( ( el ) => el.setAttribute( 'data-t-card', '1' ) );
	const tarjeta = page.locator( '[data-t-card]' );
	await tarjeta.locator( '.add_to_cart_button' ).click();
	await expect( tarjeta.locator( '.islabeya-pcard__incart' ) ).toBeVisible();
	return tarjeta;
}

async function abrirCajon( page, isMobile ) {
	if ( isMobile ) {
		await page.getByRole( 'button', { name: 'Abrir menú' } ).click();
		await page.locator( '.islabeya-drawer__row[data-islabeya-cart-open]' ).click();
	} else {
		await page.locator( 'a.islabeya-hcart' ).click();
	}
	const cajon = page.getByRole( 'dialog', { name: 'Carrito' } );
	await expect( cajon ).toBeVisible();
	return cajon;
}

test( 'P-069: el contrato responde con sus 3 errores', async ( { request } ) => {
	const sinNonce = await ajax( request, { nonce: 'x', cart_item_key: 'a'.repeat( 32 ), quantity: '1' } );
	expect( sinNonce.status() ).toBe( 403 );
	expect( ( await sinNonce.json() ).data.message ).toBe( 'La página caducó. Recárgala e inténtalo de nuevo.' );

	const frag = await ( await request.get( '/?wc-ajax=get_refreshed_fragments' ) ).json();
	const nonce = /data-nonce="([a-f0-9]+)"/.exec( frag.fragments[ 'div.islabeya-cart__body' ] )[ 1 ];
	const mala = await ajax( request, { nonce, cart_item_key: 'no-es-clave', quantity: '1' } );
	expect( mala.status() ).toBe( 400 );
	const noEsta = await ajax( request, { nonce, cart_item_key: 'b'.repeat( 32 ), quantity: '1' } );
	expect( noEsta.status() ).toBe( 404 );
	expect( ( await noEsta.json() ).data.message ).toBe( 'Ese producto ya no está en tu carrito.' );
} );

test( 'P-071 y RF-222: cajón accesible, cantidades y eliminación con confirmación', async ( { page, isMobile } ) => {
	await abrir( page, CATEGORIA );
	await añadirPrimero( page );
	const cajon = await abrirCajon( page, isMobile );
	await expect( cajon.locator( '.islabeya-cart__title' ) ).toHaveText( 'Tu carrito (1)' );
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '#islabeya-cart' ).analyze();
	expect( violations.map( ( v ) => v.id ) ).toEqual( [] );

	await cajon.getByRole( 'button', { name: 'Añadir una unidad' } ).click();
	await expect( cajon.locator( '.islabeya-cart__title' ) ).toHaveText( 'Tu carrito (2)' );
	await cajon.getByRole( 'button', { name: 'Quitar una unidad' } ).click();
	await expect( cajon.locator( '.islabeya-cart__title' ) ).toHaveText( 'Tu carrito (1)' );

	await cajon.getByRole( 'button', { name: /^Eliminar .* del carrito$/ } ).click();
	const confirmar = page.getByRole( 'alertdialog' );
	await expect( confirmar ).toContainText( '¿Estás seguro de que quieres eliminar el producto del carrito?' );
	await confirmar.getByRole( 'button', { name: 'Eliminar' } ).click();
	await expect( cajon ).toContainText( 'Tu carrito está vacío' );
	await expect( page.locator( '#islabeya-toast-region' ) ).toContainText( 'Producto eliminado del carrito' );

	await page.keyboard.press( 'Escape' );
	await expect( cajon ).toBeHidden();
} );

test( 'ACLARAR-123: la papelera de la tarjeta quita el producto', async ( { page } ) => {
	await abrir( page, CATEGORIA );
	const tarjeta = await añadirPrimero( page );
	await tarjeta.locator( '.islabeya-pcard__del' ).click();
	await expect( tarjeta.locator( '.islabeya-pcard__incart' ) ).toBeHidden();
	await expect( tarjeta.locator( '.add_to_cart_button' ) ).toBeVisible();
	await expect( tarjeta.locator( '.add_to_cart_button' ) ).toBeFocused();
} );

test( 'P-073: el HTML de la página no lleva datos del carrito', async ( { page, request } ) => {
	await abrir( page, CATEGORIA );
	await añadirPrimero( page );
	// El HTML servido (cacheable) se pide con las mismas cookies: el cajón y el nonce llegan vacíos.
	const html = await ( await page.request.get( CATEGORIA ) ).text();
	expect( html ).toContain( '<div class="islabeya-cart__body" data-nonce=""></div>' );
	expect( html ).toContain( 'data-ids="[]"' );
	await request.dispose();
} );

test( 'ficha: "Ir al carrito" y papelera sin depender del HTML cacheado', async ( { page } ) => {
	await abrir( page, CATEGORIA );
	await abrir( page, await page.locator( '.islabeya-pcard:has(.add_to_cart_button) .islabeya-pcard__link' ).first().getAttribute( 'href' ) );
	const compra = page.locator( 'form.islabeya-buy' );
	const añadir = compra.getByRole( 'button', { name: 'Añadir al carrito' } );
	await añadir.click();
	await page.waitForLoadState( 'load' );
	const ir = page.locator( 'form.islabeya-buy' ).getByRole( 'link', { name: 'Ir al carrito' } );
	await expect( ir ).toBeVisible();
	await page.locator( 'form.islabeya-buy' ).getByRole( 'button', { name: 'Quitar del carrito' } ).click();
	await expect( page.locator( 'form.islabeya-buy' ).getByRole( 'button', { name: 'Añadir al carrito' } ) ).toBeVisible();
	await expect( page.locator( 'form.islabeya-buy' ).getByRole( 'button', { name: 'Añadir al carrito' } ) ).toBeFocused();
} );

// ---------- Página del carrito sin JS (T043) ----------

test.describe( 'página del carrito sin JS', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'P-074 y P-075: cantidades, eliminación, un solo h1 y noindex', async ( { page, isMobile } ) => {
		test.skip( isMobile, 'Basta con escritorio' );
		// Sin JS, "Añadir al carrito" de la tarjeta es un enlace ?add-to-cart= que añade y vuelve.
		// Se prueba con las primeras piezas comprables hasta dar con una de cantidad editable (las vendidas individualmente no la tienen).
		await page.goto( CATEGORIA );
		const enlaces = await page.locator( '.add_to_cart_button' ).evaluateAll( ( els ) => els.slice( 0, 6 ).map( ( e ) => e.getAttribute( 'href' ) ) );
		for ( const enlace of enlaces ) {
			await page.goto( enlace );
			await page.goto( '/carrito/' );
			if ( await page.locator( 'input.qty' ).count() ) {
				break;
			}
			await page.getByRole( 'link', { name: /^Eliminar .* del carrito$/ } ).first().click();
		}
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( 'h1' ) ).toHaveText( 'Tu carrito (1)' );
		expect( await page.locator( 'meta[name="robots"]' ).getAttribute( 'content' ) ).toMatch( /noindex/ );

		await page.locator( 'input.qty' ).first().fill( '3' );
		await page.getByRole( 'button', { name: 'Actualizar carrito' } ).click();
		await expect( page.locator( 'h1' ) ).toHaveText( 'Tu carrito (3)' );

		await page.getByRole( 'link', { name: /^Eliminar .* del carrito$/ } ).first().click();
		await expect( page.locator( 'h1' ) ).toHaveText( 'Tu carrito (0)' );
		await expect( page.getByText( 'Tu carrito está vacío' ) ).toBeVisible();
	} );
} );
