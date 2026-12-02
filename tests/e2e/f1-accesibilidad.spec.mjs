/**
 * F1: cabecera, aviso para visitantes, menús, cajón y pie sin incumplimientos de WCAG 2.2 A/AA (axe-core).
 *
 * @see RNF-201, DT-19, T029 (P-029)
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const F1 = [ '#islabeya-header', '#islabeya-tip', '#islabeya-drawer', 'footer.islabeya-footer' ];

async function abrir( page ) {
	// La ficha, no la tienda: en móvil la barra del listado antiguo tapa la cabecera hasta F2 (T036).
	await page.goto( '/product/bici-moto-electrica-torvan-tormax-one/' );
	// La pantalla de carga se va al cargar la página (RF-226).
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

// EX-01, caduca 2027-02-27 (plan §10): solo el contraste de los botones, el título y el texto del aviso, que siguen la REF.
const EX01 = [ '.islabeya-tip__join', '.islabeya-tip__login', '.islabeya-tip__title', '.islabeya-tip__text' ];

async function sinIncumplimientos( page ) {
	const builder = new AxeBuilder( { page } ).withTags( WCAG );
	F1.forEach( ( selector ) => builder.include( selector ) );
	const { violations } = await builder.analyze();
	const reales = violations
		.map( ( v ) => ( {
			id: v.id,
			nodes: v.nodes.filter( ( n ) => ! ( v.id === 'color-contrast' && EX01.includes( n.target.join( ' ' ) ) ) ),
		} ) )
		.filter( ( v ) => v.nodes.length );
	expect( reales.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test( 'cabecera, aviso y pie', async ( { page } ) => {
	await abrir( page );
	await sinIncumplimientos( page );
} );

test( 'menú de categorías (escritorio) o cajón (móvil)', async ( { page, isMobile } ) => {
	await abrir( page );
	if ( isMobile ) {
		await page.locator( '.islabeya-header__menu-toggle' ).click();
		await expect( page.locator( '#islabeya-drawer' ) ).toHaveAttribute( 'data-open', 'true' );
	} else {
		await page.locator( '[data-islabeya-menu=islabeya-mega-menu]' ).click();
		await expect( page.locator( '#islabeya-mega-menu' ) ).toBeVisible();
	}
	await sinIncumplimientos( page );
} );
