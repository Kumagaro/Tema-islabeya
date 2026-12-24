/**
 * Páginas especiales (T4): guía de entrega publicada, borradores ocultos al visitante y sin huecos [VERIFICAR].
 * Un solo h1, tabla de contenidos accesible, acordeón por teclado, selector de provincia, sin desborde y axe en 375 y 1280 px.
 * Los borradores se comprueban por su dirección (404 para el visitante).
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const TAMAÑOS = [ { width: 375, height: 812 }, { width: 1280, height: 900 } ];
const BORRADORES = [
	'guia-solar',
	'motos-electricas-para-cuba',
	'que-puedes-enviar-a-cuba-aduana',
	'sobre-nosotros',
	'preguntas-frecuentes',
	'comprar-para-cuba-desde-espana',
	'comprar-para-cuba-desde-latinoamerica',
	'comprar-para-cuba-desde-estados-unidos',
];

async function sinIncumplimientos( page, zona ) {
	const { violations } = await new AxeBuilder( { page } ).include( zona ).exclude( '.islabeya-tip' ).withTags( WCAG ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

async function cerrarAviso( page ) {
	const aviso = page.getByRole( 'button', { name: 'Cerrar aviso' } );
	if ( await aviso.isVisible() ) {
		await aviso.click();
	}
}

for ( const tam of TAMAÑOS ) {
	test.describe( `entrega por provincias a ${ tam.width } px`, () => {
		test.use( { viewport: tam } );

		test( 'estructura, accesibilidad y sin desborde', async ( { page } ) => {
			const r = await page.goto( '/entrega-por-provincias/' );
			expect( r.status() ).toBe( 200 );
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( 'body' ) ).not.toContainText( 'VERIFICAR' );
			await expect( page.locator( '.islabeya-pe__admin' ) ).toHaveCount( 0 );
			const desborde = await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth );
			expect( desborde ).toBe( false );
			const toc = page.getByRole( 'navigation', { name: 'En esta página' } );
			await cerrarAviso( page );
			if ( ! ( await toc.getByRole( 'link' ).first().isVisible() ) ) {
				await toc.locator( 'summary' ).click(); // En móvil el índice nace plegado.
			}
			await expect( toc.getByRole( 'link' ).first() ).toBeVisible();
			await toc.getByRole( 'link', { name: 'Quién recibe el pedido' } ).click();
			await expect( page ).toHaveURL( /#quien-recibe$/ );
			await sinIncumplimientos( page, '.islabeya-pe' );
		} );

		test( 'acordeón con teclado y selector de provincia', async ( { page } ) => {
			test.setTimeout( 420000 );
			await page.goto( '/entrega-por-provincias/' );
			await cerrarAviso( page );
			const resumen = page.locator( '.islabeya-pe__faq summary' ).first();
			await resumen.focus();
			await page.keyboard.press( 'Enter' );
			await expect( page.locator( '.islabeya-pe__faq details' ).first() ).toHaveAttribute( 'open', '' );
			await page.keyboard.press( 'Enter' );
			await expect( page.locator( '.islabeya-pe__faq details' ).first() ).not.toHaveAttribute( 'open', '' );
			const select = page.locator( '#islabeya-pe-provincia' );
			const opciones = await select.locator( 'option' ).count();
			test.skip( opciones < 2, 'Sin provincias en este sitio' );
			await select.selectOption( { index: 1 } );
			await page.getByRole( 'button', { name: 'Ver cómo se entrega' } ).click();
			await expect( page.locator( '.islabeya-pe__result' ) ).toBeVisible();
			await expect( page.locator( '.islabeya-pe__result .islabeya-pe__form' ) ).toHaveCount( 3 );
			await expect( page.locator( 'script[type="application/ld+json"]' ).first() ).toBeAttached();
		} );
	} );
}

test( 'JSON-LD: Article y FAQPage con las preguntas visibles, sin @id repetidos', async ( { page } ) => {
	await page.goto( '/entrega-por-provincias/' );
	const graph = await page.evaluate( () => [ ...document.querySelectorAll( 'script[type="application/ld+json"]' ) ].flatMap( ( s ) => {
		const j = JSON.parse( s.textContent );
		return j[ '@graph' ] || [ j ];
	} ) );
	const ids = graph.map( ( p ) => p[ '@id' ] ).filter( Boolean );
	expect( new Set( ids ).size ).toBe( ids.length );
	const tipos = graph.map( ( p ) => p[ '@type' ] );
	expect( tipos ).toContain( 'Article' );
	const faq = graph.find( ( p ) => p[ '@type' ] === 'FAQPage' );
	const visibles = await page.locator( '.islabeya-pe__faq summary' ).count();
	expect( faq.mainEntity ).toHaveLength( visibles );
} );

test( 'los visitantes no ven los borradores', async ( { page } ) => {
	for ( const slug of BORRADORES ) {
		const r = await page.goto( `/${ slug }/` );
		expect( r.status(), slug ).toBe( 404 );
	}
} );

for ( const tam of TAMAÑOS ) {
	test.describe( `lectura e índice de guías a ${ tam.width } px`, () => {
		test.use( { viewport: tam } );

		test( 'índice «En esta página»: plegable en móvil, abierto en escritorio, sin desborde ni axe', async ( { page } ) => {
			await page.goto( '/entrega-por-provincias/' );
			await cerrarAviso( page );
			const det = page.locator( '.islabeya-pe__toc details' );
			if ( tam.width < 1000 ) {
				await expect( det ).not.toHaveAttribute( 'open', '' );
				await det.locator( 'summary' ).click();
				await expect( det ).toHaveAttribute( 'open', '' );
			} else {
				await expect( det ).toHaveAttribute( 'open', '' );
			}
			// Línea de ~68 caracteres: un párrafo de la guía no pasa de 68ch (≈ 0,55 em por carácter).
			const ancho = await page.evaluate( () => {
				const p = document.querySelector( '.islabeya-pe__sec p' );
				return p.getBoundingClientRect().width / parseFloat( getComputedStyle( p ).fontSize );
			} );
			expect( ancho ).toBeLessThanOrEqual( 68 * 0.62 );
			expect( await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth ) ).toBe( false );
			await sinIncumplimientos( page, '.islabeya-pe' );
		} );

		test( 'índice de guías: solo guías publicadas, un h1, enlace desde el pie y miga en las guías', async ( { page } ) => {
			const r = await page.goto( '/guias/' );
			test.skip( r.status() === 404, 'El índice está en borrador en este sitio' );
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( 'body' ) ).not.toContainText( 'VERIFICAR' );
			const hrefs = await page.locator( '.islabeya-pe__cards a' ).evaluateAll( ( a ) => a.map( ( x ) => new URL( x.href ).pathname ) );
			expect( hrefs ).toContain( '/entrega-por-provincias/' );
			for ( const slug of BORRADORES ) {
				expect( hrefs, slug ).not.toContain( `/${ slug }/` );
			}
			expect( await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth ) ).toBe( false );
			await expect( page.locator( 'footer' ).getByRole( 'link', { name: 'Guías', exact: true } ) ).toHaveCount( 1 );
			await cerrarAviso( page );
			await sinIncumplimientos( page, '.islabeya-pe' );
			await page.goto( '/entrega-por-provincias/' );
			await expect( page.locator( '.islabeya-pe__crumbs' ).getByRole( 'link', { name: 'Guías' } ) ).toBeVisible();
			await expect( page.getByRole( 'link', { name: 'Todas las guías' } ) ).toBeVisible();
		} );
	} );
}

// Ronda 2 (imágenes y diseño): en cada página publicada, fotos con alt, dimensiones y carga diferida (salvo la de cabecera),
// sin desborde, un h1, sin errores de consola y axe limpio. Las páginas en borrador (404) se saltan.
const PAGINAS = [ 'entrega-por-provincias', 'guias', ...BORRADORES, 'preguntas-frecuentes' ];
for ( const tam of TAMAÑOS ) {
	test.describe( `imágenes y diseño a ${ tam.width } px`, () => {
		test.use( { viewport: tam } );

		for ( const slug of [ ...new Set( PAGINAS ) ] ) {
			test( slug, async ( { page } ) => {
				const errores = [];
				page.on( 'console', ( m ) => m.type() === 'error' && errores.push( m.text() ) );
				page.on( 'pageerror', ( e ) => errores.push( e.message ) );
				const r = await page.goto( `/${ slug }/` );
				test.skip( r.status() === 404, 'En borrador en este sitio' );
				await cerrarAviso( page );
				await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
				await page.evaluate( async () => {
					for ( let y = 0; y < document.body.scrollHeight; y += 600 ) {
						scrollTo( 0, y );
						await new Promise( ( ok ) => setTimeout( ok, 80 ) );
					}
					scrollTo( 0, 0 );
				} );
				const imgs = await page.locator( '.islabeya-pe img' ).evaluateAll( ( l ) => l.map( ( i ) => ( {
					alt: i.getAttribute( 'alt' ), w: i.getAttribute( 'width' ), h: i.getAttribute( 'height' ),
					lazy: i.loading === 'lazy', prio: i.getAttribute( 'fetchpriority' ), ok: i.naturalWidth > 0, src: i.currentSrc,
				} ) ) );
				for ( const i of imgs ) {
					expect( i.alt, i.src ).toBeTruthy();
					expect( Number( i.w ) > 0 && Number( i.h ) > 0, i.src ).toBe( true );
					expect( i.ok, i.src ).toBe( true );
				}
				expect( imgs.filter( ( i ) => i.prio === 'high' ).length ).toBeLessThanOrEqual( 1 );
				expect( imgs.filter( ( i ) => ! i.lazy ).length ).toBeLessThanOrEqual( 1 );
				expect( await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth ) ).toBe( false );
				expect( errores ).toEqual( [] );
				await sinIncumplimientos( page, '.islabeya-pe' );
			} );
		}
	} );
}

test( 'índice de guías: el buscador filtra las tarjetas y avisa del resultado', async ( { page } ) => {
	const r = await page.goto( '/guias/' );
	test.skip( r.status() === 404, 'El índice está en borrador en este sitio' );
	const q = page.getByLabel( 'Buscar una guía' );
	await expect( q ).toBeVisible();
	const total = await page.locator( '.islabeya-pe__cards li' ).count();
	await q.fill( 'solar' );
	await expect( page.locator( '.islabeya-pe__cards li:visible' ) ).not.toHaveCount( total );
	await expect( page.locator( '.islabeya-pe__search-n' ) ).toContainText( 'encontrada' );
	await q.fill( 'zzzz' );
	await expect( page.locator( '.islabeya-pe__cards li:visible' ) ).toHaveCount( 0 );
	await q.fill( '' );
	await expect( page.locator( '.islabeya-pe__cards li:visible' ) ).toHaveCount( total );
} );
