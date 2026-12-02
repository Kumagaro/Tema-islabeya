/**
 * F4: Mi cuenta (T054; RF-220, DV-17, D14): pestañas, datos personales, dirección, contraseña, Mis compras y
 * detalle de pedido (P-057), y pedidos ajenos (P-058). Los usuarios de mutación son temporales (WP-CLI); la
 * usuaria de la REF (ISLABEYA_REF_USER / ISLABEYA_REF_PASS) solo se lee.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';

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

test.describe.configure({ timeout: 360000 });

// WP-CLI imprime el aviso de correo (Mailpit apagado) en la salida: el dato es la última línea.
const meta = (id, clave) => {
	try {
		return ultimo(wp('user', 'meta', 'get', id, clave));
	} catch {
		return ''; // sin la clave WP-CLI sale con error
	}
};
const ultimo = (texto) => texto.split('\n').pop().trim();

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CLAVE = 'Prueba123x';
const sufijo = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
const CORREO = `cuenta-${sufijo}@example.test`;
const OTRO = `cuenta-otro-${sufijo}@example.test`;
const CAPTURAS = process.env.ISLABEYA_CAPTURAS || '';
let propio = '';
let otro = '';
let pedidoAjeno = '';
let pedidoPropio = '';

const TABS = [
	['/mi-cuenta/', 'Datos personales'],
	['/mi-cuenta/edit-address/', 'Dirección de entrega'],
	['/mi-cuenta/seguridad/', 'Cambiar contraseña'],
	['/mi-cuenta/orders/', 'Mis compras'],
];

test.beforeAll(() => {
	wp('eval-file', 'docs/herramientas/datos-ref/pedidos-cuenta.php');
	propio = wp('user', 'create', `cuenta-${sufijo}`, CORREO, '--role=customer', `--user_pass=${CLAVE}`, '--first_name=Ana', '--last_name=Prueba', '--porcelain');
	otro = wp('user', 'create', `cuenta-otro-${sufijo}`, OTRO, '--role=customer', `--user_pass=${CLAVE}`, '--porcelain');
	propio = ultimo(propio);
	otro = ultimo(otro);
	wp('rewrite', 'flush');
	pedidoPropio = ultimo(wp(
		'eval',
		`$o=wc_create_order(['customer_id'=>${propio}]);$p=wc_get_products(['limit'=>1,'status'=>'publish','type'=>'simple']);$o->add_product($p[0],2);$o->set_shipping_state('La Habana');$o->set_shipping_city('Plaza de la Revolución');$o->set_shipping_country('CU');$o->set_shipping_address_1('Calle Propia 1');$o->set_payment_method_title('Pago de prueba');$o->calculate_totals();$o->set_status('processing');$o->save();echo $o->get_id();`
	));
	pedidoAjeno = ultimo(
		wp(
			'eval',
			`$o=wc_get_orders(['limit'=>1,'meta_key'=>'_islabeya_cuenta_demo','customer_id'=>get_user_by('login','cuenta-ajena')->ID,'return'=>'ids']);echo $o[0];`
		)
	);
});

test.afterAll(() => {
	// WP-CLI sale con error si el correo (Mailpit) no está levantado, aunque borre: se ignora.
	for (const args of [
		['user', 'delete', propio, '--yes'],
		['user', 'delete', otro, '--yes'],
		['post', 'delete', pedidoPropio, '--force'],
	]) {
		try {
			wp(...args);
		} catch {
			/* ya borrado */
		}
	}
});

async function entrar(page, correo = CORREO, clave = CLAVE) {
	await page.goto('/mi-cuenta/');
	await page.fill('input[name="username"]', correo);
	await page.fill('input[name="password"]', clave);
	await page.locator('form button[type="submit"]').first().click();
	await page.waitForURL((u) => !u.pathname.startsWith('/mi-cuenta'), { timeout: 150000 }).catch(() => {});
}

async function captura(page, nombre) {
	if (CAPTURAS) {
		mkdirSync(CAPTURAS, { recursive: true });
		await page.screenshot({ path: `${CAPTURAS}/ct-${nombre}-${page.viewportSize().width}.png`, fullPage: true });
	}
}

test.describe('Pestañas', () => {
	test('cada pestaña carga con título, h1 y contenido; la actual lleva aria-current', async ({ page }) => {
		await entrar(page);
		for (const [ruta, titulo] of TABS) {
			const r = await page.goto(ruta);
			expect(r.status()).toBe(200);
			await expect(page.locator('h1')).toHaveText('Mi cuenta');
			await expect(page.locator('.islabeya-acct__head h2')).toHaveText(titulo);
			await expect(page).toHaveTitle(/\| Mi cuenta \|/);
			await expect(page.locator('.islabeya-acct__nav a[aria-current="page"]')).toHaveCount(1);
			expect(await page.locator('meta[name="robots"]').getAttribute('content')).toMatch(/noindex/);
			expect(r.headers()['cache-control']).toMatch(/no-store/);
			await captura(page, ruta.replace(/\W+/g, '_'));
		}
	});

	test('sin sesión, /mi-cuenta/ muestra la pantalla de acceso', async ({ page }) => {
		await page.goto('/mi-cuenta/');
		await expect(page.locator('input[name="username"]')).toBeVisible();
		await expect(page.locator('.islabeya-acct__nav')).toHaveCount(0);
		await page.goto('/mi-cuenta/seguridad/');
		await expect(page.locator('input[name="username"]')).toBeVisible();
	});

	test('cabecera de cuenta: inicial, nombre, correo y cerrar sesión con nonce', async ({ page }) => {
		await entrar(page);
		await page.goto('/mi-cuenta/');
		await expect(page.locator('.islabeya-acct__side .islabeya-acct__avatar')).toContainText('A');
		await expect(page.locator('.islabeya-acct__side .islabeya-acct__name')).toHaveText('Ana Prueba');
		await expect(page.locator('.islabeya-acct__side .islabeya-acct__email')).toHaveText(CORREO);
		expect(await page.locator('.islabeya-acct__logout').getAttribute('href')).toMatch(/_wpnonce=/);
	});
});

test.describe('Datos personales', () => {
	test('errores: vacío, correo repetido y teléfono inválido; luego éxito', async ({ page }) => {
		await entrar(page);
		await page.goto('/mi-cuenta/?editar=1');
		await page.fill('#acct_first_name', '');
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('.islabeya-auth__alert-title')).toHaveText('Faltan campos por completar');
		await expect(page.locator('#err-acct_first_name')).toHaveText('Ingresa tu nombre.');
		await captura(page, 'error-datos');

		// Tras un envío el formulario nuevo aún carga: lo escrito antes del evento load se pierde.
		await page.waitForLoadState('load');
		await page.fill('#acct_first_name', 'Ana');
		await page.fill('#acct_email', OTRO);
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('#err-acct_email')).toHaveText('Ya existe una cuenta con ese correo electrónico.');

		await page.waitForLoadState('load');
		await page.fill('#acct_email', CORREO);
		await page.fill('#acct_phone', '123');
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('#err-acct_phone')).toHaveText('Escribe un teléfono válido con su prefijo.');

		await page.waitForLoadState('load');
		await page.fill('#acct_phone', '5 123 4567');
		await page.locator('[data-account-submit]').click();
		await expect(page).toHaveURL(/guardado=datos/);
		await expect(page.locator('#islabeya-saved-dialog .islabeya-dialog__title')).toHaveText('¡Datos guardados!');
		expect(wp('user', 'meta', 'get', propio, 'billing_phone').replace(/\s/g, '')).toMatch(/^\+53\d{8}$/);
	});
});

test.describe('Dirección de entrega', () => {
	test('rechaza un municipio de otra provincia y guarda uno del catálogo sin carnet', async ({ page }) => {
		await entrar(page);
		await page.goto('/mi-cuenta/edit-address/');
		await page.locator('#acct_shipping_address_1').fill('Calle 1 entre A y B');
		await page.locator('#acct_shipping_state').selectOption('La Habana');
		// Forzamos un municipio ajeno por POST directo (el JS lo filtra).
		const prov = await page.evaluate(() => Array.from(document.querySelectorAll('#acct_shipping_city optgroup')).map((g) => g.getAttribute('data-province')));
		const ajena = prov.find((p) => p !== 'La Habana');
		const muni = await page.evaluate((p) => document.querySelector(`#acct_shipping_city optgroup[data-province="${p}"] option`).value, ajena);
		await page.evaluate((m) => {
			const s = document.querySelector('#acct_shipping_city');
			const o = document.createElement('option');
			o.value = m;
			o.textContent = m;
			s.appendChild(o);
			s.selectedIndex = s.options.length - 1;
		}, muni);
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('#err-acct_shipping_city')).toHaveText('Elige una provincia y un municipio de la lista.');
		await captura(page, 'error-direccion');

		await page.locator('#acct_shipping_state').selectOption('La Habana');
		await page.locator('#acct_shipping_city').selectOption('Plaza de la Revolución');
		await page.locator('[data-account-submit]').click();
		await expect(page).toHaveURL(/guardado=direccion/);
		expect(wp('user', 'meta', 'get', propio, 'shipping_city')).toBe('Plaza de la Revolución');
		expect(meta(propio, 'shipping_identity_card')).toBe('');
		expect(meta(propio, 'shipping_house_number')).toBe('');
	});
});

test.describe('Seguridad', () => {
	test('contraseña actual errónea, política y éxito; la sesión sigue y otra sesión se cierra', async ({ page, browser }) => {
		await entrar(page);
		const segunda = await browser.newContext();
		const otraPagina = await segunda.newPage();
		await entrar(otraPagina);

		await page.goto('/mi-cuenta/seguridad/');
		await page.fill('#acct_password_current', 'mala-clave-1');
		await page.fill('#acct_password_1', 'Nueva1234');
		await page.fill('#acct_password_2', 'Nueva1234');
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('#err-acct_password_current')).toHaveText('La contraseña actual no es correcta.');
		await captura(page, 'error-seguridad');

		await page.fill('#acct_password_current', CLAVE);
		await page.fill('#acct_password_1', 'corta');
		await page.fill('#acct_password_2', 'corta');
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('#err-acct_password_1')).toHaveText('La nueva contraseña no cumple los requisitos.');

		await page.fill('#acct_password_current', CLAVE);
		await page.fill('#acct_password_1', 'Nueva1234');
		await page.fill('#acct_password_2', 'Nueva1234');
		await page.locator('[data-account-submit]').click();
		await expect(page).toHaveURL(/guardado=seguridad/);
		await page.goto('/mi-cuenta/orders/');
		await expect(page.locator('.islabeya-acct__head h2')).toHaveText('Mis compras'); // sigue con sesión
		await otraPagina.goto('/mi-cuenta/');
		await expect(otraPagina.locator('input[name="username"]')).toBeVisible(); // la otra sesión se cerró
		await segunda.close();
		wp('user', 'update', propio, `--user_pass=${CLAVE}`);
	});
});

test.describe('Mis compras', () => {
	test('listado y detalle propio con producto, entrega, pago, total y rastreo', async ({ page }) => {
		await entrar(page);
		await page.goto('/mi-cuenta/orders/');
		await expect(page.locator('.islabeya-acct__order')).toHaveCount(1);
		await captura(page, 'compras');
		await page.getByRole('link', { name: /Ver detalle/ }).click();
		await expect(page).toHaveURL(new RegExp(`view-order/${pedidoPropio}`));
		await expect(page.locator('.islabeya-acct__head h2')).toHaveText(`Pedido #${pedidoPropio}`);
		await expect(page.locator('.islabeya-track__items li')).toHaveCount(1);
		await expect(page.locator('.islabeya-done__summary')).toContainText('Pago de prueba');
		await expect(page.locator('.islabeya-track__steps')).toBeVisible();
		await expect(page.getByRole('link', { name: 'Rastrear mi pedido' })).toBeVisible();
		await captura(page, 'detalle');
	});

	test('pedido ajeno o inventado: 404 idéntico y sin datos (P-058)', async ({ page }) => {
		await entrar(page);
		const cuerpos = [];
		for (const id of [pedidoAjeno, '99999999', 'abc', '0']) {
			const r = await page.goto(`/mi-cuenta/view-order/${id}/`);
			expect(r.status()).toBe(404);
			const html = await page.content();
			expect(html).not.toContain('cuenta-ajena');
			expect(html).not.toContain('Calle Demo');
			cuerpos.push((await page.locator('main, body').first().innerText()).replace(/\d+/g, '#'));
		}
		expect(new Set(cuerpos).size).toBe(1);
	});

	test('otra cuenta no ve los pedidos de esta', async ({ page }) => {
		await entrar(page, OTRO);
		await page.goto('/mi-cuenta/orders/');
		await expect(page.locator('.islabeya-acct__empty')).toBeVisible();
		expect((await page.goto(`/mi-cuenta/view-order/${pedidoPropio}/`)).status()).toBe(404);
	});

	test('la usuaria de la REF ve sus pedidos de prueba', async ({ page }) => {
		test.skip(!process.env.ISLABEYA_REF_USER, 'sin credenciales de la REF');
		await entrar(page, process.env.ISLABEYA_REF_USER, process.env.ISLABEYA_REF_PASS);
		await page.goto('/mi-cuenta/orders/');
		expect(await page.locator('.islabeya-acct__order').count()).toBeGreaterThanOrEqual(3);
		expect(await page.content()).not.toContain(`#${pedidoAjeno}<`);
	});
});

test.describe('Sin JS, tamaños, axe y teclado', () => {
	test('sin JS cada pestaña funciona y el formulario guarda', async ({ browser }) => {
		const ctx = await browser.newContext({ javaScriptEnabled: false });
		const page = await ctx.newPage();
		await entrar(page);
		for (const [ruta, titulo] of TABS) {
			await page.goto(ruta);
			await expect(page.locator('.islabeya-acct__head h2')).toHaveText(titulo);
		}
		await page.goto('/mi-cuenta/?editar=1');
		await page.fill('#acct_last_name', 'Sin JS');
		await page.locator('[data-account-submit]').click();
		await expect(page.locator('[data-account-saved]')).toContainText('¡Datos guardados!');
		await ctx.close();
	});

	for (const ancho of [375, 360, 320]) {
		test(`sin desbordamiento a ${ancho} px`, async ({ page }) => {
			await page.setViewportSize({ width: ancho, height: 800 });
			await entrar(page);
			for (const [ruta] of [...TABS, [`/mi-cuenta/view-order/${pedidoPropio}/`]]) {
				await page.goto(ruta);
				const w = await page.evaluate(() => document.documentElement.scrollWidth);
				expect(w, ruta).toBeLessThanOrEqual(ancho);
			}
			await captura(page, 'movil');
		});
	}

	test('axe en cada pestaña y en el detalle', async ({ page }) => {
		await entrar(page);
		for (const [ruta] of [...TABS, [`/mi-cuenta/view-order/${pedidoPropio}/`]]) {
			await page.goto(ruta);
			const r = await new AxeBuilder({ page }).withTags(WCAG).analyze();
			expect(r.violations.map((v) => `${ruta}: ${v.id}`)).toEqual([]);
		}
	});

	test('teclado: el menú se recorre con Tab y se activa con Enter', async ({ page }) => {
		await entrar(page);
		await page.goto('/mi-cuenta/');
		await page.locator('.islabeya-acct__nav a').first().focus();
		await page.keyboard.press('Tab');
		await expect(page.locator('.islabeya-acct__nav a').nth(1)).toBeFocused();
		await page.keyboard.press('Enter');
		await expect(page.locator('.islabeya-acct__head h2')).toHaveText('Dirección de entrega');
		const alto = await page.locator('.islabeya-acct__nav a').first().evaluate((e) => e.getBoundingClientRect().height);
		expect(alto).toBeGreaterThanOrEqual(44);
	});
});

