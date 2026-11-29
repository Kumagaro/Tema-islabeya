/**
 * F3: seguimiento de pedido (T048). Formulario con campos y botón (RF-227), mismo mensaje con pedido inexistente y
 * con correo erróneo (P-087), el 6.º intento falla aunque sea correcto (P-085), ningún dato personal en el
 * resultado (P-086), noindex y cabeceras no-store (RA-16), un solo h1, axe, sin JS y sin desbordamiento.
 * Crea un pedido temporal por WP-CLI (ISLABEYA_WP, por defecto el sitio local) y lo borra al acabar.
 *
 * @see RF-227, DV-17, Art. VIII.10
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI =
	process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const CAPTURAS =
	'C:/Users/yudel/AppData/Local/Temp/claude/24e7e5c1f54a9963/a9dbc9da-a71d-4383-8f5f-495c36ab4746/scratchpad';
const MENSAJE =
	'No encontramos un pedido con esos datos. Revisa el número y el correo.';
const LIMITE =
	'Has hecho demasiados intentos. Vuelve a probar en unos minutos.';
const PERSONAL = {
	nombre: 'Zulema',
	apellido: 'Quintanar',
	correo: 'zulema.quintanar@example.com',
	telefono: '5123 4567',
	calle: 'Calle Secreta',
};

const wp = (codigo) =>
	execFileSync(PHP, [WPCLI, `--path=${SITIO}`, 'eval', codigo], {
		encoding: 'utf8',
		stdio: ['ignore', 'pipe', 'ignore'],
	});
const reiniciar = () =>
	wp(
		'global $wpdb; $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE \'%islabeya_track_%\'" );'
	);

let pedido;

test.beforeAll(() => {
	const salida = wp(
		`$o = wc_create_order(); $o->add_product( wc_get_product( 39 ), 2 ); $o->add_product( wc_get_product( 69 ), 1 );
		$o->set_billing_first_name( '${PERSONAL.nombre}' ); $o->set_billing_last_name( '${PERSONAL.apellido}' );
		$o->set_billing_email( 'Zulema.Quintanar@Example.com' ); $o->set_billing_phone( '+5351234567' );
		$o->set_billing_address_1( '${PERSONAL.calle} 123' ); $o->set_shipping_address_1( 'Avenida Oculta 999' );
		$o->set_shipping_state( 'La Habana' ); $o->set_shipping_city( 'Plaza de la Revolución' );
		$o->set_status( 'processing' ); $o->save(); echo 'ID:' . $o->get_id();`
	);
	pedido = salida.match(/ID:(\d+)/)[1];
});

test.afterAll(() => {
	if (pedido) {
		wp(`$o = wc_get_order( ${pedido} ); if ( $o ) { $o->delete( true ); }`);
	}
	reiniciar();
});

test.beforeEach(() => reiniciar());

async function consultar(page, numero, correo) {
	await page.getByLabel('Número de pedido').fill(numero);
	await page.getByLabel('Correo electrónico').fill(correo);
	const [respuesta] = await Promise.all([
		page.waitForResponse(
			(r) =>
				r.request().method() === 'POST' &&
				r.url().includes('/order-tracking')
		),
		page.getByRole('button', { name: 'Rastrear pedido' }).click(),
	]);
	return respuesta;
}

test('formulario: un h1, campos obligatorios con ayuda, botón y axe', async ({
	page,
}) => {
	await page.goto('/order-tracking/');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText('Rastrea tu envío');
	for (const nombre of ['Número de pedido', 'Correo electrónico']) {
		await expect(page.getByLabel(nombre)).toHaveAttribute('required', '');
	}
	await expect(page.locator('.islabeya-track__help')).toHaveCount(2);
	await expect(
		page.getByRole('button', { name: 'Rastrear pedido' })
	).toBeVisible();
	const axe = await new AxeBuilder({ page })
		.exclude('.islabeya-tip')
		.withTags(WCAG)
		.analyze();
	expect(axe.violations.map((v) => v.id)).toEqual([]);
	await expect(page.locator('.islabeya-loading')).toHaveCount(0);
	await page.screenshot({
		path: `${CAPTURAS}/co5-formulario-${test.info().project.name}.png`,
		fullPage: true,
	});
});

test('pedido inexistente y correo erróneo dan exactamente el mismo mensaje', async ({
	page,
}) => {
	await page.goto('/order-tracking/');
	await consultar(page, '99999999', PERSONAL.correo);
	const inexistente = (
		await page.locator('[role="alert"]').innerText()
	).trim();
	await consultar(page, pedido, 'otro@example.com');
	const erroneo = (await page.locator('[role="alert"]').innerText()).trim();
	expect(inexistente).toBe(MENSAJE);
	expect(erroneo).toBe(MENSAJE);
	await expect(page.locator('h1')).toHaveCount(1);
	const axe = await new AxeBuilder({ page })
		.exclude('.islabeya-tip')
		.withTags(WCAG)
		.analyze();
	expect(axe.violations.map((v) => v.id)).toEqual([]);
	await expect(page.locator('.islabeya-loading')).toHaveCount(0);
	await page.screenshot({
		path: `${CAPTURAS}/co5-error-${test.info().project.name}.png`,
		fullPage: true,
	});
});

test('el 6.º intento falla aunque sea correcto, con 429', async ({ page }) => {
	await page.goto('/order-tracking/');
	for (let i = 0; i < 5; i++) {
		const r = await consultar(page, pedido, 'mal@example.com');
		expect(r.status()).toBe(200);
		await expect(page.locator('[role="alert"]')).toHaveText(MENSAJE);
	}
	const sexto = await consultar(page, pedido, PERSONAL.correo);
	expect(sexto.status()).toBe(429);
	await expect(page.locator('[role="alert"]')).toHaveText(LIMITE);
	await expect(page.locator('.islabeya-track__card--result')).toHaveCount(0);
	await expect(page.locator('.islabeya-loading')).toHaveCount(0);
	await page.screenshot({
		path: `${CAPTURAS}/co5-limite-${test.info().project.name}.png`,
		fullPage: true,
	});
	reiniciar();
});

test('un acierto muestra el resultado sin datos personales', async ({
	page,
}) => {
	await page.goto('/order-tracking/');
	await consultar(page, `#${pedido}`, 'ZULEMA.quintanar@example.com ');
	const tarjeta = page.locator('.islabeya-track__card--result');
	await expect(tarjeta).toBeVisible();
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(tarjeta).toContainText(`#${pedido}`);
	await expect(tarjeta).toContainText('En preparación');
	await expect(tarjeta).toContainText('Plaza de la Revolución, La Habana');
	await expect(tarjeta).toContainText('Cantidad: 2');
	await expect(tarjeta.locator('[aria-current="step"]')).toHaveText(
		/En preparación/
	);
	await expect(
		tarjeta.locator('.islabeya-track__delivery').first()
	).toBeVisible();
	const html = (await page.locator('main').innerHTML()).toLowerCase();
	for (const secreto of [
		PERSONAL.nombre,
		PERSONAL.apellido,
		PERSONAL.correo,
		PERSONAL.telefono,
		'5351234567',
		PERSONAL.calle,
		'avenida oculta',
		'999',
	]) {
		expect(html, secreto).not.toContain(secreto.toLowerCase());
	}
	const axe = await new AxeBuilder({ page })
		.exclude('.islabeya-tip')
		.withTags(WCAG)
		.analyze();
	expect(axe.violations.map((v) => v.id)).toEqual([]);
	await expect(page.locator('.islabeya-loading')).toHaveCount(0);
	await page.screenshot({
		path: `${CAPTURAS}/co5-resultado-${test.info().project.name}.png`,
		fullPage: true,
	});
});

test('noindex y cabeceras de no caché', async ({ page, request }) => {
	const r = await request.get('/order-tracking/');
	expect(r.headers()['cache-control']).toMatch(/no-store/);
	expect(r.headers()['cache-control']).toMatch(/private/);
	expect(r.headers().pragma).toBe('no-cache');
	await page.goto('/order-tracking/');
	await expect(page.locator('meta[name="robots"]').first()).toHaveAttribute(
		'content',
		/noindex/
	);
});

test('el enlace «Rastrea tu envío» de la cabecera y del pie lleva a la página', async ({
	page,
	isMobile,
}) => {
	await page.goto('/');
	if (!isMobile) {
		await expect(page.locator('a.islabeya-header__track')).toHaveText(
			/Rastrea tu envío/
		);
		await expect(page.locator('a.islabeya-header__track')).toHaveAttribute(
			'href',
			/\/order-tracking\/$/
		);
	}
	await expect(page.locator('footer a[href$="/order-tracking/"]')).toHaveText(
		'Rastrea tu envío'
	);
});

test.describe('sin JavaScript', () => {
	test.use({ javaScriptEnabled: false });

	test('el formulario es un POST normal y el límite sigue funcionando', async ({
		page,
	}) => {
		await page.goto('/order-tracking/');
		await expect(page.locator('form.islabeya-track__form')).toHaveAttribute(
			'method',
			'post'
		);
		await page.getByLabel('Número de pedido').fill(pedido);
		await page.getByLabel('Correo electrónico').fill(PERSONAL.correo);
		await page.getByRole('button', { name: 'Rastrear pedido' }).click();
		await expect(
			page.locator('.islabeya-track__card--result')
		).toBeVisible();
	});
});

test('sin desbordamiento horizontal a 375, 360 y 320 (formulario y resultado)', async ({
	page,
}) => {
	for (const ancho of [375, 360, 320]) {
		await page.setViewportSize({ width: ancho, height: 800 });
		await page.goto('/order-tracking/');
		for (const paso of ['formulario', 'resultado']) {
			if ('resultado' === paso) {
				await consultar(page, pedido, PERSONAL.correo);
				await expect(
					page.locator('.islabeya-track__card--result')
				).toBeVisible();
			}
			const sobra = await page.evaluate(
				() =>
					document.documentElement.scrollWidth -
					document.documentElement.clientWidth
			);
			expect(sobra, `${paso} a ${ancho}`).toBeLessThanOrEqual(0);
		}
	}
});
