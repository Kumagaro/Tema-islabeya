/**
 * F4 (T059, P-068): axe-core (WCAG 2.2 A/AA) en las pantallas de acceso que los demás specs no cubren:
 * «Revisa tu correo» y «Crea una contraseña nueva». El resto (acceso, registro, recuperar, pestañas de Mi cuenta,
 * foto, logo, Google) lo cubren f4-acceso, f4-cuenta, f4-avatar, f4-vendedor y f4-google.
 * EX-01 (plan §10, caduca 2027-02-27): `color-contrast` solo en el aviso a visitantes.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const wp = (...args) =>
	execFileSync(
		process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe',
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref'}`,
			...args,
		],
		{ encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }
	).trim();
const ultimo = (t) => t.split('\n').pop().trim();

test.describe.configure({ timeout: 360000 });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const EX01 = ['.islabeya-tip__join', '.islabeya-tip__login', '.islabeya-tip__title', '.islabeya-tip__text'];
const sufijo = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
let id = '';

test.beforeAll(() => {
	id = ultimo(wp('user', 'create', `axe-${sufijo}`, `axe-${sufijo}@example.test`, '--role=customer', '--user_pass=Prueba123x', '--porcelain'));
});

test.afterAll(() => {
	if (id) {
		wp('user', 'delete', id, '--yes');
	}
});

async function sinIncumplimientos(page) {
	const { violations } = await new AxeBuilder({ page }).withTags(WCAG).analyze();
	const reales = violations
		.map((v) => ({ id: v.id, nodes: v.nodes.filter((n) => !(v.id === 'color-contrast' && EX01.includes(n.target.join(' ')))) }))
		.filter((v) => v.nodes.length);
	expect(reales.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`)).toEqual([]);
}

test('axe en «Revisa tu correo»', async ({ page }) => {
	await page.goto('/lost-password/');
	await page.locator('#recover_email').fill(`no-existe-${sufijo}@example.test`);
	await page.getByRole('button', { name: 'Enviar enlace' }).click();
	await expect(page.locator('h1')).toHaveText('Revisa tu correo');
	await sinIncumplimientos(page);
});

test('axe en «Crea una contraseña nueva», con y sin errores', async ({ page }) => {
	const clave = ultimo(wp('eval', `echo get_password_reset_key( get_user_by( 'ID', ${id} ) );`));
	await page.goto(`/mi-cuenta/lost-password/?key=${clave}&id=${id}`);
	await expect(page.locator('h1')).toHaveText('Crea una contraseña nueva');
	await sinIncumplimientos(page);
	await page.locator('#password_1').fill('abc');
	await page.locator('#password_2').fill('abd');
	await page.getByRole('button', { name: 'Guardar contraseña' }).click();
	await expect(page.locator('.islabeya-field-error').first()).toBeVisible();
	await sinIncumplimientos(page);
});
