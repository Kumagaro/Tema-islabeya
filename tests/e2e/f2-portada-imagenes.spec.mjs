/**
 * F2: imágenes sin fondo de la portada (banners de «Disfruta de IslaBeya» y tarjetas destacadas), también en un entorno
 * limpio (sin los IDs de productos, categorías ni imágenes guardados). Cambia el sitio de referencia con WP-CLI
 * (ISLABEYA_PHP, ISLABEYA_WPCLI, ISLABEYA_WP_PATH) y lo restaura. Ejecutar con --workers=1. Capturas: ISLABEYA_CAPTURAS.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const WP_PATH = process.env.ISLABEYA_WP_PATH || 'C:/laragon2/www/islabeya-ref';
const LIMPIO = path.join( path.dirname( fileURLToPath( import.meta.url ) ), '../../docs/herramientas/datos-ref/entorno-limpio.php' );
const wp = ( ...args ) => execFileSync( PHP, [ WPCLI, `--path=${ WP_PATH }` , ...args ], { encoding: 'utf8' } ).trim();
const CAP = process.env.ISLABEYA_CAPTURAS;

test.describe.configure( { mode: 'serial' } );

for ( const limpio of [ false, true ] ) {
	test.describe( limpio ? 'entorno limpio' : 'datos de la REF', () => {
		test.beforeAll( () => limpio && wp( 'eval-file', LIMPIO, 'instalar' ) );
		test.afterAll( () => limpio && wp( 'eval-file', LIMPIO, 'quitar' ) );

		test( 'banners y tarjetas con recortes del tema, sin 404 ni desbordes', async ( { page }, info ) => {
			const malas = [];
			page.on( 'response', ( r ) => r.status() >= 400 && malas.push( r.url() ) );
			await page.goto( '/' );
			await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
			const imgs = '.islabeya-pban img, .islabeya-feat__img';
			const datos = await page.evaluate( async ( sel ) => {
				const l = [ ...document.querySelectorAll( sel ) ];
				l.forEach( ( i ) => ( i.loading = 'eager' ) );
				await Promise.all( l.map( ( i ) => i.decode().catch( () => {} ) ) );
				return l.map( ( i ) => ( { src: i.currentSrc, w: i.naturalWidth } ) );
			}, imgs );
			// 2 de la banner solar (img e img2) + 1 de la Torvan + 2 tarjetas.
			expect( datos ).toHaveLength( 5 );
			for ( const d of datos ) {
				expect( d.src ).toMatch( /\/assets\/img\/home\/[\w-]+\.webp$/ );
				expect( d.w ).toBeGreaterThan( 0 );
			}
			expect( datos.map( ( d ) => d.src.split( '/' ).pop() ) ).toEqual( [ 'panel-solar.webp', 'bateria-lifepo4.webp', 'torvan-raptor-180-fc.webp', 'torvan-raptor-180-fc.webp', 'torvan-volt.webp' ] );
			const cards = page.locator( '.islabeya-feat__card' );
			await expect( cards ).toHaveCount( 2 );
			for ( let i = 0; i < 2; i++ ) {
				await expect( cards.nth( i ).locator( '.islabeya-feat__cta' ) ).toHaveAttribute( 'href', /^https?:\/\// );
			}
			expect( malas ).toEqual( [] );
			const { violations } = await new AxeBuilder( { page } ).include( '.islabeya-promos' ).include( '.islabeya-feat' ).analyze();
			expect( violations.map( ( v ) => v.id ) ).toEqual( [] );
			for ( const [ nombre, sel ] of [ [ 'promos', '.islabeya-promos' ], [ 'feat', '.islabeya-feat' ] ] ) {
				await page.locator( sel ).scrollIntoViewIfNeeded();
				if ( CAP ) await page.locator( sel ).screenshot( { path: `${ CAP }/rc-${ nombre }-${ limpio ? 'limpio' : 'ref' }-${ info.project.name }.png` } );
			}
			expect( await page.evaluate( () => [ ...document.querySelectorAll( '.islabeya-promos, .islabeya-feat' ) ].every( ( e ) => e.getBoundingClientRect().right <= innerWidth && e.scrollWidth <= e.clientWidth ) ) ).toBe( true );
		} );

		test( '320 px: banners y tarjetas sin desbordamiento', async ( { page } ) => {
			await page.setViewportSize( { width: 320, height: 700 } );
			await page.goto( '/' );
			expect( await page.evaluate( () => [ ...document.querySelectorAll( '.islabeya-promos, .islabeya-feat' ) ].every( ( e ) => e.getBoundingClientRect().right <= innerWidth && e.scrollWidth <= e.clientWidth ) ) ).toBe( true );
		} );
	} );
}
