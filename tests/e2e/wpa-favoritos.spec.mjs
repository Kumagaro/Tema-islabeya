/**
 * WP-A: página de favoritos con el diseño nuevo (REF: listado, variante `favs`; H-04, DV-03). YITH Wishlist es el
 * motor: añadir y quitar desde el listado, la ficha y la propia página, vacío, visitante, orden, paginación,
 * sin JS y axe-core. Los usuarios son temporales (WP-CLI): uno sin favoritos y otro con 22.
 * Capturas con ISLABEYA_CAPTURAS=carpeta.
 *
 * @see RF-212, RF-213, DV-03, H-04
 */
import { test, expect as expectBase } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

// El AJAX de YITH tarda en el sitio local (decenas de segundos en frío).
const expect = expectBase.configure( { timeout: 90000 } );

const BASE = process.env.ISLABEYA_URL || 'http://islabeya-ref.test';
const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) =>
	execFileSync(
		PHP,
		[ process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar', `--path=${ process.env.ISLABEYA_WP_PATH || 'C:/laragon2/www/islabeya-ref' }`, ...args ],
		{ encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] }
	).trim();

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const CLAVE = 'Prueba123x';
const SUFIJO = `${ Date.now() }${ Math.floor( Math.random() * 1000 ) }`;
const CAPTURAS = process.env.ISLABEYA_CAPTURAS || '';
const LISTADO = '/product-category/transporte/';
const FAV = '.islabeya-pcard__fav';
const TOAST = '#islabeya-toast-region .islabeya-toast';

// Usuarios temporales: "vacio" sin favoritos y "lleno" con 22 (2 páginas de 20). La página de favoritos de YITH debe existir.
const SEMILLA = `
$page = (int) get_option( 'yith_wcwl_wishlist_page_id' );
if ( ! $page || ! get_post( $page ) ) {
	$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Favoritos', 'post_name' => 'wishlist', 'post_content' => '[yith_wcwl_wishlist]' ) );
	update_option( 'yith_wcwl_wishlist_page_id', $page );
	flush_rewrite_rules();
}
$out = array();
foreach ( array( 'vacio', 'lleno' ) as $k ) {
	$out[ $k ] = wp_insert_user( array( 'user_login' => "wpa-$k-${ SUFIJO }", 'user_email' => "wpa-$k-${ SUFIJO }@example.test", 'user_pass' => '${ CLAVE }', 'role' => 'customer' ) );
}
$wl = YITH_WCWL_Wishlist_Factory::get_default_wishlist( $out['lleno'], 'edit' );
// YITH no lista los productos ocultos del catálogo: solo se guardan los visibles.
$n      = 0;
$hidden = array_map( 'intval', yith_wcwl_get_hidden_products() );
foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 80, 'fields' => 'ids', 'orderby' => 'ID' ) ) as $id ) {
	if ( ! in_array( (int) $id, $hidden, true ) && $n < 25 ) {
		$wl->add_product( $id );
		++$n;
	}
}
$wl->save();
echo 'JSON' . wp_json_encode( $out );
`;
const LIMPIEZA = `
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( array( %IDS% ) as $uid ) {
	$wl = YITH_WCWL_Wishlist_Factory::get_default_wishlist( $uid );
	if ( $wl ) { $wl->delete(); }
	wp_delete_user( $uid );
}
`;

// WP-CLI lee el código de un archivo (evita problemas de comillas en la línea de comandos).
const phpDeTemporal = ( codigo ) => {
	const archivo = join( tmpdir(), `wpa-favoritos-${ SUFIJO }.php` );
	writeFileSync( archivo, `<?php${ codigo }` );
	try {
		return wp( 'eval-file', archivo );
	} finally {
		rmSync( archivo );
	}
};

const usuarios = {};
const cookies = {};

test.describe.configure( { mode: 'serial', timeout: 360000 } );

test.beforeAll( async ( { browser } ) => {
	test.setTimeout( 600000 );
	const salida = phpDeTemporal( SEMILLA );
	Object.assign( usuarios, JSON.parse( salida.slice( salida.indexOf( 'JSON' ) + 4 ) ) );
	for ( const k of [ 'vacio', 'lleno' ] ) {
		const context = await browser.newContext( { baseURL: BASE } );
		const page = await context.newPage();
		await page.goto( '/wp-login.php' );
		await page.fill( '#user_login', `wpa-${ k }-${ SUFIJO }` );
		await page.fill( '#user_pass', CLAVE );
		await page.click( '#wp-submit' );
		await page.waitForLoadState( 'load' );
		cookies[ k ] = await context.cookies();
		await context.close();
	}
} );

test.afterAll( () => {
	test.setTimeout( 300000 );
	if ( usuarios.vacio ) {
		phpDeTemporal( LIMPIEZA.replace( '%IDS%', Object.values( usuarios ).join( ', ' ) ) );
	}
} );

const como = async ( page, usuario ) => {
	await page.context().addCookies( cookies[ usuario ] );
};

async function captura( page, nombre ) {
	if ( CAPTURAS ) {
		mkdirSync( CAPTURAS, { recursive: true } );
		await page.screenshot( { path: `${ CAPTURAS }/${ nombre }.png`, fullPage: true } );
	}
}

async function abrirFavoritos( page, query = '' ) {
	const r = await page.goto( `/wishlist/${ query }` );
	expect( r.status() ).toBe( 200 );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( 'main' ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

const ids = ( page ) => page.locator( '.islabeya-grid .islabeya-pcard' ).evaluateAll( ( n ) => n.map( ( c ) => c.dataset.productId ) );

/** Importe de un texto de precio (admite coma o punto decimal). */
const importe = ( texto ) => {
	const s = texto.replace( /[^\d.,]/g, '' );
	const k = Math.max( s.lastIndexOf( '.' ), s.lastIndexOf( ',' ) );
	return k >= 0 && s.length - k - 1 <= 2 ? Number( `${ s.slice( 0, k ).replace( /[.,]/g, '' ) }.${ s.slice( k + 1 ) }` ) : Number( s.replace( /[.,]/g, '' ) );
};

test( 'visitante: invitación a iniciar sesión, sin tarjetas, noindex y sin CSS/JS de YITH', async ( { page } ) => {
	await abrirFavoritos( page );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Favoritos' );
	await expect( page.locator( '.islabeya-empty__title' ) ).toHaveText( 'Inicia sesión para ver tus favoritos' );
	const cta = page.locator( '.islabeya-empty a.islabeya-btn' );
	await expect( cta ).toHaveText( 'Iniciar sesión' );
	expect( decodeURIComponent( await cta.getAttribute( 'href' ) ) ).toContain( 'redirect_to=' + BASE + '/wishlist/' );
	await expect( page.locator( '.islabeya-pcard' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-sort' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-hfav' ) ).toHaveCount( 0 );
	expect( await page.locator( 'meta[name="robots"]' ).getAttribute( 'content' ) ).toMatch( /noindex/ );
	await expect( page.locator( '[href*="yith-woocommerce-wishlist"], [src*="yith-woocommerce-wishlist"]' ) ).toHaveCount( 0 );
	await expect( page.locator( 'nav[aria-label="Ruta"] [aria-current="page"]' ) ).toHaveText( 'Favoritos' );
	await sinIncumplimientos( page );
	await captura( page, 'visitante-1440' );
} );

test( 'sin favoritos: estado vacío de la REF con "Volver al inicio"', async ( { page } ) => {
	await como( page, 'vacio' );
	await abrirFavoritos( page );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( '.islabeya-listbar__count' ) ).toHaveText( '0 productos' );
	await expect( page.locator( '.islabeya-empty__title' ) ).toHaveText( 'Aún no tienes favoritos' );
	await expect( page.locator( '.islabeya-empty__text' ) ).toHaveText( 'Toca el corazón de un producto para guardarlo aquí.' );
	await expect( page.locator( '.islabeya-empty a.islabeya-btn' ) ).toHaveText( 'Volver al inicio' );
	await expect( page.locator( '.islabeya-fbtn, .islabeya-filters' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-hfav' ) ).toHaveAttribute( 'aria-current', 'page' );
	await sinIncumplimientos( page );
	await captura( page, 'vacio-1440' );
} );

test( 'el corazón del listado guarda, avisa, cuenta y persiste', async ( { page } ) => {
	await como( page, 'vacio' );
	await page.goto( LISTADO );
	const contador = page.locator( '.islabeya-hfav' );
	await expect( contador ).toHaveAttribute( 'data-count', '0' );
	for ( const n of [ 0, 1 ] ) {
		const card = page.locator( '.islabeya-pcard' ).nth( n );
		const boton = card.locator( FAV );
		await expect( boton ).toHaveAttribute( 'aria-pressed', 'false' );
		await expect( boton ).toHaveAccessibleName( 'Agregar a favoritos' );
		await boton.click();
		await expect( boton ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect( boton ).toHaveAccessibleName( 'Quitar de favoritos' );
		await expect( page.locator( TOAST ) ).toHaveText( 'Guardado en favoritos' );
		await expect( contador ).toHaveAttribute( 'data-count', String( n + 1 ) );
	}
	await page.reload();
	await expect( page.locator( '.islabeya-pcard' ).nth( 1 ).locator( FAV ) ).toHaveAttribute( 'aria-pressed', 'true' );
} );

test( 'el corazón de la ficha guarda y quita con el mismo toggle', async ( { page } ) => {
	await como( page, 'vacio' );
	await page.goto( LISTADO );
	await page.locator( '.islabeya-pcard__link' ).nth( 2 ).click();
	await expect( page.locator( 'h1.islabeya-pbuy__name' ) ).toBeVisible();
	const boton = page.locator( '.islabeya-pbuy__fav' );
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'false' );
	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'true' );
	await expect( page.locator( TOAST ) ).toHaveText( 'Guardado en favoritos' );
	await expect( page.locator( '.islabeya-hfav' ) ).toHaveAttribute( 'data-count', '3' );
	await page.reload();
	await expect( page.locator( '.islabeya-pbuy__fav' ) ).toHaveAttribute( 'aria-pressed', 'true' );
	await page.locator( '.islabeya-pbuy__fav' ).click();
	await expect( page.locator( '.islabeya-pbuy__fav' ) ).toHaveAttribute( 'aria-pressed', 'false' );
	await expect( page.locator( TOAST ) ).toHaveText( 'Quitado de favoritos' );
	await expect( page.locator( '.islabeya-hfav' ) ).toHaveAttribute( 'data-count', '2' );
	await expect( page.locator( '[href*="yith-woocommerce-wishlist"], [src*="yith-woocommerce-wishlist"]' ) ).toHaveCount( 0 );
} );

test( 'con favoritos: tarjetas del tema, número, axe y sin desbordes a 1440, 1024, 768 y 375', async ( { page } ) => {
	await como( page, 'vacio' );
	await abrirFavoritos( page );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( 2 );
	await expect( page.locator( '.islabeya-listbar__count' ) ).toHaveText( '2 productos' );
	await expect( page.locator( '.islabeya-empty' ) ).toBeHidden();
	await expect( page.locator( '.islabeya-pcard__fav[aria-pressed="true"]' ) ).toHaveCount( 2 );
	// Misma tarjeta que el listado: papelera/"Carrito", vendedor y envío salen del mismo componente.
	await expect( page.locator( '.islabeya-grid .islabeya-pcard__cta' ).first() ).toBeVisible();
	await expect( page.locator( '.islabeya-fbtn, .islabeya-filters' ) ).toHaveCount( 0 );
	await expect( page.locator( '.producto-moto, .wishlist_table, .yith-wcwl-form' ) ).toHaveCount( 0 );
	await sinIncumplimientos( page );
	for ( const ancho of [ 1440, 1024, 768, 375 ] ) {
		await page.setViewportSize( { width: ancho, height: 900 } );
		await page.waitForTimeout( 300 );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth ), `desborde a ${ ancho }` ).toBeLessThanOrEqual( 0 );
		await captura( page, `favoritos-${ ancho }` );
	}
	await page.setViewportSize( { width: 1440, height: 900 } );
} );

test( 'el carrito funciona desde la tarjeta de favoritos y la papelera aparece', async ( { page } ) => {
	await como( page, 'vacio' );
	await abrirFavoritos( page );
	const card = page.locator( '.islabeya-pcard:has(.ajax_add_to_cart)' ).first();
	test.skip( ( await card.count() ) === 0, 'Ningún favorito es de compra directa' );
	const id = await card.getAttribute( 'data-product-id' );
	await card.locator( '.ajax_add_to_cart' ).click();
	await expect( page.locator( `.islabeya-pcard[data-product-id="${ id }"] .islabeya-pcard__incart` ) ).toBeVisible();
	await page.locator( `.islabeya-pcard[data-product-id="${ id }"] .islabeya-pcard__del` ).click();
	await expect( page.locator( `.islabeya-pcard[data-product-id="${ id }"] .islabeya-pcard__incart` ) ).toBeHidden();
} );

test( 'quitar desde la página: la tarjeta desaparece, el número y el contador bajan y el foco pasa a la vecina', async ( { page } ) => {
	await como( page, 'vacio' );
	await abrirFavoritos( page );
	const antes = await ids( page );
	expect( antes.length ).toBe( 2 );
	await page.locator( '.islabeya-pcard' ).first().locator( FAV ).click();
	await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( 1 );
	await expect( page.locator( TOAST ) ).toHaveText( 'Quitado de favoritos' );
	await expect( page.locator( '.islabeya-listbar__count' ) ).toHaveText( '1 producto' );
	await expect( page.locator( '.islabeya-hfav' ) ).toHaveAttribute( 'data-count', '1' );
	await expect( page.locator( '.islabeya-pcard' ).first().locator( FAV ) ).toBeFocused();
	expect( await ids( page ) ).toEqual( [ antes[ 1 ] ] );
	await page.locator( '.islabeya-pcard' ).first().locator( FAV ).click();
	await expect( page.locator( '.islabeya-grid' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-empty__title' ) ).toBeVisible();
	await expect( page.locator( '.islabeya-empty__title' ) ).toBeFocused();
	await expect( page.locator( '.islabeya-listbar__count' ) ).toHaveText( '0 productos' );
	await expect( page.locator( '.islabeya-hfav' ) ).toHaveAttribute( 'data-count', '0' );
	await sinIncumplimientos( page );
	await page.reload();
	await expect( page.locator( '.islabeya-empty__title' ) ).toBeVisible();
	await expect( page.locator( '.islabeya-pcard' ) ).toHaveCount( 0 );
} );

test( 'orden: "Menor precio" ordena de menor a mayor y el menú cierra con Escape', async ( { page } ) => {
	await como( page, 'lleno' );
	await abrirFavoritos( page );
	const resumen = page.locator( '.islabeya-sort summary' );
	await resumen.click();
	await expect( page.locator( '.islabeya-sort__opt[aria-current="true"]' ) ).toHaveText( 'Más relevantes' );
	await page.keyboard.press( 'Escape' );
	await expect( page.locator( '.islabeya-sort' ) ).not.toHaveAttribute( 'open', '' );
	await abrirFavoritos( page, '?orderby=price' );
	await expect( page.locator( '.islabeya-sort__value' ) ).toHaveText( 'Menor precio' );
	const precios = ( await page.locator( '.islabeya-grid .islabeya-pcard__price' ).allTextContents() ).map( importe );
	expect( precios.length ).toBeGreaterThan( 5 );
	expect( precios ).toEqual( [ ...precios ].sort( ( a, b ) => a - b ) );
	await abrirFavoritos( page, '?orderby=discount' );
	await expect( page.locator( '.islabeya-sort__value' ) ).toHaveText( 'Mayor descuento' );
	await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( 20 );
} );

test( 'paginación: 20 por página, enlaces con nombre, página 2 y reconducción al vaciarla', async ( { page } ) => {
	await como( page, 'lleno' );
	await abrirFavoritos( page );
	// YITH deja fuera algunos productos sembrados (ocultos): el total real es el que muestra la página.
	const total = Number( ( await page.locator( '.islabeya-listbar__count' ).innerText() ).match( /\d+/ )[ 0 ] );
	expect( total ).toBeGreaterThan( 20 );
	expect( total ).toBeLessThanOrEqual( 40 );
	await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( 20 );
	const nav = page.locator( 'nav.woocommerce-pagination' );
	await expect( nav ).toHaveAccessibleName( 'Paginación de favoritos' );
	await expect( nav.locator( '[aria-current="page"]' ) ).toContainText( '1' );
	await sinIncumplimientos( page );
	await captura( page, 'paginado-1440' );
	await nav.getByRole( 'link', { name: 'Página siguiente' } ).click();
	await expect( page ).toHaveURL( /pagina=2/ );
	const resto = total - 20;
	await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( resto );
	for ( let n = resto - 1; n > 0; n-- ) {
		await page.locator( '.islabeya-pcard' ).first().locator( FAV ).click();
		await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( n );
	}
	await page.locator( '.islabeya-pcard' ).first().locator( FAV ).click();
	// Era la última de la página 2 y quedan 20: la página se recarga y vuelve a la 1.
	await expect( page.locator( '.islabeya-grid .islabeya-pcard' ) ).toHaveCount( 20 );
	await expect( page.locator( '.islabeya-listbar__count' ) ).toHaveText( '20 productos' );
	await expect( nav ).toHaveCount( 0 );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'quitar con el formulario de YITH', async ( { page } ) => {
		await como( page, 'lleno' );
		await abrirFavoritos( page );
		const antes = await ids( page );
		const total = Number( ( await page.locator( '.islabeya-listbar__count' ).innerText() ).match( /\d+/ )[ 0 ] );
		await page.locator( '.islabeya-pcard' ).first().locator( FAV ).click();
		await page.waitForLoadState( 'load' );
		await abrirFavoritos( page );
		expect( await ids( page ) ).not.toContain( antes[ 0 ] );
		const despues = Number( ( await page.locator( '.islabeya-listbar__count' ).innerText() ).match( /\d+/ )[ 0 ] );
		expect( despues ).toBeLessThan( total );
	} );
} );
