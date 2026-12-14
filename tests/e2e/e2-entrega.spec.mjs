/**
 * Entrega v2, paquete E2: interfaz del vendedor para el domicilio (docs/pasos-entrega-v2-e2.md).
 * - Formulario de producto: tipo «Recogida en la tienda», avisos, interruptor de domicilio, provincias (solo cabecera y
 *   con municipios), costo y plazo por nivel, vista previa, errores por campo, guardado y metas.
 * - Ajustes de la tienda: tarifas por provincia y municipio, filas, selectores dependientes, vista previa, errores y
 *   guardado.
 * - axe, sin desbordes a 1440/1024/768/375 y capturas.
 *
 * Datos: ISLABEYA_E2_SESION=<json> (lo crea tests/tmp-e2/fixtures.php: vendedor A con dirección completa y B sin ella).
 * Los tests encadenan estado (el producto guardado del primero se usa en los siguientes): un test por comando con
 * `--workers=1 -g "<título>"`. ISLABEYA_CAPTURAS=<carpeta> guarda capturas; ISLABEYA_ANCHOS=375 limita los anchos.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';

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
		{
			encoding: 'utf8',
			stdio: ['ignore', 'pipe', 'ignore'],
			maxBuffer: 1 << 24,
		}
	).trim();

test.describe.configure({ timeout: 280000, mode: 'serial' });
test.use({ actionTimeout: 60000 });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CAPTURAS = process.env.ISLABEYA_CAPTURAS;
const sesion = JSON.parse(
	fs.readFileSync(
		process.env.ISLABEYA_E2_SESION || 'tests/tmp-e2/sesion.json',
		'utf8'
	)
);
const TIENDA = '/dashboard/settings/store/';

async function abrir(browser, info, quien, ruta, ancho) {
	const { viewport, baseURL } = info.project.use;
	const contexto = await browser.newContext({
		viewport: ancho ? { width: ancho, height: 900 } : viewport,
		baseURL,
	});
	const dominio = new URL(baseURL).hostname;
	await contexto.addCookies(
		sesion[quien].cookies.map((c) => ({
			name: c.name,
			value: c.value,
			domain: dominio,
			path: c.name.startsWith('wordpress_logged_in') ? '/' : '/wp-admin',
		}))
	);
	const page = await contexto.newPage();
	await page.goto(ruta, { waitUntil: 'load' });
	return { page, contexto };
}

async function abrirProducto(browser, info, quien, ancho) {
	const { page, contexto } = await abrir(
		browser,
		info,
		quien,
		'/dashboard/products/',
		ancho
	);
	const enlace = await page
		.locator('.islabeya-prod-row__name')
		.first()
		.getAttribute('href');
	await contexto.close();
	return abrir(browser, info, quien, enlace, ancho);
}

async function capturar(page, nombre, elemento) {
	if (CAPTURAS) {
		await (elemento || page).screenshot({
			path: `${CAPTURAS}/${nombre}.png`,
			...(elemento ? {} : { fullPage: true }),
			animations: 'disabled',
			timeout: 120000,
		});
	}
}

async function sinIncumplimientos(page, excluir = []) {
	let axe = new AxeBuilder({ page }).withTags(WCAG);
	for (const e of excluir) {
		axe = axe.exclude(e);
	}
	const { violations } = await axe.analyze();
	expect(
		violations.map(
			(v) =>
				`${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
		)
	).toEqual([]);
}

async function sinDesborde(page) {
	const ancho = await page.evaluate(() => ({
		doc: document.documentElement.scrollWidth,
		vista: document.documentElement.clientWidth,
	}));
	expect(ancho.doc).toBeLessThanOrEqual(ancho.vista);
}

async function elegir(page, id, texto) {
	await page.locator(`#${id}-button`).click();
	await page.getByRole('option', { name: texto, exact: true }).click();
}

const prov = (page, nombre) =>
	page
		.locator('#islabeya-ent-panel .islabeya-ent-provs')
		.first()
		.getByRole('checkbox', { name: nombre, exact: true });
const zona = (page, nombre) =>
	page.locator('[data-ent-zone]', { has: page.getByRole('heading', { name: nombre, exact: true }) });

test.beforeAll(() => {
	test.skip(!sesion, 'Sin sesión');
});

test('producto: avisos, interruptor, provincias, costos, vista previa, errores y guardado', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrirProducto(browser, info, 'a');
	const bloque = page.locator('#islabeya-ent');
	await page.waitForSelector('#post[data-ready="true"]');
	await expect(page.locator('h1:visible')).toHaveCount(1);

	// Tres tipos de envío claros.
	const tipos = page.locator('.islabeya-prod-delivery .islabeya-prod-choice__text strong');
	await expect(tipos).toHaveText([
		'Envío gratuito',
		'Envío gratis a provincias asignadas',
		'Recogida en la tienda',
	]);
	await expect(bloque).toBeVisible();
	await expect(bloque).toContainText(
		'Sin domicilio, este producto solo se podrá recoger en tu tienda (Villa Clara, Santa Clara).'
	);
	await expect(page.locator('#islabeya-ent-nostore')).toHaveCount(0);

	// El bloque solo existe con «Recogida en la tienda»; lo oculto no se envía.
	await page.getByRole('radio', { name: /Envío gratuito/ }).check();
	await expect(bloque).toBeHidden();
	await expect(page.locator('#islabeya-ent-activo')).toBeDisabled();
	await page.getByRole('radio', { name: /Recogida en la tienda/ }).check();
	await expect(bloque).toBeVisible();

	// Interruptor.
	await expect(page.locator('#islabeya-ent-panel')).toBeHidden();
	await page.locator('#islabeya-ent-activo').check();
	await expect(page.locator('#islabeya-ent-panel')).toBeVisible();
	await expect(bloque).toContainText(
		'Si marcas una provincia, entregas a domicilio solo en su cabecera. Marca también los municipios donde entregas.'
	);
	await expect(bloque.locator('[data-ent-off]')).toBeHidden();
	const tema = await page.evaluate(() => window.islabeyaEntrega.tema);
	const preview = bloque.locator('[data-ent-preview-list] li');

	// Provincia = solo la cabecera, con costo y plazo heredados del tema.
	await prov(page, 'Villa Clara').check();
	const vc = zona(page, 'Villa Clara');
	await expect(vc).toBeVisible();
	await expect(vc).toContainText('Entregas a domicilio en la cabecera: Santa Clara.');
	await expect(preview).toHaveCount(1);
	await expect(preview.first()).toHaveText(
		`Un cliente en Santa Clara (cabecera), Villa Clara podrá recoger en tu tienda o pedir domicilio: no pagará nada y lo recibirá en ${tema.min} a ${tema.max} días.`
	);
	await expect(vc.locator('[data-ent-hint]').first()).toContainText(
		'Hereda de IslaBeya (valor por defecto)'
	);
	// Los municipios solo aparecen con «Añadir municipios».
	await expect(vc.locator('[data-ent-munis]')).toBeHidden();
	await vc.getByRole('radio', { name: 'Añadir municipios' }).check();
	await expect(vc.locator('[data-ent-munis]')).toBeVisible();

	// Costo y plazo de la provincia y de un municipio.
	await vc.locator('#ent-z' + sesion.vc + '-costo').fill('3,5');
	await vc.locator('#ent-z' + sesion.vc + '-min').fill('2');
	await vc.locator('#ent-z' + sesion.vc + '-max').fill('4');
	const muni = vc.locator('[data-ent-muni]').first();
	const muniId = await muni.getAttribute('data-ent-muni');
	await muni.check();
	await expect(vc.locator(`[data-ent-mrow="${muniId}"]`)).toBeVisible();
	await expect(preview).toHaveCount(2);
	await expect(preview.nth(1)).toContainText('pagará 3,50 EUR y lo recibirá en 2 a 4 días.');
	await expect(vc.locator(`#ent-m${muniId}-hint`)).toContainText(
		'Hereda de la provincia de este producto: 3,50 EUR · 2 a 4 días'
	);
	await vc.locator(`#ent-m${muniId}-costo`).fill('0');
	await vc.locator(`#ent-m${muniId}-min`).fill('1');
	await vc.locator(`#ent-m${muniId}-max`).fill('2');
	await expect(preview.nth(1)).toContainText('no pagará nada y lo recibirá en 1 a 2 días.');
	// Costo general del producto: lo hereda Holguín (que no tiene propio).
	await bloque.locator('#ent-g-costo').fill('6');
	await bloque.locator('#ent-g-min').fill('5');
	await bloque.locator('#ent-g-max').fill('7');
	await prov(page, 'Holguín').check();
	await expect(preview).toHaveCount(3);
	const filaHolguin = preview.filter({ hasText: 'Holguín' });
	await expect(filaHolguin).toHaveCount(1);
	await expect(filaHolguin).toContainText('pagará 6,00 EUR y lo recibirá en 5 a 7 días.');

	// La Habana no tiene cabecera: aviso y obligación de marcar municipios.
	await prov(page, 'La Habana').check();
	const hab = zona(page, 'La Habana');
	await expect(hab).toContainText('Esta provincia no tiene cabecera definida.');
	await expect(hab.getByRole('radio')).toHaveCount(0);
	await expect(hab.locator('[data-ent-munis]')).toBeVisible();
	await expect(bloque.locator('.islabeya-ent-preview__warn')).toContainText('no tiene cabecera definida');
	await capturar(page, 'producto-1440-lleno', bloque);

	// Errores por campo: costo inválido, plazo incompleto y La Habana sin municipios.
	await bloque.locator('#ent-g-costo').fill('abc');
	await vc.locator('#ent-z' + sesion.vc + '-max').fill('');
	await page.locator('#publish').click();
	await expect(bloque.locator('#ent-g-costo')).toHaveAttribute('aria-invalid', 'true');
	await expect(bloque.locator('#ent-g-costo-err')).toBeVisible();
	await expect(bloque.locator('#ent-g-costo')).toHaveAttribute('aria-describedby', /ent-g-costo-err/);
	await expect(vc.locator('#ent-z' + sesion.vc + '-max-err')).toContainText('plazo mínimo y el máximo');
	await expect(hab.locator('[id$="-munis-err"]')).toBeVisible();
	await expect(page.locator('#islabeya-prod-summary')).toBeVisible();
	await capturar(page, 'producto-1440-errores', bloque);
	// Los errores se quitan al corregir.
	await bloque.locator('#ent-g-costo').fill('6');
	await expect(bloque.locator('#ent-g-costo-err')).toBeHidden();
	await vc.locator('#ent-z' + sesion.vc + '-max').fill('4');
	await hab.locator('[data-ent-muni]').first().check();
	await expect(hab.locator('[id$="-munis-err"]')).toBeHidden();

	// Guardar con el envío normal de Dokan.
	await page.locator('#publish').click();
	await expect(page.locator('#islabeya-toast-region')).toContainText('Producto guardado', { timeout: 120000 });
	const meta = JSON.parse(
		wp(
			'eval',
			`echo wp_json_encode( array( 'meta' => json_decode( get_post_meta( ${sesion.a.product}, '_islabeya_domicilio', true ), true ), 'tipo' => get_post_meta( ${sesion.a.product}, '_shipping_type', true ) ) );`
		)
	);
	expect(meta.tipo).toBe('recogida');
	expect(meta.meta.costo).toBe(6);
	expect(meta.meta.dias_min).toBe(5);
	expect(meta.meta.zonas).toHaveLength(3);
	const zvc = meta.meta.zonas.find((z) => z.provincia === sesion.vc);
	expect(zvc.costo).toBe(3.5);
	expect(zvc.municipios).toEqual([Number(muniId)]);
	expect(zvc.tarifas[muniId]).toEqual({ costo: 0, dias_min: 1, dias_max: 2 });

	// El resolvedor de PHP da lo mismo que la vista previa.
	const res = JSON.parse(
		wp(
			'eval',
			`$p = ${sesion.a.product}; $vc = ${sesion.vc}; $c = islabeya_provincia_cabecera( $vc ); echo wp_json_encode( array( islabeya_domicilio_resolver( $p, $vc ), islabeya_domicilio_resolver( $p, $vc, ${muniId} ) ) );`
		)
	);
	expect(res[0].costo).toBe(3.5);
	expect(res[0].dias).toEqual({ min: 2, max: 4 });
	expect(res[1].costo).toBe(0);
	expect(res[1].dias).toEqual({ min: 1, max: 2 });

	// Al recargar el formulario sale con lo guardado.
	await page.reload({ waitUntil: 'load' });
	await expect(page.locator('#islabeya-ent-activo')).toBeChecked();
	await expect(prov(page, 'Villa Clara')).toBeChecked();
	await expect(page.locator('#ent-z' + sesion.vc + '-costo')).toHaveValue('3,5');
	await expect(zona(page, 'Villa Clara').getByRole('radio', { name: 'Añadir municipios' })).toBeChecked();
	await expect(bloque.locator('[data-ent-preview-list] li')).toHaveCount(4);
	await contexto.close();
});

test('producto: tienda sin dirección completa avisa con enlace y el servidor valida', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrirProducto(browser, info, 'b');
	const aviso = page.locator('#islabeya-ent-nostore');
	await expect(aviso).toBeVisible();
	await expect(aviso).toContainText('Falta la dirección de tu tienda.');
	await expect(aviso.getByRole('link')).toHaveAttribute('href', /settings\/store/);
	await expect(page.locator('#islabeya-ent [data-ent-off]')).toContainText(
		'Sin domicilio, este producto solo se podrá recoger en tu tienda.'
	);
	// El servidor rechaza datos inválidos aunque el navegador no los revise: se quita el script de validación.
	await page.locator('#islabeya-ent-activo').check();
	await prov(page, 'Villa Clara').check();
	await page.locator('#ent-g-costo').fill('x');
	await page.evaluate(() => {
		const form = document.getElementById('post');
		form.addEventListener('submit', (e) => e.stopImmediatePropagation(), true);
	});
	// Para saltarse la validación del cliente basta con enviar el formulario sin pasar por sus eventos.
	await page.evaluate(() => document.getElementById('post').submit());
	await expect(page.locator('.islabeya-prod-notice__list')).toContainText('Domicilio: El costo debe ser un número', { timeout: 120000 });
	// El formulario vuelve a pintarse con lo enviado y el error junto al campo.
	await expect(page.locator('#ent-g-costo')).toHaveValue('x');
	await expect(page.locator('#ent-g-costo')).toHaveAttribute('aria-invalid', 'true');
	await expect(page.locator('#ent-g-costo-err')).toBeVisible();
	const meta = wp('eval', `echo get_post_meta( ${sesion.b.product}, '_islabeya_domicilio', true );`);
	expect(meta).toBe('');
	await contexto.close();
});

test('ajustes de la tienda: tarifas por provincia y municipio, vista previa, errores y guardado', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', TIENDA);
	await expect(page.locator('h1:visible')).toHaveCount(1);
	const tarjeta = page.locator('[data-ent-store]');
	await expect(tarjeta).toContainText('Domicilio: tarifas y plazos de mi tienda');
	await expect(tarjeta).toContainText('Lo que pongas en el propio producto manda sobre tu tienda.');
	await expect(tarjeta).toContainText('Ejemplo: tarifa general 5 EUR en 5 a 7 días');
	await expect(tarjeta.locator('[data-ent-empty]')).toBeVisible();
	const tema = await page.evaluate(() => window.islabeyaEntrega.tema);
	await expect(tarjeta.locator('#islabeya-dtm-g-hint')).toContainText(
		`Hereda de IslaBeya (valor por defecto): 0,00 EUR · ${tema.min} a ${tema.max} días`
	);

	await tarjeta.locator('#islabeya-dtm-g-costo').fill('5');
	await tarjeta.locator('#islabeya-dtm-g-min').fill('5');
	await tarjeta.locator('#islabeya-dtm-g-max').fill('7');

	// Fila 1: provincia entera. Fila 2: un municipio de esa provincia.
	await tarjeta.getByRole('button', { name: 'Añadir tarifa' }).click();
	await expect(tarjeta.locator('[data-ent-row]')).toHaveCount(1);
	await expect(tarjeta.locator('[data-ent-empty]')).toBeHidden();
	await expect(page.locator('#islabeya-dtm-0-municipio')).toBeDisabled();
	await elegir(page, 'islabeya-dtm-0-provincia', 'Holguín');
	await expect(page.locator('#islabeya-dtm-0-municipio')).toBeEnabled();
	await page.locator('#islabeya-dtm-0-costo').fill('3');
	await page.locator('#islabeya-dtm-0-min').fill('2');
	await page.locator('#islabeya-dtm-0-max').fill('4');
	await expect(tarjeta.locator('[data-ent-row-title]').first()).toHaveText('Holguín');

	await tarjeta.getByRole('button', { name: 'Añadir tarifa' }).click();
	await elegir(page, 'islabeya-dtm-1-provincia', 'Holguín');
	await page.locator('#islabeya-dtm-1-municipio-button').click();
	const opciones = page.getByRole('option');
	await expect(opciones.first()).toHaveText('Toda la provincia');
	await opciones.nth(1).click();
	const nombreMuni = (await page.locator('#islabeya-dtm-1-municipio-button').innerText()).trim();
	await expect(tarjeta.locator('[data-ent-row-title]').nth(1)).toHaveText(`Holguín, ${nombreMuni}`);
	await page.locator('#islabeya-dtm-1-costo').fill('2');
	await expect(page.locator('#islabeya-dtm-1-hint')).toContainText('Hereda de tu tienda (provincia): 3,00 EUR · 2 a 4 días');
	await expect(page.locator('#islabeya-dtm-0-hint')).toContainText('Hereda de tu tienda: 5,00 EUR · 5 a 7 días');

	// Vista previa por lugar.
	await elegir(page, 'islabeya-dtm-pv-prov', 'Holguín');
	await expect(tarjeta.locator('[data-ent-pv-out]')).toHaveText(
		'Un cliente en Holguín pagará 3,00 EUR y lo recibirá en 2 a 4 días.'
	);
	await elegir(page, 'islabeya-dtm-pv-muni', nombreMuni);
	await expect(tarjeta.locator('[data-ent-pv-out]')).toHaveText(
		`Un cliente en Holguín, ${nombreMuni} pagará 2,00 EUR y lo recibirá en 2 a 4 días.`
	);
	await elegir(page, 'islabeya-dtm-pv-prov', 'Camagüey');
	await expect(tarjeta.locator('[data-ent-pv-out]')).toHaveText(
		'Un cliente en Camagüey pagará 5,00 EUR y lo recibirá en 5 a 7 días.'
	);
	await capturar(page, 'tienda-1440-lleno', tarjeta);

	// Errores: fila sin provincia, lugar repetido y costo inválido.
	await tarjeta.getByRole('button', { name: 'Añadir tarifa' }).click();
	await page.locator('#islabeya-dtm-2-costo').fill('2');
	await page.getByRole('button', { name: 'Guardar cambios' }).first().click();
	await expect(page.locator('#islabeya-dtm-2-provincia-err')).toBeVisible();
	await expect(page.locator('#islabeya-dtm-2-provincia')).toHaveAttribute('aria-invalid', 'true');
	await elegir(page, 'islabeya-dtm-2-provincia', 'Holguín');
	await page.locator('#islabeya-dtm-0-costo').fill('tres');
	await page.getByRole('button', { name: 'Guardar cambios' }).first().click();
	await expect(page.locator('#islabeya-dtm-2-provincia-err')).toContainText('Ya tienes una tarifa para ese lugar.');
	await expect(page.locator('#islabeya-dtm-0-costo-err')).toContainText('El costo debe ser un número');
	await expect(page.locator('#islabeya-dtm-0-costo')).toHaveAttribute('aria-describedby', /islabeya-dtm-0-costo-err/);
	await capturar(page, 'tienda-1440-errores', tarjeta);
	// Quitar la fila repetida y corregir.
	await page.locator('[data-ent-row]').nth(2).getByRole('button', { name: /Quitar/ }).click();
	await expect(tarjeta.locator('[data-ent-row]')).toHaveCount(2);
	await expect(page.locator('#islabeya-toast-region')).toContainText('Tarifa quitada');
	await page.locator('#islabeya-dtm-0-costo').fill('3');

	// Guardar por el AJAX de Dokan.
	await page.getByRole('button', { name: 'Guardar cambios' }).first().click();
	await expect(page.locator('#islabeya-toast-region')).toContainText('Ajustes guardados', { timeout: 60000 });
	const t = JSON.parse(
		wp('eval', `echo wp_json_encode( islabeya_domicilio_tienda_get( ${sesion.a.id} ) );`)
	);
	expect(t.general).toEqual({ costo: 5, dias_min: 5, dias_max: 7 });
	expect(Object.values(t.provincias)).toEqual([{ costo: 3, dias_min: 2, dias_max: 4 }]);
	expect(Object.values(t.municipios)).toEqual([{ costo: 2, dias_min: null, dias_max: null }]);

	await page.reload({ waitUntil: 'load' });
	await expect(page.locator('[data-ent-row]')).toHaveCount(2);
	await expect(page.locator('#islabeya-dtm-g-costo')).toHaveValue('5');
	await expect(page.locator('#islabeya-dtm-0-costo')).toHaveValue('3');
	await contexto.close();
});

test('axe y desbordes: producto y ajustes a 1440, 1024, 768 y 375 con capturas', async ({
	browser,
}, info) => {
	const anchos = (process.env.ISLABEYA_ANCHOS || '1440,1024,768,375').split(',').map(Number);
	for (const ancho of anchos) {
		const { page, contexto } = await abrirProducto(browser, info, 'a', ancho);
		await page.waitForSelector('#post[data-ready="true"]');
		await expect(page.locator('h1:visible')).toHaveCount(1);
		await sinDesborde(page);
		if (ancho === anchos[0]) {
			await sinIncumplimientos(page, ['.wp-editor-wrap', '.select2-container']);
		}
		await capturar(page, `producto-${ancho}`);
		await capturar(page, `producto-bloque-${ancho}`, page.locator('#islabeya-ent'));
		await contexto.close();

		const t = await abrir(browser, info, 'a', TIENDA, ancho);
		await expect(t.page.locator('h1:visible')).toHaveCount(1);
		await sinDesborde(t.page);
		if (ancho === anchos[0]) {
			await sinIncumplimientos(t.page);
		}
		await capturar(t.page, `tienda-${ancho}`);
		await capturar(t.page, `tienda-tarjeta-${ancho}`, t.page.locator('[data-ent-store]'));
		await t.contexto.close();
	}
});
