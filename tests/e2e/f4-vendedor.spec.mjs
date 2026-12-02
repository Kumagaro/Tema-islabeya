/**
 * F4: registro de vendedor (T052; RF-218.CA3 y CA4; P-054): dirección web de la tienda automática y única (-2, -3),
 * teléfono opcional, logo opcional (con la validación de T055; uno inválido no impide el alta) y la pantalla de resultado.
 * Los usuarios, las tiendas y los adjuntos de prueba se crean con el formulario y se borran con WP-CLI.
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
const CLAVE = 'Prueba123x';
const sufijo = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
const TIENDA = `Café Ñandú ${sufijo}`;
const SLUG = `cafe-nandu-${sufijo}`;
const LOGO_OK = 'tests/fixtures/foto-con-exif.jpg';
const LOGO_MAL = 'tests/fixtures/foto-corrupta.png';
const correo = (n) => `vendedor-${sufijo}-${n}@example.test`;
const correos = [];

const perfil = (n) =>
	JSON.parse(
		wp(
			'user',
			'meta',
			'get',
			wp('user', 'get', correo(n), '--field=ID'),
			'dokan_profile_settings',
			'--format=json'
		) || '{}'
	);
const adjuntos = () =>
	Number(
		wp(
			'post',
			'list',
			'--post_type=attachment',
			'--post_status=any',
			'--meta_key=_islabeya_upload',
			'--format=count'
		)
	);
const borrar = (mail) => {
	try {
		const id = wp('user', 'get', mail, '--field=ID');
		if (id) {
			wp('user', 'delete', id, '--yes'); // El hook delete_user borra el logo.
		}
	} catch {
		/* no existía */
	}
};

test.afterAll(() => correos.forEach(borrar));

async function registrar(
	page,
	n,
	{ shop = TIENDA, phone = '', logo, mail } = {}
) {
	await page.goto('/registro/?tipo=vendedor');
	await page.locator('#reg_fname').fill('María');
	await page.locator('#reg_lname').fill('González Pérez');
	await page.locator('#reg_email').fill(mail || correo(n));
	if (phone) {
		await page.locator('#reg_phone_country').selectOption('US');
		await page.locator('#reg_phone').fill(phone);
	}
	await page.locator('#reg_shopname').fill(shop);
	if (logo) {
		await page.locator('#reg_logo').setInputFiles(logo);
	}
	await page.locator('#reg_password').fill(CLAVE);
	await page.locator('#reg_password_confirm').fill(CLAVE);
	await page.locator('input[name="terms"]').check();
	if (!mail) {
		correos.push(correo(n));
	}
	await page
		.getByRole('button', { name: 'Crear cuenta de vendedor' })
		.click();
}

async function tiendaResponde(page, esperado) {
	const enlace = page.locator('.islabeya-auth__sent a.islabeya-auth__link');
	await expect(enlace).toHaveText(new RegExp(`/${esperado}/$`));
	const res = await page.goto(await enlace.getAttribute('href'));
	expect(res.status()).toBe(200);
}

test.describe('f4 vendedor: alta sin JS', () => {
	test.use({ javaScriptEnabled: false });

	test('con teléfono y logo válido: tienda, dirección y logo', async ({
		page,
	}) => {
		await registrar(page, 1, { phone: '2025550123', logo: LOGO_OK });
		await expect(page.locator('h1')).toHaveText('Tu tienda está creada');
		await expect(page.locator('.islabeya-auth__sent')).toContainText(
			'Ya puedes publicar tus productos'
		);
		await expect(page.locator('.islabeya-auth__sent')).not.toContainText(
			'no pudimos guardar el logo'
		);
		const p = perfil(1);
		expect(p.store_name).toBe(TIENDA);
		expect(p.phone).toBe('+12025550123');
		expect(Number(p.gravatar)).toBeGreaterThan(0);
		const id = wp('user', 'get', correo(1), '--field=ID');
		expect(wp('user', 'get', id, '--field=roles')).toContain('seller');
		expect(wp('user', 'get', id, '--field=roles')).not.toContain(
			'administrator'
		);
		expect(wp('user', 'meta', 'get', id, 'billing_phone')).toBe(
			'+12025550123'
		);
		await tiendaResponde(page, SLUG);
	});

	test('mismo nombre, sin teléfono ni logo: -2', async ({ page }) => {
		await registrar(page, 2);
		await expect(page.locator('h1')).toHaveText('Tu tienda está creada');
		const p = perfil(2);
		expect(p.store_name).toBe(TIENDA);
		expect(p.phone || '').toBe('');
		expect(p.gravatar || 0).toBe(0);
		await expect(page.locator('.islabeya-auth__sent')).not.toContainText(
			'logo'
		);
		await tiendaResponde(page, `${SLUG}-2`);
	});

	test('mismo nombre otra vez y logo inválido: -3, el alta se hace y avisa', async ({
		page,
	}) => {
		const antes = adjuntos();
		await registrar(page, 3, { logo: LOGO_MAL });
		await expect(page.locator('h1')).toHaveText('Tu tienda está creada');
		await expect(page.locator('.islabeya-auth__sent')).toContainText(
			'Tu tienda se creó, pero no pudimos guardar el logo. No pudimos guardar la imagen. Inténtalo con otra. Puedes subirlo desde Mi cuenta.'
		);
		expect(perfil(3).gravatar || 0).toBe(0);
		expect(adjuntos()).toBe(antes);
		await tiendaResponde(page, `${SLUG}-3`);
	});

	test('errores: teléfono inválido, nombre largo y correo repetido sin adjuntos huérfanos', async ({
		page,
	}) => {
		const antes = adjuntos();
		await registrar(page, 4, { phone: '123', logo: LOGO_OK });
		await expect(page.locator('.islabeya-field-error')).toHaveText(
			'Escribe un teléfono válido con su prefijo.'
		);
		await registrar(page, 5, { shop: 'x'.repeat(61) });
		await expect(page.locator('.islabeya-field-error')).toHaveText(
			'El nombre de la tienda puede tener hasta 60 caracteres.'
		);
		await registrar(page, 6, { logo: LOGO_OK, mail: correo(1) });
		await expect(page.locator('.islabeya-field-error')).toHaveText(
			'Ya existe una cuenta con ese correo electrónico.'
		);
		await expect(page.locator('body')).not.toContainText(SLUG); // No se revela qué tiendas existen.
		expect(adjuntos()).toBe(antes);
	});
});

test.describe('f4 vendedor: formulario con JS', () => {
	test('logo con vista previa y sin infracciones axe', async ({ page }) => {
		await page.goto('/registro/?tipo=vendedor');
		await expect(page.locator('#reg_logo')).toHaveAttribute(
			'accept',
			/image\/webp/
		);
		await expect(page.locator('form')).toHaveAttribute(
			'enctype',
			'multipart/form-data'
		);
		await expect(page.locator('[data-logo-preview]')).toBeHidden();
		await page.locator('#reg_logo').setInputFiles(LOGO_OK);
		await expect(page.locator('[data-logo-preview] img')).toBeVisible();
		await page.locator('#reg_logo').setInputFiles([]);
		await expect(page.locator('[data-logo-preview]')).toBeHidden();
		const res = await new AxeBuilder({ page }).withTags(WCAG).analyze();
		expect(res.violations).toEqual([]);
	});
});
