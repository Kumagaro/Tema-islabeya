/**
 * Ficha de producto: galería con vídeos (archivo WebM y enlace de YouTube con fachada), tarjeta del vendedor pegajosa
 * y botón «Consultar» de las piezas de solo consulta. Crea con WP-CLI (ISLABEYA_PHP, ISLABEYA_WPCLI, ISLABEYA_WP_PATH)
 * una tienda y un producto temporales con tests/fixtures/product-videos-datos.php y los borra al acabar. El vídeo WebM
 * lo genera la propia prueba con un canvas. Ejecutar con --workers=1.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { webmDesdeWebp } from '../fixtures/webm-minimo.mjs';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const WP_PATH = process.env.ISLABEYA_WP_PATH || 'C:/laragon2/www/islabeya-ref';
const DATOS = path.join( path.dirname( fileURLToPath( import.meta.url ) ), '../fixtures/product-videos-datos.php' );
const wp = ( ...args ) => execFileSync( PHP, [ '-d', 'memory_limit=1G', WPCLI, `--path=${ WP_PATH }`, ...args ], { encoding: 'utf8' } ).trim();
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const TAMAÑOS = [ { width: 375, height: 812 }, { width: 1280, height: 900 } ];
let url = '';
let sako = '';

test.describe.configure( { mode: 'serial' } );

test.beforeAll( async ( { browser } ) => {
	// WebM de 1 s sin ffmpeg: un fotograma VP8 (WebP con pérdida del canvas) envuelto en un contenedor WebM.
	const page = await browser.newPage();
	const b64 = await page.evaluate( async () => {
		const c = document.createElement( 'canvas' );
		c.width = 320;
		c.height = 180;
		const g = c.getContext( '2d' );
		g.fillStyle = '#d97706';
		g.fillRect( 0, 0, 320, 180 );
		g.fillStyle = '#fff';
		g.fillRect( 100, 50, 120, 80 );
		const blob = await new Promise( ( r ) => c.toBlob( r, 'image/webp', 0.5 ) );
		const buf = new Uint8Array( await blob.arrayBuffer() );
		let s = '';
		buf.forEach( ( b ) => ( s += String.fromCharCode( b ) ) );
		return btoa( s );
	} );
	await page.close();
	const file = path.join( os.tmpdir(), 'islabeya-e2e-video.webm' );
	fs.writeFileSync( file, webmDesdeWebp( Buffer.from( b64, 'base64' ) ) );
	url = new URL( wp( 'eval-file', DATOS, 'instalar', file ).split( '\n' ).pop() ).pathname;
	const s = wp( 'eval', 'echo (string) get_permalink( wc_get_product_id_by_sku( "SAKO-bat5" ) );' );
	sako = s ? new URL( s ).pathname : '';
} );

test.afterAll( () => wp( 'eval-file', DATOS, 'quitar' ) );

async function abrir( page, ruta ) {
	await page.goto( ruta );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
	const aviso = page.getByRole( 'button', { name: 'Cerrar aviso' } );
	if ( await aviso.isVisible() ) {
		await aviso.click();
	}
}

for ( const tam of TAMAÑOS ) {
	test.describe( `ficha a ${ tam.width } px`, () => {
		test.use( { viewport: tam } );

		test( 'miniaturas de vídeo, sin terceros hasta pulsar y sin saltos de diseño', async ( { page } ) => {
			const terceros = [];
			page.on( 'request', ( r ) => /youtube|ytimg|vimeo|google/.test( new URL( r.url() ).hostname ) && terceros.push( r.url() ) );
			await abrir( page, url );
			const thumbs = page.locator( '.islabeya-gallery__thumb' );
			await expect( thumbs ).toHaveCount( 4 ); // 2 fotos + 2 vídeos
			const vids = page.locator( '.islabeya-gallery__thumb--video' );
			await expect( vids ).toHaveCount( 2 );
			await expect( vids.first().locator( '.islabeya-gallery__play' ) ).toBeVisible();
			await expect( vids.first() ).toHaveAccessibleName( 'Ver vídeo 1' );
			await expect( page.locator( '.islabeya-gallery__video' ).first() ).toBeHidden();
			expect( await page.locator( 'video' ).getAttribute( 'preload' ) ).toBe( 'none' );
			expect( await page.locator( 'video' ).getAttribute( 'autoplay' ) ).toBeNull();
			await expect( page.locator( '.islabeya-gallery iframe' ) ).toHaveCount( 0 );
			const antes = await page.locator( '.islabeya-gallery__main' ).boundingBox();
			await vids.first().click();
			await expect( page.locator( '.islabeya-gallery__video video' ) ).toBeVisible();
			await expect( vids.first() ).toHaveAttribute( 'aria-pressed', 'true' );
			const durante = await page.locator( '.islabeya-gallery__main' ).boundingBox();
			expect( durante ).toEqual( antes ); // Mismo recuadro: sin salto.
			await vids.nth( 1 ).click();
			await expect( page.locator( '.islabeya-vfacade' ) ).toBeVisible();
			expect( terceros ).toEqual( [] ); // Ni siquiera la fachada habla con YouTube.
			expect( await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth ) ).toBe( false );
		} );

		test( 'reproducir el archivo, fachada de YouTube y volver a las fotos', async ( { page } ) => {
			await abrir( page, url );
			const vids = page.locator( '.islabeya-gallery__thumb--video' );
			await vids.first().click();
			const video = page.locator( '.islabeya-gallery__video video' );
			await video.evaluate( ( v ) => {
				v.play().catch( () => {} );
			} );
			await expect.poll( () => video.evaluate( ( v ) => v.currentTime > 0 ) ).toBe( true );
			await page.locator( '.islabeya-gallery__thumb' ).first().click(); // Foto: el vídeo se pausa y se oculta.
			await expect( video ).toBeHidden();
			expect( await video.evaluate( ( v ) => v.paused ) ).toBe( true ); // Pausado al cambiar de miniatura.
			await expect( page.locator( '.islabeya-gallery__img' ) ).toBeVisible();
			await vids.nth( 1 ).click();
			const fachada = page.getByRole( 'button', { name: /Reproducir vídeo de YouTube/ } );
			await fachada.click();
			const frame = page.locator( '.islabeya-gallery__video iframe' );
			await expect( frame ).toHaveAttribute( 'src', /^https:\/\/www\.youtube-nocookie\.com\/embed\/dQw4w9WgXcQ/ );
			await expect( frame ).toHaveAttribute( 'title', /vídeo 2/ );
			await page.locator( '.islabeya-gallery__thumb' ).first().click(); // Al salir se quita el iframe.
			await expect( page.locator( '.islabeya-gallery iframe' ) ).toHaveCount( 0 );
			await expect( page.locator( '.islabeya-vfacade' ) ).toHaveCount( 1 );
		} );

		test( 'teclado en las miniaturas', async ( { page } ) => {
			await abrir( page, url );
			const thumbs = page.locator( '.islabeya-gallery__thumb' );
			await thumbs.first().focus();
			await page.keyboard.press( 'ArrowRight' );
			await expect( thumbs.nth( 1 ) ).toBeFocused();
			await page.keyboard.press( 'ArrowRight' );
			await expect( thumbs.nth( 2 ) ).toBeFocused();
			await page.keyboard.press( 'Enter' );
			await expect( page.locator( '.islabeya-gallery__video video' ) ).toBeVisible();
			await page.keyboard.press( 'End' );
			await expect( thumbs.nth( 3 ) ).toBeFocused();
			await page.keyboard.press( 'Space' );
			await expect( page.locator( '.islabeya-vfacade' ) ).toBeVisible();
			await page.keyboard.press( 'Home' );
			await expect( thumbs.first() ).toBeFocused();
			await page.keyboard.press( 'Enter' );
			await expect( page.locator( '.islabeya-gallery__video' ).first() ).toBeHidden();
		} );

		test( 'tarjeta del vendedor: datos reales, estructura y comportamiento pegajoso', async ( { page } ) => {
			await abrir( page, url );
			const card = page.locator( '.islabeya-pvendor' );
			await expect( card.getByRole( 'heading', { name: 'Información del vendedor' } ) ).toBeVisible();
			await expect( card ).toContainText( 'Tienda de vídeos' );
			await expect( card ).toContainText( 'Combos y despensa · Santa Clara, Villa Clara' );
			await expect( card.locator( '.islabeya-pvendor__bio' ) ).toContainText( 'Combos y despensa con entrega cuidada' );
			await expect( card.locator( '.islabeya-pvendor__ways' ) ).toContainText( 'Recogida en la tienda' );
			await expect( card.locator( '.islabeya-pvendor__ways' ) ).toContainText( 'por viaje de Tienda de vídeos' );
			await expect( card.locator( 'dl dt' ).first() ).toHaveText( 'Productos' );
			await expect( card.locator( 'dl' ) ).toContainText( 'Miembro desde' );
			await expect( card.getByRole( 'link', { name: /Ver tienda/ } ) ).toBeVisible();
			await expect( card.locator( 'table' ) ).toHaveCount( 0 );
			const bio = await card.locator( '.islabeya-pvendor__bio' ).evaluate( ( e ) => e.clientHeight <= Math.ceil( parseFloat( getComputedStyle( e ).lineHeight ) * 2 ) + 1 );
			expect( bio ).toBe( true ); // Máximo 2 líneas.
			const pos = await card.evaluate( ( e ) => getComputedStyle( e ).position );
			if ( tam.width < 1024 ) {
				expect( pos ).toBe( 'static' );
				return;
			}
			expect( pos ).toBe( 'sticky' );
			const details = page.locator( '.islabeya-pdetails' );
			const caja = await details.boundingBox(); // Sin desplazar: y es la posición en el documento.
			const alto = await card.evaluate( ( e ) => e.getBoundingClientRect().height );
			const topEsperado = await page.evaluate( () => {
				const cs = getComputedStyle( document.documentElement );
				return parseFloat( cs.getPropertyValue( '--islabeya-header-h' ) || '124' ) + parseFloat( cs.getPropertyValue( '--islabeya-pbar-h' ) || '60' ) + 16;
			} );
			// Mitad del bloque: la tarjeta sigue a la vista, pegada bajo las barras pegajosas.
			await page.evaluate( ( y ) => window.scrollTo( 0, y ), caja.y + caja.height / 2 );
			await page.waitForTimeout( 300 );
			const mid = await card.boundingBox();
			expect( Math.abs( mid.y - topEsperado ) ).toBeLessThanOrEqual( 2 );
			expect( await card.evaluate( ( e ) => e.scrollWidth <= e.clientWidth ) ).toBe( true );
			// Final del bloque: se suelta con el bloque (no baja más allá de él).
			await page.evaluate( ( ) => window.scrollTo( 0, document.querySelector( '.islabeya-pdetails' ).getBoundingClientRect().bottom + scrollY - innerHeight + 40 ) );
			await page.waitForTimeout( 300 );
			const fin = await card.boundingBox();
			const finDetalles = await details.boundingBox();
			expect( fin.y + alto ).toBeLessThanOrEqual( finDetalles.y + finDetalles.height + 1 );
			// La cabecera pegajosa no tapa la tarjeta mientras es pegajosa.
			await page.evaluate( ( y ) => window.scrollTo( 0, y ), caja.y + 200 );
			await page.waitForTimeout( 300 );
			const bajoCabecera = await card.evaluate( ( e ) => {
				const r = e.getBoundingClientRect();
				const el = document.elementFromPoint( r.left + r.width / 2, r.top + 20 );
				return !! el && e.contains( el );
			} );
			expect( bajoCabecera ).toBe( true );
		} );

		test( 'sin incumplimientos de accesibilidad', async ( { page } ) => {
			await abrir( page, url );
			await page.locator( '.islabeya-gallery__thumb--video' ).nth( 1 ).click();
			const { violations } = await new AxeBuilder( { page } ).include( '.islabeya-product' ).withTags( WCAG ).analyze();
			expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
		} );

		test( 'pieza de consulta: botón «Consultar» con icono, nombre accesible completo y objetivo de 44 px', async ( { page } ) => {
			test.skip( ! sako, 'La pieza Sako no existe en este sitio' );
			await page.goto( sako );
			await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
			const wa = page.locator( '.islabeya-pbuy' ).getByRole( 'link', { name: /Consultar disponibilidad por WhatsApp/ } );
			await expect( wa ).toBeVisible();
			await expect( wa ).toHaveText( 'Consultar' );
			await expect( wa.locator( 'svg' ) ).toBeVisible();
			const caja = await wa.boundingBox();
			expect( caja.height ).toBeGreaterThanOrEqual( 44 );
			expect( await wa.evaluate( ( e ) => getComputedStyle( e ).marginBottom ) ).toBe( '72px' );
			const { violations } = await new AxeBuilder( { page } ).include( '.islabeya-pbuy' ).withTags( WCAG ).analyze();
			expect( violations.map( ( v ) => v.id ) ).toEqual( [] );
		} );
	} );
}
