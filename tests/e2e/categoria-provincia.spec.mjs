/**
 * T5: páginas «comprar categoría en provincia» (/comprar/<categoria>/<provincia>/). Datos temporales creados y borrados con
 * WP-CLI (tests/tmp-t5): una categoría con 3 productos comprables (indexable), otra con 2 (noindex), una vacía y una pieza de consulta.
 * En 375 y 1280 px: un solo h1, sin desborde, axe, enlaces válidos, noindex/canonical, mapa, 404 y enlace desde la categoría.
 *
 * @see docs/pasos-categoria-provincia.md
 */
import { test, expect as baseExpect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WP = [ 'C:/laragon2/bin/wp-cli/wp-cli.phar', '--path=' + ( process.env.ISLABEYA_WP || 'C:/laragon2/www/islabeya-ref' ) ];
const DIR = 'tests/tmp-t5';
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

test.setTimeout( 420000 );
test.describe.configure( { mode: 'serial' } );
const expect = baseExpect.configure( { timeout: 90000 } );

// El sitio local desalienta a los buscadores (sin mapas ni robots reales): se simula producción en un proceso aparte para que se registren sus reglas.
const PUBLIC_ON = `<?php
if ( false === get_option( 'islabeya_t5_blog_public' ) ) { update_option( 'islabeya_t5_blog_public', get_option( 'blog_public' ) ); }
update_option( 'blog_public', 1 );
`;

const SETUP = `<?php
$ids = array();
$mk  = function ( $cat, $consulta = false ) use ( &$ids ) {
	$p = new WC_Product_Simple();
	$p->set_name( 'ZZ T5 pieza ' . wp_generate_password( 5, false ) );
	$p->set_status( 'publish' );
	$p->set_regular_price( '10' );
	$p->set_category_ids( array( $cat ) );
	if ( $consulta ) {
		$p->update_meta_data( '_islabeya_consulta', 'yes' );
	}
	$ids[] = $p->save();
};
$cats = array();
foreach ( array( 'ok' => 'ZZ T5 E2E OK', 'poco' => 'ZZ T5 E2E Poco', 'vacia' => 'ZZ T5 E2E Vacia' ) as $k => $name ) {
	$t = wp_insert_term( $name, 'product_cat', array( 'slug' => 'zz-t5-e2e-' . $k ) );
	$cats[ $k ] = $t['term_id'];
}
for ( $i = 0; $i < 3; $i++ ) { $mk( $cats['ok'] ); }
$mk( $cats['ok'], true );
for ( $i = 0; $i < 2; $i++ ) { $mk( $cats['poco'] ); }
wp_update_term_count_now( array_values( $cats ), 'product_cat' );
update_option( 'islabeya_t5_ids', $ids );
flush_rewrite_rules( false );
islabeya_cp_matrix( true );
echo wp_json_encode( array( 'cat' => get_term_link( (int) $cats['ok'], 'product_cat' ) ) );
`;

const CLEAN = `<?php
foreach ( (array) get_option( 'islabeya_t5_ids', array() ) as $id ) { wp_delete_post( $id, true ); }
foreach ( array( 'ok', 'poco', 'vacia' ) as $k ) { $t = get_term_by( 'slug', 'zz-t5-e2e-' . $k, 'product_cat' ); if ( $t ) { wp_delete_term( $t->term_id, 'product_cat' ); } }
delete_option( 'islabeya_t5_ids' );
islabeya_cp_matrix( true );
`;

const PUBLIC_OFF = `<?php
update_option( 'blog_public', get_option( 'islabeya_t5_blog_public', 0 ) );
delete_option( 'islabeya_t5_blog_public' );
flush_rewrite_rules( false );
`;

const wp = ( file ) => execFileSync( PHP, [ ...WP, 'eval-file', file ], { encoding: 'utf8', timeout: 150000 } );
let catUrl = '';

test.beforeAll( () => {
	mkdirSync( DIR, { recursive: true } );
	writeFileSync( DIR + '/clean.php', CLEAN );
	writeFileSync( DIR + '/on.php', PUBLIC_ON );
	writeFileSync( DIR + '/off.php', PUBLIC_OFF );
	wp( DIR + '/clean.php' );
	wp( DIR + '/on.php' );
	writeFileSync( DIR + '/setup.php', SETUP );
	catUrl = new URL( JSON.parse( wp( DIR + '/setup.php' ).trim().split( '\n' ).pop() ).cat ).pathname;
} );

test.afterAll( () => {
	try {
		wp( DIR + '/clean.php' );
		wp( DIR + '/off.php' );
	} finally {
		rmSync( DIR, { recursive: true, force: true } );
	}
} );

const robots = ( page ) => page.locator( 'meta[name="robots"]' ).getAttribute( 'content' );

for ( const [ ancho, alto ] of [ [ 375, 812 ], [ 1280, 800 ] ] ) {
	test.describe( ancho + ' px', () => {
		test.use( { viewport: { width: ancho, height: alto } } );

		test( 'combinación indexable: datos reales, SEO, accesibilidad y enlaces', async ( { page, request } ) => {
			const res = await page.goto( '/comprar/zz-t5-e2e-ok/holguin/' );
			expect( res.status() ).toBe( 200 );
			await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( 'h1' ) ).toHaveText( 'Comprar ZZ T5 E2E OK en Holguín' );
			await expect( page.locator( '.islabeya-grid > li' ) ).toHaveCount( 3 );
			await expect( page.locator( '.islabeya-cp__lead' ) ).toContainText( '3 productos' );
			await expect( page.locator( '.islabeya-cp__note' ) ).toContainText( '1 pieza' );
			expect( await robots( page ) ).not.toMatch( /noindex/ );
			expect( await page.locator( 'link[rel="canonical"]' ).getAttribute( 'href' ) ).toMatch( /\/comprar\/zz-t5-e2e-ok\/holguin\/$/ );
			expect( await page.title() ).toContain( 'Holguín' );
			await expect( page.getByRole( 'heading', { name: 'También en otras provincias' } ) ).toBeVisible();
			expect( await page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth ) ).toBe( true );
			const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '.islabeya-listing' ).analyze();
			expect( violations.map( ( v ) => v.id + ': ' + v.nodes.map( ( n ) => n.target.join( ' ' ) + ' ' + ( n.any[ 0 ]?.message ?? '' ) ).join( ', ' ) ) ).toEqual( [] );
			const hrefs = await page.locator( '.islabeya-cp a, .islabeya-crumbs a' ).evaluateAll( ( as ) => [ ...new Set( as.map( ( a ) => a.href ) ) ] );
			expect( hrefs.length ).toBeGreaterThan( 3 );
			for ( const href of hrefs.slice( 0, 8 ) ) {
				expect( ( await request.get( href ) ).status(), href ).toBeLessThan( 400 );
			}
		} );

		test( 'por debajo del umbral y vacía: noindex, estado útil y fuera del mapa', async ( { page, request } ) => {
			await page.goto( '/comprar/zz-t5-e2e-poco/holguin/' );
			expect( await robots( page ) ).toMatch( /noindex,\s*follow/ );
			await expect( page.locator( 'link[rel="canonical"]' ) ).toHaveCount( 1 );
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.getByRole( 'heading', { name: 'También en otras provincias' } ) ).toBeVisible();
			await page.goto( '/comprar/zz-t5-e2e-vacia/holguin/' );
			expect( await robots( page ) ).toMatch( /noindex,\s*follow/ );
			await expect( page.locator( 'link[rel="canonical"]' ) ).toHaveAttribute( 'href', /\/comprar\/zz-t5-e2e-vacia\/holguin\/$/ );
			await expect( page.locator( '.islabeya-cp__lead' ) ).toContainText( 'Todavía no hay productos' );
			await expect( page.locator( '.islabeya-empty' ) ).toBeVisible();
			let xml = '';
			for ( const u of [ '/categoria-provincia-sitemap.xml', '/wp-sitemap-comprar-1.xml' ] ) {
				const r = await request.get( u );
				if ( r.ok() ) {
					xml = await r.text();
					break;
				}
			}
			expect( xml ).toContain( '/comprar/zz-t5-e2e-ok/holguin/' );
			expect( xml ).not.toContain( 'zz-t5-e2e-poco' );
			expect( xml ).not.toContain( 'zz-t5-e2e-vacia' );
		} );

		test( 'URL inválida es 404 y la categoría enlaza a las provincias indexables', async ( { page } ) => {
			for ( const bad of [ '/comprar/zz-t5-e2e-ok/narnia/', '/comprar/zz-t5-e2e-ok/HOLGUIN/', '/comprar/no-existe-t5/holguin/' ] ) {
				expect( ( await page.goto( bad ) ).status(), bad ).toBe( 404 );
			}
			await page.goto( catUrl );
			await expect( page.getByRole( 'heading', { name: 'Ver disponibles en tu provincia' } ) ).toBeVisible();
			await page.locator( '.islabeya-cp__chips a', { hasText: 'Holguín' } ).click();
			await expect( page ).toHaveURL( /\/comprar\/zz-t5-e2e-ok\/holguin\/$/ );
		} );
	} );
}
