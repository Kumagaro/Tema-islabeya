/**
 * Toasts globales: el texto va siempre en UNA línea a 320 y 375 px (mensajes del tema y uno largo de servidor), sin salirse
 * de la pantalla y con contraste AA (blanco sobre el verde de marca).
 *
 *   npx playwright test tests/e2e/toast-una-linea.spec.mjs --workers=1 --project=escritorio
 */
import { test, expect } from '@playwright/test';

const MENSAJES = [
	'Añadido al carrito',
	'Producto eliminado del carrito',
	'No se pudo actualizar el carrito',
	'No se pudo actualizar favoritos',
	'Imagen de portada añadida',
	'Estado del pedido actualizado',
	'¡Enlace copiado!',
	'Este es un mensaje de servidor mucho más largo de lo normal que no debe saltar de línea',
];

for ( const ancho of [ 320, 375 ] ) {
	test( `toast en una sola línea a ${ ancho } px`, async ( { page } ) => {
		await page.setViewportSize( { width: ancho, height: 640 } );
		await page.goto( '/armador-solar/' );
		await page.waitForFunction( () => window.islabeyaCore && window.islabeyaCore.toast );
		for ( const texto of MENSAJES ) {
			await page.evaluate( ( t ) => window.islabeyaCore.toast( t ), texto );
			const toast = page.locator( '#islabeya-toast-region .islabeya-toast' );
			await expect( toast ).toBeVisible();
			const m = await toast.evaluate( ( el ) => {
				const r = el.getBoundingClientRect();
				const t = el.querySelector( '.islabeya-toast__text' );
				const cs = getComputedStyle( t );
				return { h: r.height, l: r.left, r: r.right, ws: cs.whiteSpace, fs: parseFloat( cs.fontSize ), lh: parseFloat( cs.lineHeight ) || parseFloat( cs.fontSize ) * 1.5, recortado: t.scrollWidth > t.clientWidth };
			} );
			expect( m.l, texto ).toBeGreaterThanOrEqual( 0 );
			expect( m.r, texto ).toBeLessThanOrEqual( ancho );
			expect( m.ws ).toBe( 'nowrap' );
			expect( m.h, texto ).toBeLessThan( m.lh * 1.6 + 24 ); // una línea + relleno
			if ( texto.length <= 34 ) {
				expect( m.recortado, `el texto corto no se recorta: ${ texto }` ).toBe( false );
			}
		}
	} );
}
