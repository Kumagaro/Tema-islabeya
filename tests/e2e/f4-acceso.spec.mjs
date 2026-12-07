/**
 * F4: pantallas de acceso (T051; RF-217, RF-218, RF-219, DV-10, DV-16): iniciar sesión, crear cuenta de comprador y
 * de vendedor, recuperar, «Revisa tu correo» y «Crea una contraseña nueva».
 * P-053: errores del servidor con los textos de la REF (app.html: submitLogin, submitRegister, emailErr).
 * Los usuarios de prueba se crean y se borran con WP-CLI.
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

// El sitio local es lento (el alta envía un correo de WooCommerce): margen amplio.
test.describe.configure({ timeout: 360000 });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CLAVE = 'Prueba123x';
const sufijo = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
const EXISTENTE = `acceso-existente-${sufijo}@example.test`;
const creados = [];
let existenteId = '';

const borrar = (correo) => {
	try {
		const id = wp('user', 'get', correo, '--field=ID');
		if (id) {
			wp('user', 'delete', id, '--yes');
		}
	} catch {
		/* no existía */
	}
};

test.beforeAll(() => {
	wp('eval-file', 'docs/herramientas/datos-ref/acceso.php');
	existenteId = wp(
		'user',
		'create',
		`acceso-${sufijo}`,
		EXISTENTE,
		'--role=customer',
		`--user_pass=${CLAVE}`,
		'--porcelain'
	);
});

test.afterAll(() => {
	if (existenteId) {
		wp('user', 'delete', existenteId, '--yes');
	}
	creados.forEach(borrar);
});

const PANTALLAS = {
	login: '/mi-cuenta/',
	comprador: '/registro/',
	vendedor: '/registro/?tipo=vendedor',
	recuperar: '/lost-password/',
};

async function alertaYMensajes(page) {
	return {
		titulo: await page.locator('.islabeya-auth__alert-title').innerText(),
		texto: await page.locator('.islabeya-auth__alert-body').innerText(),
		campos: await page.locator('.islabeya-field-error').allInnerTexts(),
	};
}

async function rellenarRegistro(page, datos) {
	const d = {
		fname: 'María',
		lname: 'González Pérez',
		email: `acceso-nuevo-${sufijo}@example.test`,
		phone: '',
		pass: CLAVE,
		pass2: CLAVE,
		terms: true,
		...datos,
	};
	await page.locator('#reg_fname').fill(d.fname);
	await page.locator('#reg_lname').fill(d.lname);
	await page.locator('#reg_email').fill(d.email);
	await page.locator('#reg_phone').fill(d.phone);
	if (d.shop !== undefined) {
		await page.locator('#reg_shopname').fill(d.shop);
	}
	await page.locator('#reg_password').fill(d.pass);
	await page.locator('#reg_password_confirm').fill(d.pass2);
	await page.locator('input[name="terms"]').setChecked(d.terms);
	return d;
}

test.describe('f4 acceso: pantallas', () => {
	for (const [nombre, ruta] of Object.entries(PANTALLAS)) {
		test(`${nombre}: un h1, campos, enlaces, sin Apple ni aviso`, async ({
			page,
		}) => {
			const res = await page.goto(ruta);
			expect(res.headers()['cache-control']).toContain('no-store');
			await expect(page.locator('h1')).toHaveCount(1);
			await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
				'content',
				'noindex, follow'
			);
			// Sin cabecera, pie ni aviso para visitantes; sin Apple (DV-10) y sin Google mientras no haya plugin.
			await expect(page.locator('#islabeya-tip')).toHaveCount(0);
			await expect(page.locator('#islabeya-header')).toHaveCount(0);
			await expect(page.locator('footer.islabeya-footer')).toHaveCount(0);
			await expect(page.locator('body')).not.toContainText('Apple');
			// Con Nextend activo (T056) el botón está solo en el acceso (f4-google.spec.mjs).
			if (nombre !== 'login') {
				await expect(page.locator('body')).not.toContainText(
					'Continuar con Google'
				);
			}
			await expect(page.locator('.islabeya-auth__panel h2')).toHaveCount(
				1
			);
		});
	}

	test('login: textos y enlaces de la REF', async ({ page }) => {
		await page.goto(PANTALLAS.login);
		await expect(page.locator('h1')).toHaveText('Inicia sesión');
		await expect(page.locator('.islabeya-auth__title')).toHaveText(
			'Bienvenido a IslaBeya'
		);
		await expect(page.locator('.islabeya-auth__text')).toHaveText(
			'Entra a tu cuenta para seguir tus pedidos, guardar favoritos y comprar más rápido.'
		);
		await expect(page.locator('.islabeya-auth__perks li')).toHaveText([
			'Rastrea tus envíos en tiempo real',
			'Guarda favoritos y compra más rápido',
			'Pagos seguros en cada compra',
		]);
		await expect(page.locator('#login_email')).toHaveAttribute(
			'autocomplete',
			'username'
		);
		await expect(page.locator('#login_password')).toHaveAttribute(
			'autocomplete',
			'current-password'
		);
		await expect(
			page.getByRole('link', { name: 'Continuar como invitado' })
		).toHaveAttribute('href', /islabeya-ref\.test\/$/);
		await expect(
			page.getByRole('link', { name: '¿Olvidaste tu contraseña?' })
		).toHaveAttribute('href', /\/lost-password\/$/);
		await expect(
			page.getByRole('link', { name: 'Créala gratis' })
		).toHaveAttribute('href', /\/registro\/$/);
		await expect(page.locator('input[name="rememberme"]')).toBeChecked();
		// Con JS «Ingresar» espera a los dos campos.
		await expect(page.locator('[data-auth-submit]')).toBeDisabled();
		await page.locator('#login_email').fill('a@b.co');
		await page.locator('#login_password').fill('x');
		await expect(page.locator('[data-auth-submit]')).toBeEnabled();
	});

	test('registro: comprador y vendedor', async ({ page }) => {
		await page.goto(PANTALLAS.comprador);
		await expect(page.locator('h1')).toHaveText('Crea tu cuenta');
		await expect(page.locator('.islabeya-auth__title')).toHaveText(
			'Crea tu cuenta en IslaBeya'
		);
		await expect(page.locator('#reg_shopname')).toHaveCount(0);
		await expect(
			page.getByRole('button', { name: 'Crear cuenta', exact: true })
		).toBeVisible();
		await expect(page.locator('#reg_fname')).toHaveAttribute(
			'autocomplete',
			'given-name'
		);
		await expect(page.locator('#reg_password')).toHaveAttribute(
			'autocomplete',
			'new-password'
		);
		await expect(page.locator('#reg_phone')).toBeVisible();
		await expect(
			page.locator('.islabeya-auth__seg a[aria-current]')
		).toHaveText('Quiero comprar');

		await page.goto(PANTALLAS.vendedor);
		await expect(page.locator('.islabeya-auth__title')).toHaveText(
			'Vende tus productos en IslaBeya'
		);
		await expect(page.locator('.islabeya-auth__perks li')).toHaveText([
			'Publica tus productos en minutos',
			'Gestiona precio, stock y variantes',
			'Recibe tus pagos de forma segura',
		]);
		await expect(page.locator('#reg_shopname')).toBeVisible();
		await expect(
			page.getByRole('button', { name: 'Crear cuenta de vendedor' })
		).toBeVisible();
		await expect(
			page.locator('.islabeya-auth__seg a[aria-current]')
		).toHaveText('Quiero vender');
	});

	test('recuperar: texto de la REF', async ({ page }) => {
		await page.goto(PANTALLAS.recuperar);
		await expect(page.locator('h1')).toHaveText(
			'¿Olvidaste tu contraseña?'
		);
		await expect(page.locator('.islabeya-auth__lead')).toHaveText(
			'Escribe el correo de tu cuenta y te enviaremos un enlace para crear una nueva.'
		);
		await expect(
			page.getByRole('button', { name: 'Enviar enlace' })
		).toBeVisible();
	});
});

test.describe('f4 acceso: errores del servidor (P-053)', () => {
	// Sin JS: se envía el formulario tal cual y los textos salen del servidor.
	test.use({ javaScriptEnabled: false });

	test('login vacío, correo mal escrito y datos incorrectos', async ({
		page,
	}) => {
		await page.goto(PANTALLAS.login);
		await page.locator('[data-auth-submit]').click();
		await expect(page.locator('h1')).toHaveText('Inicia sesión');
		expect(await alertaYMensajes(page)).toEqual({
			titulo: 'Faltan campos por completar',
			texto: 'Para iniciar sesión completa tu correo electrónico y tu contraseña. Si lo prefieres, puedes continuar como invitado.',
			campos: [
				'Ingresa tu correo electrónico.',
				'Ingresa tu contraseña.',
			],
		});
		await expect(page.locator('[role="alert"]')).toHaveCount(1);

		// Datos incorrectos: mismo aviso con correo existente o inexistente y con un usuario sin @ (no se enumeran usuarios).
		const avisos = [];
		for (const correo of [EXISTENTE, `no-existe-${sufijo}@example.test`, `no-existe-${sufijo}`]) {
			await page.locator('#login_email').fill(correo);
			await page.locator('#login_password').fill('incorrecta1');
			await page.locator('[data-auth-submit]').click();
			avisos.push(await alertaYMensajes(page));
		}
		expect(avisos[1]).toEqual(avisos[0]);
		expect(avisos[2]).toEqual(avisos[0]);
		expect(avisos[0].titulo).toBe('No pudimos iniciar sesión');
		expect(avisos[0].texto).toContain(
			'El correo o la contraseña no son correctos'
		);
	});

	test('registro: campos vacíos, correo repetido, contraseña floja y teléfono', async ({
		page,
	}) => {
		await page.goto(PANTALLAS.comprador);
		await page
			.getByRole('button', { name: 'Crear cuenta', exact: true })
			.click();
		expect(await alertaYMensajes(page)).toEqual({
			titulo: 'Faltan campos por completar',
			texto: 'Para crear tu cuenta completa tu nombre, tus apellidos, tu correo electrónico, una contraseña y la confirmación de la contraseña, y acepta los términos y condiciones.',
			campos: [
				'Ingresa tu nombre.',
				'Ingresa tus apellidos.',
				'Ingresa tu correo electrónico.',
				'La contraseña aún no cumple los requisitos.',
				'Repite tu contraseña.',
				'Debes aceptar los términos y condiciones.',
			],
		});

		await rellenarRegistro(page, { email: EXISTENTE });
		await page
			.getByRole('button', { name: 'Crear cuenta', exact: true })
			.click();
		expect(await alertaYMensajes(page)).toEqual({
			titulo: 'Revisa los datos ingresados',
			texto: 'Ya existe una cuenta con ese correo electrónico.',
			campos: ['Ya existe una cuenta con ese correo electrónico.'],
		});
		// Lo escrito se conserva, salvo las contraseñas.
		await expect(page.locator('#reg_fname')).toHaveValue('María');
		await expect(page.locator('#reg_password')).toHaveValue('');

		await rellenarRegistro(page, { pass: 'abc', pass2: 'abd' });
		await page
			.getByRole('button', { name: 'Crear cuenta', exact: true })
			.click();
		expect((await alertaYMensajes(page)).campos).toEqual([
			'La contraseña aún no cumple los requisitos.',
			'Las contraseñas no coinciden.',
		]);

		await rellenarRegistro(page, { phone: '12' });
		await page
			.getByRole('button', { name: 'Crear cuenta', exact: true })
			.click();
		expect(await alertaYMensajes(page)).toEqual({
			titulo: 'Revisa los datos ingresados',
			texto: 'Escribe un teléfono válido con su prefijo.',
			campos: ['Escribe un teléfono válido con su prefijo.'],
		});
		await expect(page.locator('#reg_phone')).toHaveAttribute(
			'aria-invalid',
			'true'
		);
	});

	test('registro de vendedor sin nombre de tienda', async ({ page }) => {
		await page.goto(PANTALLAS.vendedor);
		await rellenarRegistro(page, { shop: '' });
		await page
			.getByRole('button', { name: 'Crear cuenta de vendedor' })
			.click();
		expect(await alertaYMensajes(page)).toEqual({
			titulo: 'Revisa los datos ingresados',
			texto: 'Ingresa el nombre de tu tienda.',
			campos: ['Ingresa el nombre de tu tienda.'],
		});
	});

	test('recuperar: mismo mensaje exista o no el correo', async ({ page }) => {
		await page.goto(PANTALLAS.recuperar);
		await page.locator('#recover_email').fill('mal');
		await page.getByRole('button', { name: 'Enviar enlace' }).click();
		expect(await alertaYMensajes(page)).toEqual({
			titulo: 'Revisa tu correo electrónico',
			texto: 'Al correo le falta el símbolo @ (ej. nombre@correo.com).',
			campos: [
				'Al correo le falta el símbolo @ (ej. nombre@correo.com).',
			],
		});

		const textos = [];
		for (const correo of [EXISTENTE, `no-existe-${sufijo}@example.test`]) {
			await page.goto(PANTALLAS.recuperar);
			await page.locator('#recover_email').fill(correo);
			await page.getByRole('button', { name: 'Enviar enlace' }).click();
			await expect(page.locator('h1')).toHaveText('Revisa tu correo');
			textos.push(
				(
					await page.locator('.islabeya-auth__sent').innerText()
				).replace(correo, 'CORREO')
			);
		}
		expect(textos[0]).toBe(textos[1]);
		expect(textos[0]).toContain(
			'Si existe una cuenta con CORREO, recibirás un enlace para restablecer tu contraseña en los próximos minutos.'
		);
		await expect(
			page.getByRole('button', { name: '¿No te llegó? Reenviar enlace' })
		).toBeVisible();
		await expect(
			page.getByRole('link', { name: 'Volver a iniciar sesión' }).last()
		).toBeVisible();
	});
});

test.describe('f4 acceso: sin JS', () => {
	test.use({ javaScriptEnabled: false });

	test('no hay ojo, «Ingresar» está activo y se puede entrar', async ({
		page,
	}) => {
		await page.goto(PANTALLAS.login);
		await expect(page.locator('.islabeya-auth__eye').first()).toBeHidden();
		await expect(page.locator('[data-auth-submit]')).toBeEnabled();
		await page.locator('#login_email').fill(EXISTENTE);
		await page.locator('#login_password').fill(CLAVE);
		await page.locator('[data-auth-submit]').click();
		await page.waitForURL((u) => u.pathname === '/', {
			waitUntil: 'commit',
		});
		const cookies = await page.context().cookies();
		expect(
			cookies.some((c) => c.name.startsWith('wordpress_logged_in'))
		).toBe(true);
	});
});

test.describe('f4 acceso: cuenta nueva', () => {
	test('comprador: completa el registro, entra y guarda rol y teléfono', async ({
		page,
	}) => {
		await page.goto(PANTALLAS.comprador);
		const d = await rellenarRegistro(page, { phone: '5 123 4567' });
		creados.push(d.email);
		await page
			.getByRole('button', { name: 'Crear cuenta', exact: true })
			.click();
		await page.waitForURL((u) => u.pathname === '/', {
			waitUntil: 'commit',
		});
		const cookies = await page.context().cookies();
		expect(
			cookies.some((c) => c.name.startsWith('wordpress_logged_in'))
		).toBe(true);
		const id = wp('user', 'get', d.email, '--field=ID');
		expect(wp('user', 'get', id, '--field=roles')).toBe('customer');
		expect(wp('user', 'meta', 'get', id, 'billing_phone')).toMatch(
			/^\+53\d{8}$/
		);
		expect(wp('user', 'meta', 'get', id, 'first_name')).toBe('María');
	});

	test('vendedor: rol de Dokan, nombre de tienda y teléfono opcional', async ({
		page,
	}) => {
		await page.goto(PANTALLAS.vendedor);
		const d = await rellenarRegistro(page, {
			email: `acceso-vendedor-${sufijo}@example.test`,
			shop: `Tienda Prueba ${sufijo}`,
		});
		creados.push(d.email);
		await page
			.getByRole('button', { name: 'Crear cuenta de vendedor' })
			.click();
		// T052: el vendedor ve la pantalla de su tienda, no la portada.
		await expect(page.locator('h1')).toHaveText('Tu tienda está creada');
		const id = wp('user', 'get', d.email, '--field=ID');
		expect(wp('user', 'get', id, '--field=roles')).toBe('seller');
		expect(wp('user', 'meta', 'get', id, 'dokan_store_name')).toBe(
			`Tienda Prueba ${sufijo}`
		);
	});
});

test.describe('f4 acceso: contraseña nueva', () => {
	test('el enlace del correo lleva a la pantalla, valida y cambia la contraseña', async ({
		page,
	}) => {
		const claveNueva = 'Nueva456y';
		const clave = wp(
			'eval',
			`echo get_password_reset_key( get_user_by( 'ID', ${existenteId} ) );`
		);
		await page.goto(
			`/mi-cuenta/lost-password/?key=${clave}&id=${existenteId}`
		);
		await expect(page.locator('h1')).toHaveText(
			'Crea una contraseña nueva'
		);
		await expect(page.locator('.islabeya-auth__title')).toHaveText(
			'Recupera el acceso a tu cuenta'
		);
		await expect(page.locator('#password_1')).toHaveAttribute(
			'autocomplete',
			'new-password'
		);

		await page.locator('#password_1').fill('abc');
		await page.locator('#password_2').fill('abd');
		await page.getByRole('button', { name: 'Guardar contraseña' }).click();
		await expect(page.locator('h1')).toHaveText(
			'Crea una contraseña nueva'
		);
		expect((await alertaYMensajes(page)).campos).toEqual([
			'La contraseña aún no cumple los requisitos.',
			'Las contraseñas no coinciden.',
		]);

		await page.locator('#password_1').fill(claveNueva);
		await page.locator('#password_2').fill(claveNueva);
		await page.getByRole('button', { name: 'Guardar contraseña' }).click();
		// WooCommerce entra con la cuenta al cambiar la contraseña y lleva a Mi cuenta.
		await page.waitForURL(/password-reset=true/, { waitUntil: 'commit' });
		const cookies = await page.context().cookies();
		expect(
			cookies.some((c) => c.name.startsWith('wordpress_logged_in'))
		).toBe(true);
		expect(
			wp(
				'eval',
				`echo wp_check_password( '${claveNueva}', get_user_by( 'ID', ${existenteId} )->user_pass ) ? 'si' : 'no';`
			)
		).toBe('si');

		// La clave ya se usó: el mismo enlace da la pantalla de recuperar con el aviso.
		await page.context().clearCookies();
		await page.goto(
			`/mi-cuenta/lost-password/?key=${clave}&id=${existenteId}`
		);
		await expect(page.locator('h1')).toHaveText(
			'¿Olvidaste tu contraseña?'
		);
		await expect(page.locator('.islabeya-auth__alert-title')).toHaveText(
			'El enlace ya no sirve'
		);
		wp('user', 'update', existenteId, `--user_pass=${CLAVE}`);
	});
});

test.describe('f4 acceso: teclado, prefijo y adaptación', () => {
	test('mostrar u ocultar la contraseña por teclado', async ({ page }) => {
		await page.goto(PANTALLAS.login);
		const campo = page.locator('#login_password');
		const ojo = page.getByRole('button', { name: 'Mostrar contraseña' });
		await expect(ojo).toBeVisible();
		await expect(ojo).toHaveAttribute('aria-pressed', 'false');
		await campo.focus();
		await page.keyboard.press('Tab');
		await expect(ojo).toBeFocused();
		await page.keyboard.press('Enter');
		await expect(campo).toHaveAttribute('type', 'text');
		const oculto = page.getByRole('button', { name: 'Ocultar contraseña' });
		await expect(oculto).toHaveAttribute('aria-pressed', 'true');
		await page.keyboard.press('Space');
		await expect(campo).toHaveAttribute('type', 'password');
		await expect(ojo).toHaveAttribute('aria-pressed', 'false');
	});

	test('selector de prefijo en el registro', async ({ page }) => {
		await page.goto(PANTALLAS.comprador);
		const boton = page.locator('.islabeya-select--prefix .islabeya-select__btn');
		await expect(boton).toBeVisible();
		await expect(
			page.locator('script[src*="intl-tel"], link[href*="intlTel"]')
		).toHaveCount(0);
		await boton.click();
		await page.getByRole('option', { name: /Colombia/ }).click();
		await expect(page.locator('select[name="phone_country"]')).toHaveValue(
			'CO'
		);
	});

	test('la lista de requisitos aparece al escribir', async ({ page }) => {
		await page.goto(PANTALLAS.comprador);
		await expect(page.locator('.islabeya-auth__rules')).toBeHidden();
		await page.locator('#reg_password').fill('abc');
		await expect(page.locator('.islabeya-auth__rules')).toBeVisible();
		await expect(page.locator('[data-password-rule="letter"]')).toHaveClass(
			/is-met/
		);
	});

	for (const ancho of [375, 360, 320]) {
		test(`sin desbordamiento a ${ancho} px y con panel arriba`, async ({
			page,
		}) => {
			await page.setViewportSize({ width: ancho, height: 800 });
			for (const ruta of Object.values(PANTALLAS)) {
				await page.goto(ruta);
				const medidas = await page.evaluate(() => ({
					ancho: document.documentElement.scrollWidth,
					vista: window.innerWidth,
					panel: document
						.querySelector('.islabeya-auth__panel')
						.getBoundingClientRect(),
					form: document
						.querySelector('.islabeya-auth__form')
						.getBoundingClientRect(),
				}));
				expect(medidas.ancho, ruta).toBeLessThanOrEqual(medidas.vista);
				expect(medidas.panel.bottom, ruta).toBeLessThanOrEqual(
					medidas.form.top + 1
				);
				await expect(
					page.locator('.islabeya-auth__perks')
				).toBeHidden();
			}
		});
	}

	test('tamaño de toque de 44 px en botones y enlaces propios', async ({
		page,
	}) => {
		await page.setViewportSize({ width: 375, height: 800 });
		await page.goto(PANTALLAS.login);
		for (const loc of [
			page.locator('[data-auth-submit]'),
			page.getByRole('link', { name: 'Continuar como invitado' }),
			page.getByRole('link', { name: '¿Olvidaste tu contraseña?' }),
			page.locator('.islabeya-auth__eye').first(),
		]) {
			const caja = await loc.boundingBox();
			expect(caja.height).toBeGreaterThanOrEqual(42);
		}
	});
});

test.describe('f4 acceso: accesibilidad', () => {
	for (const [nombre, ruta] of Object.entries(PANTALLAS)) {
		test(`axe en ${nombre}`, async ({ page }) => {
			await page.goto(ruta);
			const { violations } = await new AxeBuilder({ page })
				.withTags(WCAG)
				.analyze();
			expect(
				violations.map(
					(v) =>
						`${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
				)
			).toEqual([]);
		});
	}

	test('axe con errores del servidor', async ({ page }) => {
		await page.goto(PANTALLAS.comprador);
		await page
			.getByRole('button', { name: 'Crear cuenta', exact: true })
			.click();
		await expect(page.locator('.islabeya-auth__alert')).toBeVisible();
		const { violations } = await new AxeBuilder({ page })
			.withTags(WCAG)
			.analyze();
		expect(
			violations.map(
				(v) =>
					`${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
			)
		).toEqual([]);
	});
});
