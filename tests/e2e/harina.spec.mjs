/**
 * Página «Harina Bonoli» (publicada) y su sección de portada: SEO (h1, meta, Open Graph, JSON-LD Product y FAQPage),
 * imágenes con alt y dimensiones, calculadora, galería por teclado, barra de total sin tapar el WhatsApp, sin desborde
 * y axe en 375 y 1280 px.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

// El sitio local es lento: margen amplio.
test.setTimeout(600000);

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

async function abrir(page, url) {
	await page.emulateMedia({ reducedMotion: 'reduce' });
	const r = await page.goto(url);
	expect(r.status()).toBe(200);
	const aviso = page.getByRole('button', { name: 'Cerrar aviso' });
	if (await aviso.isVisible()) {
		await aviso.click();
	}
}

test('SEO: h1, metas, Open Graph y JSON-LD', async ({ page }) => {
	await abrir(page, '/harina-bonoli/');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText(
		/Harina\s+Bonoli\s+al por mayor/i
	);
	await expect(page).toHaveTitle(
		'Harina Bonoli al por mayor para Cuba | IslaBeya'
	);
	await expect(page.locator('meta[name="description"]')).toHaveAttribute(
		'content',
		/desde 10 t, en sacos de 25 kg/
	);
	await expect(
		page.locator('meta[property="og:image"]').first()
	).toHaveAttribute('content', /harina-bonoli-og\.jpg/);
	await expect(page.locator('body')).not.toContainText(/Falta:|VERIFICAR/);
	const piezas = (
		await page
			.locator('script[type="application/ld+json"]')
			.allTextContents()
	).flatMap((t) => JSON.parse(t)['@graph']);
	const productos = piezas.filter((p) => p['@type'] === 'Product');
	expect(productos).toHaveLength(1);
	expect(productos[0].offers).toMatchObject({
		price: 680,
		priceCurrency: 'USD',
		eligibleQuantity: { minValue: 10, unitCode: 'TNE' },
	});
	expect(productos[0]).not.toHaveProperty('aggregateRating');
	expect(productos[0].offers).not.toHaveProperty('availability');
	const faq = piezas.filter((p) => p['@type'] === 'FAQPage');
	expect(faq).toHaveLength(1);
	await expect(page.locator('.islabeya-pe__faq summary')).toHaveCount(
		faq[0].mainEntity.length
	);
	const ids = piezas.map((p) => p['@id']).filter(Boolean);
	expect(ids).toHaveLength(new Set(ids).size);
});

test('calculadora, galería, imágenes, barra, desborde y accesibilidad', async ({
	page,
}) => {
	await abrir(page, '/harina-bonoli/');
	const sinDimensiones = await page
		.locator('.hb img')
		.evaluateAll((imgs) =>
			imgs
				.filter(
					(i) =>
						!i.closest('dialog') &&
						(!i.hasAttribute('alt') || // alt="" es válido: fondos decorativos.
							!i.getAttribute('width') ||
							!i.getAttribute('height'))
				)
				.map((i) => i.src)
		);
	expect(sinDimensiones).toEqual([]);
	await expect(page.locator('.hb img[fetchpriority="high"]')).toHaveCount(1);

	await page.locator('.hb-config [data-v="20"]').click();
	await expect(page.locator('.hb-res__usd')).toHaveText(/^13\D?600 USD$/);
	await expect(page.locator('[data-piezas]')).toHaveText(/^400\D?000$/);
	const href = await page.locator('.hb-res a[data-wa]').getAttribute('href');
	expect(new URL(href).searchParams.get('text')).toContain('20 toneladas');
	await page.locator('[data-g="500"]').click();
	await expect(page.locator('[data-piezas]')).toHaveText(/^64\D?000$/);

	const foto = page.locator('.hb-tira a').first();
	await foto.focus();
	await page.keyboard.press('Enter');
	await expect(page.locator('.hb-dialog')).toBeVisible();
	await page.keyboard.press('Escape');
	await expect(page.locator('.hb-dialog')).toBeHidden();
	await expect(foto).toBeFocused();

	await page.locator('#cargamentos-h').scrollIntoViewIfNeeded();
	await expect(page.locator('.hb-fija')).toBeVisible();
	const barra = await page.locator('.hb-fija').boundingBox();
	const flotante = await page.locator('.islabeya-whatsapp').boundingBox();
	expect(barra.x + barra.width).toBeLessThanOrEqual(flotante.x);

	expect(
		await page.evaluate(
			() =>
				document.documentElement.scrollWidth >
				document.documentElement.clientWidth
		)
	).toBe(false);
	const { violations } = await new AxeBuilder({ page })
		.include('.hb')
		.withTags(WCAG)
		.analyze();
	expect(
		violations.map(
			(v) =>
				`${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
		)
	).toEqual([]);
});

test('portada: la sección enlaza a la calculadora', async ({ page }) => {
	await abrir(page, '/');
	const seccion = page.locator('.islabeya-harina-home');
	await expect(seccion).toContainText('Lo más vendido');
	await expect(
		seccion.getByRole('link', { name: 'Calcular mi pedido' })
	).toHaveAttribute('href', /\/harina-bonoli\/#config$/);
	const { violations } = await new AxeBuilder({ page })
		.include('.islabeya-harina-home')
		.withTags(WCAG)
		.analyze();
	expect(violations.map((v) => v.id)).toEqual([]);
});

test('ficha del saco: muestra el banner mayorista', async ({ page }) => {
	const url = '/product/harina-de-trigo-bonoli-25kg/';
	test.skip(
		(await page.request.head(url)).status() === 404,
		'el producto del saco no existe en este entorno'
	);
	await abrir(page, url);
	const banner = page.locator('.islabeya-harina-home');
	await expect(banner).toBeVisible();
	await expect(banner.locator('img').first()).toHaveCSS('object-fit', 'cover');
});

test('robots: la página no es más restrictiva que la portada', async ({
	page,
}) => {
	const robots = async (url) => {
		await page.goto(url);
		return page.locator('meta[name="robots"]').getAttribute('content');
	};
	expect(await robots('/harina-bonoli/')).toBe(await robots('/'));
});

test('galería: el visor ocupa la pantalla, enseña un solo medio y cierra', async ({
	page,
}) => {
	await abrir(page, '/harina-bonoli/');
	const fichas = page.locator('.hb-tira a');
	const dlg = page.locator('.hb-dialog');
	const { width, height } = page.viewportSize();
	const n = await fichas.count();
	for (let i = 0; i < n; i++) {
		await fichas.nth(i).dispatchEvent('click');
		await expect(dlg.locator('img:visible, video:visible')).toHaveCount(1);
		expect(await dlg.boundingBox()).toEqual({ x: 0, y: 0, width, height });
		expect(
			await dlg.evaluate((d) => d.scrollHeight - d.clientHeight)
		).toBe(0);
		await dlg.getByRole('button', { name: 'Cerrar' }).click();
		await expect(dlg).toBeHidden();
	}
});
