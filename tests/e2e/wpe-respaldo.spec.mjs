/**
 * WP-E: plantillas de respaldo (docs/pasos-wpe-respaldo.md). Blog y archivos de entradas, búsqueda sin tipo, autor,
 * ?author=N, REST de usuarios, adjuntos, entrada, axe y responsive (capturas si ISLABEYA_CAPTURAS apunta a una carpeta).
 * Crea entradas, categorías, adjuntos y una página de blog de prueba con WP-CLI y los borra al acabar.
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

test.describe.configure({ timeout: 240000, mode: 'serial' });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const TAG = `${Date.now()}`;
let d; // Datos de prueba.

const CREAR = `
$tag = '${TAG}';
$d = array( 'blog_public' => get_option( 'blog_public' ), 'page_for_posts' => get_option( 'page_for_posts' ), 'show_on_front' => get_option( 'show_on_front' ) );
update_option( 'blog_public', 1 ); // Con 0 WordPress pone noindex a todo.
$cat = wp_insert_term( "WPE Cat $tag", 'category' );
$vac = wp_insert_term( "WPE Vacia $tag", 'category' );
$d['cat'] = get_term( $cat['term_id'] )->slug;
$d['vac'] = get_term( $vac['term_id'] )->slug;
$d['posts'] = array();
for ( $i = 1; $i <= 11; $i++ ) {
	$d['posts'][] = wp_insert_post( array(
		'post_title'    => sprintf( 'WPE Entrada %s %02d', $tag, $i ),
		'post_content'  => '<p>Texto de la entrada de prueba ' . $i . '.</p><h2>Subtítulo</h2><p>Más texto para comprobar el formato de lectura.</p>',
		'post_excerpt'  => 1 === $i ? 'Extracto escrito a mano de la primera entrada.' : '',
		'post_status'   => 'publish',
		'post_category' => array( $cat['term_id'] ),
		'tags_input'    => array( "wpe-tag-$tag" ),
		'post_date'     => gmdate( 'Y-m-d H:i:s', time() - $i * DAY_IN_SECONDS ),
	) );
}
require_once ABSPATH . 'wp-admin/includes/image.php';
$src  = get_theme_file_path( 'assets/img/Desktop Wallpaper.webp' );
$up   = wp_upload_bits( "wpe-$tag.webp", null, file_get_contents( $src ) );
$d['att'] = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => "wpe-$tag", 'post_status' => 'inherit' ), $up['file'], $d['posts'][0] );
wp_update_attachment_metadata( $d['att'], wp_generate_attachment_metadata( $d['att'], $up['file'] ) );
set_post_thumbnail( $d['posts'][0], $d['att'] );
$up2 = wp_upload_bits( "wpe-huerfano-$tag.webp", null, file_get_contents( $src ) );
$d['orphan'] = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => "wpe-huerfano-$tag", 'post_status' => 'inherit' ), $up2['file'] );
$d['page'] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => "Novedades WPE $tag" ) );
update_option( 'show_on_front', 'page' ); // page_for_posts solo cuenta con la portada en modo página.
update_option( 'page_for_posts', $d['page'] );
$d['permalink'] = get_permalink( $d['posts'][0] );
$d['pageurl'] = get_permalink( $d['page'] );
$d['year'] = gmdate( 'Y/m', time() - DAY_IN_SECONDS );
$d['tagslug'] = "wpe-tag-$tag";
echo wp_json_encode( $d );`;

const BORRAR = `
$d = json_decode( '%DATA%', true );
foreach ( array_merge( $d['posts'], array( $d['att'], $d['orphan'], $d['page'] ) ) as $id ) {
	wp_delete_post( $id, true );
}
foreach ( array( 'cat', 'vac' ) as $k ) {
	$t = get_term_by( 'slug', $d[ $k ], 'category' );
	if ( $t ) { wp_delete_term( $t->term_id, 'category' ); }
}
$t = get_term_by( 'slug', $d['tagslug'], 'post_tag' );
if ( $t ) { wp_delete_term( $t->term_id, 'post_tag' ); }
update_option( 'blog_public', $d['blog_public'] );
update_option( 'page_for_posts', $d['page_for_posts'] );
update_option( 'show_on_front', $d['show_on_front'] );`;

test.beforeAll(() => {
	d = JSON.parse(wp('eval', CREAR));
});

test.afterAll(() => {
	try {
		wp('eval', BORRAR.replace('%DATA%', JSON.stringify(d)));
	} catch {
		/* ya no existía */
	}
});

test.beforeEach(({}, testInfo) => {
	test.skip(
		testInfo.project.name === 'movil',
		'El responsive se recorre dentro del test.'
	);
});

const robots = (page) =>
	page.locator('meta[name="robots"]').getAttribute('content');
const sinDesborde = (page) =>
	page.evaluate(
		() => document.documentElement.scrollWidth <= window.innerWidth
	);

test('blog (página de entradas): un h1, migas, tarjetas con miniatura, extracto y fecha, sin textos antiguos', async ({
	page,
}) => {
	await page.goto(d.pageurl);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText(`Novedades WPE ${TAG}`);
	await expect(page.getByRole('main')).toHaveCount(1);
	await expect(
		page
			.getByRole('navigation', { name: 'Ruta' })
			.locator('[aria-current="page"]')
	).toHaveText(`Novedades WPE ${TAG}`);
	await expect(page.locator('.islabeya-fb__card')).toHaveCount(10);
	await expect(page.locator('.islabeya-fb__media img')).toHaveCount(1);
	await expect(page.locator('.islabeya-fb__date').first()).toBeVisible();
	await expect(page.locator('.islabeya-fb__excerpt').first()).not.toBeEmpty();
	await expect(page.locator('body')).not.toContainText(/Cooming|Coming soon/i);
	await expect(page.locator('.woocommerce-pagination')).toBeVisible();
	expect(await robots(page)).not.toContain('noindex'); // El blog se indexa.
	await page.goto(`${d.pageurl}page/2/`);
	await expect(page.locator('.islabeya-fb__card')).toHaveCount(2); // 11 de prueba + «Hola mundo».
});

test('categoría con entradas se indexa; etiqueta y fecha llevan noindex; categoría vacía muestra el estado vacío', async ({
	page,
}) => {
	await page.goto(`/category/${d.cat}/`);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toContainText(`WPE Cat ${TAG}`);
	await expect(page.locator('.islabeya-fb__card')).toHaveCount(10);
	expect(await robots(page)).not.toContain('noindex');

	await page.goto(`/tag/${d.tagslug}/`);
	await expect(page.locator('.islabeya-fb__card').first()).toBeVisible();
	expect(await robots(page)).toContain('noindex');

	await page.goto(`/${d.year}/`);
	await expect(page.locator('.islabeya-fb__card').first()).toBeVisible();
	expect(await robots(page)).toContain('noindex');

	await page.goto(`/category/${d.vac}/`);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('.islabeya-empty__title')).toHaveText(
		'Aún no hay entradas'
	);
	await expect(page.locator('.islabeya-fb__card')).toHaveCount(0);
});

test('búsqueda sin tipo: con resultados (entradas, sin productos) y recomendación del catálogo', async ({
	page,
}) => {
	await page.goto(`/?s=${encodeURIComponent(`WPE Entrada ${TAG}`)}`);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toContainText('Resultados para');
	await expect(page.locator('.islabeya-fb__card')).toHaveCount(10);
	await expect(page.locator('.islabeya-pcard')).toHaveCount(0);
	const enlace = page.locator('.islabeya-fb__tip a');
	await expect(enlace).toHaveAttribute('href', /post_type=product/);
	await expect(enlace).toHaveAttribute('href', /s=WPE/);
	expect(await robots(page)).toContain('noindex');
});

test('búsqueda sin tipo y sin resultados: estado vacío con enlace al catálogo; la de productos sigue siendo el listado', async ({
	page,
}) => {
	await page.goto('/?s=zzzxqjkw');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('.islabeya-empty__title')).toHaveText(
		'No encontramos resultados'
	);
	const cta = page.getByRole('link', { name: 'Buscar en el catálogo' });
	await expect(cta).toHaveAttribute('href', /post_type=product/);
	await cta.click();
	await expect(page).toHaveURL(/post_type=product/);
	await expect(page.locator('.islabeya-listbar__title')).toContainText(
		'Resultados para'
	);
	// Búsqueda de productos con resultados: sigue con su rejilla.
	await page.goto('/?s=a&post_type=product');
	await expect(page.locator('.islabeya-listbar')).toBeVisible();
	await expect(page.locator('.islabeya-fb')).toHaveCount(0);
});

test('autor: vendedor con tienda va a /store/<slug>/; quien no es vendedor da 404 con noindex', async ({
	page,
	request,
}) => {
	const r = await request.get('/author/comboxpress/', { maxRedirects: 0 });
	expect(r.status()).toBe(301);
	expect(r.headers().location).toMatch(/\/store\/comboxpress\/$/);
	await page.goto('/author/comboxpress/');
	await expect(page).toHaveURL(/\/store\/comboxpress\/$/);

	for (const slug of ['admin', 'maria']) {
		const n = await page.goto(`/author/${slug}/`);
		expect(n.status()).toBe(404);
		await expect(page.locator('h1')).toHaveText(
			'No encontramos esta página'
		);
		expect(await robots(page)).toContain('noindex');
		await expect(page.locator('body')).not.toContainText(slug);
	}
});

test('?author=N: no revela el nombre de usuario (404 o tienda)', async ({
	page,
	request,
}) => {
	const adm = await request.get('/?author=1', { maxRedirects: 0 });
	expect(adm.status()).toBe(404);
	expect(adm.headers().location ?? '').not.toContain('admin');
	const n = await page.goto('/?author=1');
	expect(n.status()).toBe(404);
	expect(page.url()).not.toContain('/author/');
	const ven = await request.get('/?author=2', { maxRedirects: 0 });
	expect(ven.status()).toBe(301);
	expect(ven.headers().location).toMatch(/\/store\/comboxpress\/$/);
	const inex = await request.get('/?author=999999', { maxRedirects: 0 });
	expect(inex.status()).toBe(404);
});

test('REST: visitantes no ven la lista ni la ficha de usuarios', async ({
	request,
}) => {
	for (const ruta of [
		'/wp-json/wp/v2/users',
		'/wp-json/wp/v2/users/1',
		'/?rest_route=/wp/v2/users',
		'/wp-json/wp/v2/users?search=admin',
	]) {
		const r = await request.get(ruta);
		expect(r.status(), ruta).toBe(404);
		expect(await r.text(), ruta).not.toContain('"slug":"admin"');
	}
	// El resto de REST sigue abierto.
	expect((await request.get('/wp-json/')).status()).toBe(200);
	expect((await request.get('/wp-json/wp/v2/posts')).status()).toBe(200);
});

test('adjunto: con entrada padre publicada va a ella; huérfano da 404', async ({
	page,
	request,
}) => {
	const r = await request.get(`/?attachment_id=${d.att}`, {
		maxRedirects: 0,
	});
	expect(r.status()).toBe(301);
	expect(r.headers().location).toBe(d.permalink);
	await page.goto(`/?attachment_id=${d.att}`);
	await expect(page).toHaveURL(d.permalink);
	const n = await page.goto(`/?attachment_id=${d.orphan}`);
	expect(n.status()).toBe(404);
	await expect(page.locator('h1')).toHaveText('No encontramos esta página');
});

test('entrada: un h1, migas, fecha, miniatura, contenido, sin autor ni comentarios', async ({
	page,
}) => {
	await page.goto(d.permalink);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText(`WPE Entrada ${TAG} 01`);
	await expect(page.getByRole('main')).toHaveCount(1);
	const migas = page.getByRole('navigation', { name: 'Ruta' });
	await expect(migas.getByRole('link', { name: 'Inicio' })).toBeVisible();
	await expect(migas.getByRole('link', { name: /Novedades WPE/ })).toBeVisible();
	await expect(migas.locator('[aria-current="page"]')).toHaveText(
		`WPE Entrada ${TAG} 01`
	);
	await expect(page.locator('.islabeya-fb__hero')).toBeVisible();
	await expect(page.locator('.islabeya-doc time')).toBeVisible();
	await expect(page.locator('.islabeya-doc h2')).toHaveText('Subtítulo');
	await expect(page.locator('#respond, .comment-form')).toHaveCount(0);
	expect(await page.content()).not.toContain('/author/');
	expect(await robots(page)).not.toContain('noindex');
});

test('axe (WCAG 2.2 AA) en blog, categoría, búsqueda vacía y entrada', async ({
	page,
}) => {
	for (const url of [
		d.pageurl,
		`/category/${d.cat}/`,
		`/category/${d.vac}/`,
		'/?s=zzzxqjkw',
		d.permalink,
	]) {
		await page.goto(url);
		// EX01: el aviso a visitantes de la REF (revoca DV-01 C1 solo ahí) queda fuera.
		const r = await new AxeBuilder({ page })
			.withTags(WCAG)
			.exclude('#islabeya-tip')
			.analyze();
		expect(
			r.violations.map((v) => `${url} ${v.id}: ${v.nodes[0].html}`),
			url
		).toEqual([]);
	}
});

test('responsive: sin desbordes a 1440, 1024, 768 y 375 (y capturas si ISLABEYA_CAPTURAS)', async ({
	page,
}) => {
	test.setTimeout(900000); // 20 páginas en un sitio local lento.
	const carpeta = process.env.ISLABEYA_CAPTURAS;
	for (const ancho of [1440, 1024, 768, 375]) {
		await page.setViewportSize({ width: ancho, height: 900 });
		for (const [nombre, url] of [
			['blog', d.pageurl],
			['busqueda', `/?s=${encodeURIComponent(`WPE Entrada ${TAG}`)}`],
			['vacio', '/?s=zzzxqjkw'],
			['entrada', d.permalink],
			['404-autor', '/author/admin/'],
		]) {
			await page.goto(url);
			expect(await sinDesborde(page), `${nombre} ${ancho}`).toBe(true);
			if (carpeta) {
				await page.screenshot({
					path: `${carpeta}/${nombre}-${ancho}.png`,
					fullPage: true,
				});
			}
		}
	}
});
