/**
 * WP-C: listado de tiendas /store-listing/ con el diseño nuevo (docs/pasos-wpc-tiendas.md).
 * Tarjetas de la sección "Tiendas" de la portada, buscador, orden, paginación, estados vacíos, axe y responsive.
 * Crea 11 vendedores de prueba con un producto cada uno (WP-CLI, nombres "Zeta WPC nn") para tener 14 tiendas
 * y 2 páginas, y los borra al acabar. Si ISLABEYA_CAPTURAS apunta a una carpeta, guarda capturas a 1440/1024/768/375.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = (...args) =>
	execFileSync(
		PHP,
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref'}`,
			...args,
		],
		{ encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }
	).trim();

test.describe.configure({ timeout: 360000, mode: 'serial' });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const TAG = `${Date.now()}`;
const NUEVAS = 11;
let usuarios = [];

const CREAR = `
$ids = array();
for ( $i = 1; $i <= ${NUEVAS}; $i++ ) {
	$u = wp_insert_user( array( 'user_login' => "wpc-${TAG}-$i", 'user_pass' => wp_generate_password(), 'user_email' => "wpc-${TAG}-$i@example.test", 'role' => 'seller' ) );
	update_user_meta( $u, 'dokan_enable_selling', 'yes' );
	update_user_meta( $u, 'dokan_profile_settings', array( 'store_name' => sprintf( 'Zeta WPC %02d', $i ), 'address' => array( 'city' => $i <= 3 ? 'Sancti Spíritus' : 'Sagua' ) ) );
	$p = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'publish', 'post_title' => "Producto WPC $i", 'post_author' => $u ) );
	update_post_meta( $p, '_stock_status', 'instock' );
	$ids[] = $u;
}
islabeya_flush_header_stores();
echo implode( ',', $ids );`;

test.beforeAll(() => {
	usuarios = wp('eval', CREAR).split(',').filter(Boolean);
});

test.afterAll(() => {
	for (const id of usuarios) {
		try {
			wp('user', 'delete', id, '--yes'); // Borra también sus productos.
		} catch {
			/* ya no existía */
		}
	}
	try {
		wp('eval', 'islabeya_flush_header_stores();');
	} catch {
		/* sin acción */
	}
});

test.beforeEach(({}, testInfo) => {
	test.skip(
		testInfo.project.name === 'movil',
		'El responsive se recorre dentro del test.'
	);
});

const tarjetas = (page) => page.locator('.islabeya-stores__card');
const nombres = (page) => page.locator('.islabeya-stores__name');

test('listado: un h1, migas, buscador, orden, tarjetas con enlace a la tienda y 12 por página', async ({
	page,
}) => {
	await page.goto('/store-listing/');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText(
		'Todas las tiendas a tu alcance'
	);
	await expect(
		page
			.getByRole('navigation', { name: 'Ruta' })
			.locator('[aria-current="page"]')
	).toHaveText('Tiendas');
	await expect(page.getByRole('main')).toHaveCount(1);
	await expect(
		page.getByRole('search').getByLabel('Buscar tienda')
	).toBeVisible();
	await expect(
		page
			.getByRole('group', { name: 'Ordenar por' })
			.getByRole('link', { name: 'Nombre' })
	).toHaveAttribute('aria-current', 'true');
	await expect(page).toHaveTitle(/^Tiendas online con entrega en Cuba/);
	await expect(tarjetas(page)).toHaveCount(12);
	await expect(page.getByRole('heading', { level: 2 })).toHaveText(
		`${3 + NUEVAS} tiendas`
	);
	// Por nombre y con el número de productos, la ciudad y el enlace a la tienda (dokan/store.php).
	const primera = tarjetas(page).first();
	await expect(primera.locator('.islabeya-stores__name')).toHaveText(
		'ComboXpress'
	);
	await expect(primera.locator('.islabeya-stores__type')).toContainText(
		'Villa Clara'
	);
	await expect(primera.locator('.islabeya-stores__count')).toHaveText(
		/^\d+ productos?$/
	);
	await expect(
		primera.getByRole('link', { name: /Visitar tienda\s*:\s*ComboXpress/ })
	).toHaveAttribute('href', /\/store\/comboxpress\/$/);
	// Sin CSS ni marcado antiguo de Dokan.
	await expect(
		page.locator(
			'#dokan-store-listing-filter-wrap, .dokan-store-lists, #dokan-seller-listing-wrap'
		)
	).toHaveCount(0);
	// El enlace del pie y de la cabecera llevan aquí.
	await expect(
		page.locator('footer a[href$="/store-listing/"]').first()
	).toBeVisible();
});

test('la tarjeta lleva a la tienda individual', async ({ page }) => {
	await page.goto('/store-listing/?buscar=comboxpress');
	await page
		.getByRole('link', { name: /Visitar tienda\s*:\s*ComboXpress/ })
		.click();
	await expect(page).toHaveURL(/\/store\/comboxpress\/$/);
	await expect(page.locator('h1')).toHaveText('ComboXpress');
});

test('búsqueda: por nombre, sin tildes ni mayúsculas, por ciudad y conserva el orden', async ({
	page,
}) => {
	await page.goto('/store-listing/');
	await page.getByLabel('Buscar tienda').fill('zeta wpc 05');
	await page
		.locator('.islabeya-stl__search')
		.getByRole('button', { name: 'Buscar' })
		.click();
	await expect(page).toHaveURL(/buscar=zeta\+wpc\+05|buscar=zeta%20wpc%2005/);
	await expect(nombres(page)).toHaveText(['Zeta WPC 05']);
	await expect(
		page.getByRole('heading', {
			level: 2,
			name: /1 tienda para “zeta wpc 05”/,
		})
	).toBeVisible();
	await expect(page.getByLabel('Buscar tienda')).toHaveValue('zeta wpc 05');

	await page.goto('/store-listing/?buscar=ELECTRODOMESTICOS');
	await expect(nombres(page)).toHaveText(['Nuevos Tiempos']);
	await page.goto('/store-listing/?buscar=sancti+spiritus');
	await expect(nombres(page)).toHaveText([
		'Zeta WPC 01',
		'Zeta WPC 02',
		'Zeta WPC 03',
	]);

	// El orden se conserva al buscar.
	await page.goto('/store-listing/?orden=productos');
	await page.getByLabel('Buscar tienda').fill('villa clara');
	await page
		.locator('.islabeya-stl__search')
		.getByRole('button', { name: 'Buscar' })
		.click();
	await expect(nombres(page)).toHaveText([
		'Islabeya',
		'ComboXpress',
		'Nuevos Tiempos',
	]);
	await expect(page).toHaveURL(/orden=productos/);
});

test('búsqueda: el HTML del texto no se ejecuta ni se pinta', async ({ page }) => {
	const malo = '"><img src=x onerror=window.__x=1>zzzq';
	await page.goto('/store-listing/?buscar=' + encodeURIComponent(malo));
	await expect(page.getByText('No encontramos tiendas')).toBeVisible();
	expect(await page.evaluate(() => window.__x)).toBeUndefined();
	await expect(page.locator('main img[src="x"]')).toHaveCount(0);
});
test('orden: nombre y más productos, con aria-current', async ({ page }) => {
	await page.goto('/store-listing/');
	await page.getByRole('link', { name: 'Más productos' }).click();
	await expect(page).toHaveURL(/orden=productos/);
	await expect(
		page.getByRole('link', { name: 'Más productos' })
	).toHaveAttribute('aria-current', 'true');
	await expect(
		page.getByRole('link', { name: 'Nombre' })
	).not.toHaveAttribute('aria-current', 'true');
	await expect(nombres(page).nth(0)).toHaveText('Islabeya');
	await expect(nombres(page).nth(2)).toHaveText('Nuevos Tiempos');
	await page.getByRole('link', { name: 'Nombre' }).click();
	await expect(nombres(page).first()).toHaveText('ComboXpress');
});

test('paginación: 12 + 2, enlaces accesibles, página fuera de rango y reinicio al ordenar', async ({
	page,
}) => {
	await page.goto('/store-listing/');
	const pag = page.getByRole('navigation', { name: 'Paginación de tiendas' });
	await expect(pag.locator('[aria-current="page"]')).toContainText('1');
	await expect(
		pag.getByRole('link', { name: 'Página siguiente' })
	).toBeVisible();
	await pag.getByRole('link', { name: 'Página 2' }).click();
	await expect(page).toHaveURL(/pagina=2/);
	await expect(tarjetas(page)).toHaveCount(2);
	await expect(
		page
			.getByRole('navigation', { name: 'Paginación de tiendas' })
			.locator('[aria-current="page"]')
	).toContainText('2');
	await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
		'content',
		/noindex/
	);
	// Cambiar el orden vuelve a la primera página.
	await page.getByRole('link', { name: 'Más productos' }).click();
	await expect(page).not.toHaveURL(/pagina=/);
	await expect(tarjetas(page)).toHaveCount(12);
	// Una página inexistente muestra la última, no un error.
	const r = await page.goto('/store-listing/?pagina=99');
	expect(r.status()).toBe(200);
	await expect(tarjetas(page)).toHaveCount(2);
	await page.goto('/store-listing/?pagina=abc');
	await expect(tarjetas(page)).toHaveCount(12);
});

test('sin resultados: mensaje, enlace para ver todas y sin paginación', async ({
	page,
}) => {
	await page.goto('/store-listing/?buscar=zzzxqj');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.getByText('No encontramos tiendas')).toBeVisible();
	await expect(tarjetas(page)).toHaveCount(0);
	await expect(
		page.getByRole('navigation', { name: 'Paginación de tiendas' })
	).toHaveCount(0);
	await expect(page.getByLabel('Buscar tienda')).toHaveValue('zzzxqj');
	await page.getByRole('link', { name: 'Ver todas las tiendas' }).click();
	await expect(page).toHaveURL(/\/store-listing\/$/);
	await expect(tarjetas(page)).toHaveCount(12);
});

test('sin ninguna tienda: estado vacío sin buscador', async ({ page }) => {
	// La lista cacheada vacía durante dos minutos; se borra al acabar.
	wp('eval', "set_transient( 'islabeya_counts_stores', array(), 120 );");
	try {
		await page.goto('/store-listing/');
		await expect(page.getByText('Aún no hay tiendas')).toBeVisible();
		await expect(page.locator('.islabeya-stl__search')).toHaveCount(0);
		await expect(page.locator('h1')).toHaveCount(1);
		await expect(
			page.getByRole('link', { name: 'Volver al inicio' })
		).toBeVisible();
		const { violations } = await new AxeBuilder({ page })
			.withTags(WCAG)
			.include('main')
			.analyze();
		expect(violations.map((v) => v.id)).toEqual([]);
	} finally {
		wp('eval', 'islabeya_flush_header_stores();');
	}
});

test('axe: listado, página 2, búsqueda y sin resultados sin incumplimientos', async ({
	page,
}) => {
	for (const url of [
		'/store-listing/',
		'/store-listing/?pagina=2',
		'/store-listing/?buscar=comboxpress&orden=productos',
		'/store-listing/?buscar=zzzxqj',
	]) {
		await page.goto(url);
		const { violations } = await new AxeBuilder({ page })
			.withTags(WCAG)
			.include('main')
			.analyze();
		expect(
			violations.map(
				(v) =>
					`${url} ${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
			)
		).toEqual([]);
	}
});

test('teclado: foco visible en el campo, el orden y las tarjetas; reduced-motion sin desplazamiento', async ({
	page,
}) => {
	await page.goto('/store-listing/');
	for (const selector of [
		'#islabeya-stl-q',
		'.islabeya-stl__sortopt',
		'.islabeya-stores__cta',
	]) {
		await page.locator(selector).first().focus();
		const marca = await page
			.locator(selector)
			.first()
			.evaluate((el) => {
				const s = getComputedStyle(el);
				const anillo =
					s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0;
				return anillo || s.boxShadow !== 'none' ? 'visible' : 'ninguna';
			});
		expect(marca, selector).not.toBe('ninguna');
	}
	await page.emulateMedia({ reducedMotion: 'reduce' });
	await page.locator('.islabeya-stores__card').first().hover();
	const transform = await page
		.locator('.islabeya-stores__card')
		.first()
		.evaluate((el) => getComputedStyle(el).transform);
	expect(transform).toBe('none');
});

test('responsive: sin desbordes a 1440, 1024, 768 y 375 (y capturas si ISLABEYA_CAPTURAS)', async ({
	page,
}) => {
	const carpeta = process.env.ISLABEYA_CAPTURAS;
	for (const ancho of [1440, 1024, 768, 375]) {
		await page.setViewportSize({ width: ancho, height: 900 });
		for (const [nombre, url] of [
			['listado', '/store-listing/'],
			['vacio', '/store-listing/?buscar=zzzxqj'],
			['pagina2', '/store-listing/?pagina=2'],
		]) {
			await page.goto(url);
			const aviso = page.getByRole('button', { name: 'Cerrar aviso' });
			if (await aviso.isVisible()) {
				await aviso.click();
			}
			const sobra = await page.evaluate(
				() => document.documentElement.scrollWidth - window.innerWidth
			);
			expect(sobra, `${nombre} a ${ancho}`).toBeLessThanOrEqual(0);
			if (carpeta) {
				await page.screenshot({
					path: `${carpeta}/wpc-${nombre}-${ancho}.png`,
					fullPage: true,
				});
			}
		}
	}
});

test('portada: la sección Tiendas conserva sus tarjetas', async ({ page }) => {
	await page.goto('/');
	const seccion = page.locator('#tiendas');
	await expect(
		seccion.locator('.islabeya-stores__card').first()
	).toBeVisible();
	await expect(seccion.locator('.islabeya-stores__count')).toHaveCount(0);
	await expect(
		seccion.locator('h3.islabeya-stores__name').first()
	).toBeVisible();
});
