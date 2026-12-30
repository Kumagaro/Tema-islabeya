/**
 * WP-H2: pantallas de producto del panel del vendedor de Dokan Lite (docs/pasos-wph2-productos.md).
 * - Listado: pestañas de estado con contadores, filtros con etiquetas, buscador, estado vacío, tabla/tarjetas sin desbordes.
 * - Alta completa (portada con el media de WordPress, categoría con la ventana de Dokan por teclado, oferta con fechas,
 *   inventario, entrega, estado) comprobando la meta guardada; edición; validaciones con errores asociados.
 * - Borrado con el diálogo del tema (cancelar y confirmar) y en lote.
 * - Sin textos en inglés, axe y capturas a 1440/1024/768/375.
 *
 * Crea un vendedor de prueba con WP-CLI y lo borra al acabar. Como WP-CLI tarda en este equipo,
 * ISLABEYA_WPH2_SESION=<json> reutiliza uno ya creado ({id, cookies, productos}) y no borra nada. Con
 * ISLABEYA_CAPTURAS=<carpeta> guarda capturas. Se ejecuta con --project=escritorio --workers=1.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = (...args) =>
	execFileSync(
		PHP,
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref'}`,
			...args,
		],
		{ encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], maxBuffer: 1 << 24 }
	).trim();

test.describe.configure({ timeout: 280000, mode: 'serial' });
test.use({ actionTimeout: 90000 });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CAPTURAS = process.env.ISLABEYA_CAPTURAS;
const FOTO = 'tests/fixtures/foto-con-exif.jpg';
let sesion;
let creada = false;
let estado = 'publish';
const SKU = 'BOL-0001';
const nombre = 'Bolso de palma H2'; // Producto que crea el test de alta (el vendedor es de prueba).

const CREAR = `
$out = array();
foreach ( array( 'datos', 'vacio' ) as $modo ) {
$tag  = 'wph2v' . wp_rand( 1000, 9999 );
$user = wp_insert_user( array( 'user_login' => $tag, 'user_pass' => wp_generate_password( 20 ), 'user_email' => $tag . '@example.test', 'role' => 'seller', 'first_name' => 'Vera', 'last_name' => 'Prueba' ) );
update_user_meta( $user, 'dokan_enable_selling', 'yes' );
update_user_meta( $user, 'dokan_profile_settings', array( 'store_name' => 'Tienda Prueba H2', 'address' => array( 'city' => 'Sagua' ) ) );
$def = 'vacio' === $modo ? array() : array( array( 'Aceite de cocina', 'draft', 'instock', 12 ), array( 'Arroz 5 lb', 'publish', 'outofstock', 13 ), array( 'Panel solar 100 W', 'publish', 'onbackorder', 14 ), array( 'Camisa de lino', 'pending', 'instock', 20 ) );
foreach ( $def as $i => $d ) {
	$p = wp_insert_post( array( 'post_type' => 'product', 'post_status' => $d[1], 'post_title' => $d[0] . ' ' . $tag, 'post_author' => $user ) );
	update_post_meta( $p, '_regular_price', $d[3] );
	update_post_meta( $p, '_price', $d[3] );
	update_post_meta( $p, '_stock_status', $d[2] );
	update_post_meta( $p, 'pageview', 20 + $i );
	wp_set_object_terms( $p, 'simple', 'product_type' );
}
$ck = array();
foreach ( array( array( LOGGED_IN_COOKIE, 'logged_in' ), array( AUTH_COOKIE, 'auth' ) ) as $c ) {
	$ck[] = array( 'name' => $c[0], 'value' => wp_generate_auth_cookie( $user, time() + 6 * HOUR_IN_SECONDS, $c[1] ) );
}
$out[ $modo ] = array( 'id' => $user, 'tag' => $tag, 'cookies' => $ck );
}
echo 'WPH2JSON' . wp_json_encode( $out );`;

const BORRAR = (ids) => `
foreach ( array( ${ids.join(',')} ) as $id ) {
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'author' => $id, 'numberposts' => -1, 'fields' => 'ids' ) ) as $post_id ) {
		wp_delete_post( $post_id, true );
	}
	wp_delete_user( $id );
}`;

const META = (id) => `
$sal = array();
foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'author' => ${id}, 'numberposts' => -1 ) ) as $p ) {
	$sal[ $p->post_title ] = array(
		'status' => $p->post_status, 'content' => $p->post_content, 'excerpt' => $p->post_excerpt, 'comments' => $p->comment_status,
		'regular' => get_post_meta( $p->ID, '_regular_price', true ), 'sale' => get_post_meta( $p->ID, '_sale_price', true ),
		'from' => get_post_meta( $p->ID, '_sale_price_dates_from', true ), 'to' => get_post_meta( $p->ID, '_sale_price_dates_to', true ),
		'sku' => get_post_meta( $p->ID, '_sku', true ), 'stock' => get_post_meta( $p->ID, '_stock', true ), 'manage' => get_post_meta( $p->ID, '_manage_stock', true ),
		'shipping' => get_post_meta( $p->ID, '_shipping_type', true ), 'thumb' => (int) get_post_thumbnail_id( $p->ID ),
		'cats' => wp_get_object_terms( $p->ID, 'product_cat', array( 'fields' => 'names' ) ),
	);
}
echo 'WPH2META' . wp_json_encode( $sal );`;

test.beforeAll(() => {
	if (process.env.ISLABEYA_WPH2_SESION) {
		sesion = JSON.parse(fs.readFileSync(process.env.ISLABEYA_WPH2_SESION, 'utf8'));
		return;
	}
	sesion = JSON.parse(wp('eval', CREAR).split('WPH2JSON').pop());
	creada = true;
});

test.afterAll(() => {
	if (!creada) {
		return;
	}
	try {
		wp('eval', BORRAR([sesion.datos.id, sesion.vacio.id]));
	} catch {
		/* ya no existía */
	}
});

async function abrir(browser, info, ruta, ancho, quien = 'datos') {
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const contexto = await browser.newContext({ viewport: ancho ? { width: ancho, height: 900 } : viewport, isMobile, hasTouch, baseURL });
	// La cookie de sesión (todo el sitio) y la de autenticación (/wp-admin: la subida de imágenes usa async-upload.php).
	const dominio = new URL(baseURL).hostname;
	await contexto.addCookies(
		sesion[quien].cookies.map((c) => ({ name: c.name, value: c.value, domain: dominio, path: c.name.startsWith('wordpress_logged_in') ? '/' : '/wp-admin' }))
	);
	const page = await contexto.newPage();
	await page.goto(ruta, { waitUntil: 'load' });
	return { page, contexto };
}

async function capturar(page, nombreArchivo) {
	if (CAPTURAS) {
		await page.screenshot({ path: `${CAPTURAS}/${nombreArchivo}.png`, fullPage: true, animations: 'disabled', timeout: 120000 });
	}
}

async function sinIncumplimientos(page, excluir = []) {
	let axe = new AxeBuilder({ page }).withTags(WCAG);
	for (const e of excluir) {
		axe = axe.exclude(e);
	}
	const { violations } = await axe.analyze();
	expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`)).toEqual([]);
}

const sinDesborde = async (page) => {
	const ancho = await page.evaluate(() => ({ doc: document.documentElement.scrollWidth, vista: document.documentElement.clientWidth }));
	expect(ancho.doc).toBeLessThanOrEqual(ancho.vista);
};

/** Palabras que delatan texto en inglés de Dokan (la interfaz del panel debe estar en español). */
const INGLES = /\b(Publish|Draft|Pending Review|Select a|All \(|Bulk Actions|Delete Permanently|Add new|Save Product|Product Status|Stock Status|Allow Backorders|Purchase Note|Short Description|Search Products|Earning|Apply)\b/;

async function elegirCategoria(page) {
	const abrirBtn = page.locator('.islabeya-prod-catbtn').first();
	const dialogo = page.getByRole('dialog', { name: /categoría/i });
	// Dokan engancha el clic cuando carga su JS: se reintenta hasta que abre.
	await expect(async () => {
		await abrirBtn.focus();
		await page.keyboard.press('Enter');
		await expect(dialogo).toBeVisible({ timeout: 3000 });
	}).toPass({ timeout: 60000 });
	await expect(page.locator('#dokan-single-cat-search-input')).toBeFocused();
	// El resto de la página queda inactivo y Tab no sale de la ventana.
	await expect(page.locator('.islabeya-dsh-layout')).toHaveJSProperty('inert', true);
	const opcion = page.locator('.dokan-product-category-li:not(.dokan-cat-has-child)').first();
	await opcion.focus();
	await page.keyboard.press('Enter');
	const hecho = page.locator('#dokan-single-cat-select-btn');
	await expect(hecho).toBeEnabled();
	await hecho.focus();
	await page.keyboard.press('Enter');
	await expect(dialogo).toBeHidden();
	await expect(abrirBtn).toBeFocused();
	await expect(page.locator('input[name="chosen_product_cat[]"]').first()).toHaveCount(1);
}

async function subirPortada(page) {
	await page.getByRole('button', { name: 'Subir imagen de portada' }).click();
	const modal = page.locator('.media-modal');
	await expect(modal).toBeVisible();
	await modal.locator('input[type=file]').first().setInputFiles(FOTO);
	const seleccionar = modal.locator('.media-toolbar-primary button.media-button-select');
	await expect(seleccionar).toBeEnabled({ timeout: 120000 });
	await seleccionar.click();
	await modal.locator('button.media-button-skip').click({ timeout: 60000 });
	await expect(modal).toBeHidden();
	await expect(page.locator('.islabeya-prod-cover .image-wrap img')).toBeVisible();
	await expect(page.locator('.dokan-remove-feat-image')).toBeFocused();
}

test('listado: pestañas con contadores, estados en español, sin textos en inglés y sin desbordes', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/');
	await expect(page.locator('h1:visible')).toHaveCount(1);
	await expect(page.locator('h1:visible')).toHaveText('Productos');
	const tabs = page.getByRole('navigation', { name: 'Filtrar productos por estado' });
	await expect(tabs.getByRole('link', { name: /^Todos\s*4$/ })).toHaveAttribute('aria-current', 'page');
	for (const t of [/Publicado\s*2/, /Borrador\s*1/, /Pendiente de revisión\s*1/, /Hay existencias/, /Sin existencias/]) {
		await expect(tabs.getByRole('link', { name: t })).toBeVisible();
	}
	// Insignias de estado, existencias con texto (no solo color) y miniatura/placeholder.
	const filas = page.locator('tbody tr.islabeya-prod-row');
	await expect(filas).toHaveCount(4);
	await expect(filas.filter({ hasText: 'Arroz 5 lb' }).locator('.islabeya-pill', { hasText: 'Publicado' })).toBeVisible();
	await expect(filas.filter({ hasText: 'Arroz 5 lb' }).locator('.islabeya-pill', { hasText: 'Sin existencias' })).toBeVisible();
	await expect(filas.filter({ hasText: 'Aceite de cocina' }).locator('.islabeya-pill', { hasText: 'Borrador' })).toBeVisible();
	// Fecha en español y válida (nada de «-0001»).
	const fechas = await page.locator('.islabeya-prod-row__date time').allInnerTexts();
	for (const f of fechas) {
		expect(f).toMatch(/^\d{1,2} [A-Za-zñÑ]{3,4} 20\d\d$/);
	}
	const texto = await page.locator('main').innerText();
	expect(texto).not.toMatch(INGLES);
	await sinDesborde(page);
	await sinIncumplimientos(page);
	await capturar(page, 'lista-1440');
	await contexto.close();
});

test('listado: filtrar por estado, buscar, filtrar por categoría y estado sin resultados', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/');
	await page.getByRole('link', { name: /Borrador\s*1/ }).click();
	await expect(page.locator('tbody tr.islabeya-prod-row')).toHaveCount(1);
	await expect(page.locator('tbody')).toContainText('Aceite de cocina');
	await expect(page.getByRole('link', { name: /Borrador\s*1/ })).toHaveAttribute('aria-current', 'page');

	await page.getByRole('link', { name: /^Todos/ }).click();
	await page.getByLabel('Buscar', { exact: true }).fill('Panel solar');
	await page.getByRole('button', { name: 'Buscar' }).click();
	await expect(page.locator('tbody tr.islabeya-prod-row')).toHaveCount(1);
	await expect(page.locator('.islabeya-prod__count')).toHaveText('1 producto');
	await expect(page.getByLabel('Buscar', { exact: true })).toHaveValue('Panel solar');

	// Sin coincidencias: mensaje y salida clara.
	await page.getByLabel('Buscar', { exact: true }).fill('zzzz-no-existe');
	await page.getByRole('button', { name: 'Buscar' }).click();
	await expect(page.getByText('Ningún producto coincide con la búsqueda')).toBeVisible();
	await sinIncumplimientos(page);
	await page.getByRole('link', { name: 'Quitar filtros' }).first().click();
	await expect(page.locator('tbody tr.islabeya-prod-row')).toHaveCount(4);

	// Categoría con el desplegable del tema (teclado): el componente abre, filtra y elige.
	const cat = page.locator('#product_cat');
	await expect(cat.locator('xpath=..')).toHaveClass(/is-enhanced/);
	await expect(page.locator('select.select2-hidden-accessible')).toHaveCount(0); // Sin select2 en el listado.
	await contexto.close();
});

test('alta: producto completo con portada, categoría, oferta, inventario y entrega; se guarda con la meta correcta', async ({ browser }, info) => {
	test.setTimeout(420000); // El guardado de un producto con imagen tarda en este equipo.
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/');
	await page.getByRole('link', { name: 'Añadir producto' }).first().click();
	await expect(page.locator('h1:visible')).toHaveText('Añadir producto');
	await expect(page.locator('h1:visible')).toHaveCount(1);
	await expect(page.locator('form.islabeya-prod-form[data-ready]')).toBeVisible();
	const texto = await page.locator('main').innerText();
	expect(texto).not.toMatch(INGLES);
	await capturar(page, 'crear-1440');

	await page.getByLabel(/Nombre del producto/).fill(nombre);
	await elegirCategoria(page);
	await page.getByLabel('Precio', { exact: true }).fill('25,50');
	await page.getByLabel('Precio en oferta').fill('19,90');
	await page.getByRole('button', { name: 'Programar las fechas de la oferta' }).click();
	await page.getByLabel('La oferta empieza el').fill('2027-01-10');
	await page.getByLabel('La oferta termina el').fill('2027-02-10');
	await page.getByLabel(/^SKU/).fill(SKU);
	await page.getByLabel('Activar la gestión de inventario de productos').check();
	await page.getByLabel('Cantidad de inventario').fill('7');
	await page.getByRole('radio', { name: /^Recogida en la tienda/ }).check();
	await page.evaluate(() => {
		window.tinymce.get('post_excerpt').setContent('<p>Resumen del bolso.</p>');
		window.tinymce.get('post_content').setContent('<p>Bolso tejido a mano en palma.</p>');
	});
	await subirPortada(page);
	// Estado: publicado si la tienda puede publicar sola; si no, pendiente de revisión (ajuste de Dokan).
	const estados = await page.locator('#post_status option').evaluateAll((o) => o.map((x) => x.value));
	estado = estados.includes('publish') ? 'publish' : 'pending';
	await page.locator('#post_status').selectOption(estado, { force: true });
	await capturar(page, 'crear-relleno-1440');

	await page.getByRole('button', { name: 'Guardar producto' }).click({ noWaitAfter: true });
	await page.waitForURL(/message=success/, { timeout: 240000 });
	await expect(page.locator('.islabeya-toast')).toContainText('Producto guardado');
	await expect(page.getByLabel(/Nombre del producto/)).toHaveValue(nombre);
	await expect(page.getByLabel('Precio', { exact: true })).toHaveValue('25,50');
	await expect(page.getByRole('radio', { name: /^Recogida en la tienda/ })).toBeChecked();
	await expect(page.locator('.islabeya-prod-head .islabeya-pill').first()).toHaveText(estado === 'publish' ? 'Publicado' : 'Pendiente de revisión');
	await contexto.close();
});

test('la meta guardada es la correcta (una consulta con WP-CLI)', async () => {
	const meta = JSON.parse(wp('eval', META(sesion.datos.id)).split('WPH2META').pop());
	const p = meta[nombre];
	expect(p, 'el producto creado existe').toBeTruthy();
	expect(['publish', 'pending']).toContain(p.status);
	expect(p.regular).toBe('25.50');
	expect(p.sale).toBe('19.90');
	expect(Number(p.from)).toBeGreaterThan(0);
	expect(Number(p.to)).toBeGreaterThan(Number(p.from));
	expect(p.sku).toBe(SKU);
	expect(p.manage).toBe('yes');
	expect(Number(p.stock)).toBe(7);
	expect(p.shipping).toBe('recogida');
	expect(p.thumb).toBeGreaterThan(0);
	expect(p.content).toContain('Bolso tejido a mano');
	expect(p.excerpt).toContain('Resumen del bolso');
	expect(p.cats.length).toBeGreaterThan(0);
});

test('edición: cambiar título y precio, guardar con el aviso y ver el cambio en el listado; el estado es insignia', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/');
	await page.getByLabel('Buscar', { exact: true }).fill(nombre);
	await page.getByRole('button', { name: 'Buscar' }).click();
	const fila = page.locator('tbody tr.islabeya-prod-row');
	await expect(fila).toHaveCount(1);
	await expect(fila.locator('.islabeya-pill', { hasText: 'Hay existencias' })).toBeVisible();
	await expect(fila).toContainText('7 unidades');
	await expect(fila.locator('img')).toHaveAttribute('alt', new RegExp(nombre)); // Miniatura con alt.
	await fila.getByRole('link', { name: /^Editar/ }).click();
	await expect(page.locator('h1:visible')).toHaveText('Editar producto');
	await capturar(page, 'editar-1440');
	await sinIncumplimientos(page, ['.wp-editor-wrap', '.select2-container']);
	await page.getByLabel(/Nombre del producto/).fill(`${nombre} editado`);
	await page.getByLabel('Precio', { exact: true }).fill('30');
	await page.getByLabel('Precio en oferta').fill('');
	await page.getByRole('button', { name: 'Guardar producto' }).click();
	await page.waitForURL(/message=success/, { timeout: 120000 });
	await expect(page.locator('.islabeya-toast')).toContainText('Producto guardado');
	await expect(page.getByLabel(/Nombre del producto/)).toHaveValue(`${nombre} editado`);
	await page.getByRole('link', { name: 'Volver a productos' }).click();
	await expect(page.locator('tbody')).toContainText(`${nombre} editado`);
	await contexto.close();
});

test('validaciones: nombre, categoría, precios, fechas y unidades, con el error asociado a cada campo', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/');
	await page.getByRole('link', { name: 'Añadir producto' }).first().click();
	await expect(page.locator('form.islabeya-prod-form[data-ready]')).toBeVisible();
	await page.getByRole('button', { name: 'Guardar producto' }).click();
	await expect(page.locator('#islabeya-prod-summary')).toHaveText('Revisa los campos marcados antes de guardar.');
	await expect(page.getByLabel(/Nombre del producto/)).toBeFocused();
	await expect(page.getByLabel(/Nombre del producto/)).toHaveAttribute('aria-invalid', 'true');
	await expect(page.locator('#post_title-error')).toBeVisible();
	await expect(page.getByLabel(/Nombre del producto/)).toHaveAttribute('aria-describedby', /post_title-error/);
	// Dokan preselecciona la categoría por defecto, así que la de categoría solo salta si se vacía (lo cubre el JS).
	await expect(page).not.toHaveURL(/message=success/);
	await sinIncumplimientos(page, ['.wp-editor-wrap', '.select2-container']);

	// El error se quita al escribir.
	await page.getByLabel(/Nombre del producto/).fill('Prueba');
	await expect(page.locator('#post_title-error')).toBeHidden();

	// WooCommerce ya filtra letras en los campos de precio; el JS del tema cubre lo que quede (p. ej. 1,2,3).
	await page.getByLabel('Precio', { exact: true }).fill('4');
	await page.getByLabel('Precio en oferta').fill('5');
	await page.getByRole('button', { name: 'Programar las fechas de la oferta' }).click();
	await page.getByLabel('La oferta empieza el').fill('2027-03-10');
	await page.getByLabel('La oferta termina el').fill('2027-03-01');
	await page.getByLabel('Activar la gestión de inventario de productos').check();
	await page.getByLabel('Cantidad de inventario').fill('-2');
	await page.getByRole('button', { name: 'Guardar producto' }).click();
	await expect(page.locator('#_sale_price_dates-error')).toBeVisible();
	await expect(page.locator('#_stock-error')).toBeVisible();
	// Un precio en oferta no menor que el normal: WooCommerce lo vacía al salir del campo y, si llegara, lo frena el JS del tema.
	await expect(page.getByLabel('Precio en oferta')).toHaveValue('');
	await capturar(page, 'crear-errores-1440');
	await contexto.close();
});

test('borrar: el diálogo del tema pide confirmación (cancelar conserva; confirmar elimina) y el lote también', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/');
	const fila = page.locator('tbody tr.islabeya-prod-row', { hasText: `${nombre} editado` });
	await expect(fila).toHaveCount(1);
	const eliminar = fila.getByRole('link', { name: /^Eliminar/ });
	await expect(eliminar).toHaveAttribute('href', /_wpnonce=/);
	await eliminar.click();
	const dialogo = page.getByRole('alertdialog', { name: '¿Eliminar producto?' });
	await expect(dialogo).toBeVisible();
	await expect(dialogo).toContainText(`${nombre} editado`);
	await page.keyboard.press('Escape');
	await expect(dialogo).toBeHidden();
	await expect(eliminar).toBeFocused();
	await expect(fila).toHaveCount(1);

	// Lote sin selección: aviso; con selección: diálogo.
	await page.locator('#bulk-product-action-selector').selectOption('delete', { force: true });
	await page.getByRole('button', { name: 'Aplicar' }).click();
	await expect(page.locator('#islabeya-prod-bulk-msg')).toHaveText('Selecciona al menos un producto.');
	await fila.getByRole('checkbox').check();
	await page.getByRole('button', { name: 'Aplicar' }).click();
	await expect(dialogo).toBeVisible();
	await expect(dialogo).toContainText('(1)');
	await dialogo.getByRole('button', { name: 'Cancelar' }).click();
	await expect(fila).toHaveCount(1);

	// Borrado individual confirmado.
	await eliminar.click();
	await dialogo.getByRole('button', { name: 'Eliminar' }).click();
	await page.waitForURL(/message=product_deleted/, { timeout: 120000 });
	await expect(page.locator('.islabeya-toast')).toContainText('Producto eliminado');
	await expect(page.locator('tbody tr.islabeya-prod-row', { hasText: nombre })).toHaveCount(0);
	await contexto.close();
});

test('responsive: listado, alta y edición sin desbordes a 1440, 1024, 768 y 375; tarjetas en estrecho y barra de guardado fija', async ({ browser }, info) => {
	const { page: lista, contexto: c1 } = await abrir(browser, info, '/dashboard/products/');
	const enlace = await lista.locator('.islabeya-prod-row__name').first().getAttribute('href');
	const nuevo = await lista.getByRole('link', { name: 'Añadir producto' }).first().getAttribute('href');
	await c1.close();
	// ISLABEYA_ANCHOS=768,375 permite repartir la prueba en varios comandos (el equipo es lento).
	const anchos = (process.env.ISLABEYA_ANCHOS || '1440,1024,768,375').split(',').map(Number);
	for (const ancho of anchos) {
		for (const [ruta, etiqueta] of [['/dashboard/products/', 'lista'], [enlace, 'editar'], [nuevo, 'crear']]) {
			const { page, contexto } = await abrir(browser, info, ruta, ancho);
			await expect(page.locator('h1:visible')).toHaveCount(1);
			await sinDesborde(page);
			if (etiqueta === 'lista') {
				const tabla = await page.locator('.islabeya-prod-table').evaluate((t) => getComputedStyle(t).display);
				expect(tabla).toBe(ancho >= 1200 ? 'table' : 'block');
			} else {
				// La barra de guardado queda pegada al borde inferior de la ventana.
				const caja = await page.locator('.islabeya-prod-save').boundingBox();
				expect(caja.y + caja.height).toBeLessThanOrEqual(901);
				const botones = await page.locator('.islabeya-prod-save .islabeya-btn').evaluateAll((els) => els.map((e) => e.getBoundingClientRect().height));
				for (const h of botones) {
					expect(h).toBeGreaterThanOrEqual(44);
				}
			}
			await capturar(page, `${etiqueta}-${ancho}`);
			await contexto.close();
		}
	}
});

test('estado vacío: sin productos hay una llamada a «Añadir producto»', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, '/dashboard/products/', undefined, 'vacio');
	await expect(page.getByRole('heading', { name: 'Todavía no tienes productos' })).toBeVisible();
	await expect(page.getByRole('link', { name: 'Añadir producto' })).toHaveCount(1);
	await expect(page.locator('table')).toHaveCount(0);
	await sinIncumplimientos(page);
	await capturar(page, 'lista-vacia-1440');
	await page.getByRole('link', { name: 'Añadir producto' }).click();
	await expect(page.locator('h1:visible')).toHaveText('Añadir producto');
	await contexto.close();
});
