/**
 * WP-H4: ajustes de la tienda y métodos de cobro del panel del vendedor de Dokan con el estilo del tema
 * (docs/pasos-wph4-ajustes.md).
 * - Tienda: estructura (un h1, etiquetas, todo en español), guardado por el AJAX de Dokan con ida y vuelta de datos
 *   (nombre, tipo, teléfono con prefijo, dirección con provincia y municipio dependientes, horario, correo),
 *   validaciones con el error asociado al campo (cliente y servidor) y subida y quitar de logo y banner.
 * - Zona de riesgo: «Dejar de vender» con y sin pedidos abiertos, diálogo de confirmación y «Reactivar».
 * - Cobros: lista, alta de PayPal y de cuenta bancaria con validación, datos enmascarados y desconexión confirmada.
 * - axe, sin desbordes a 1440/1024/768/375 y capturas.
 *
 * Crea con WP-CLI dos vendedores y un pedido abierto del B (tests/php/wph4-fixtures.php) y los borra al acabar. WP-CLI tarda
 * en este equipo: ISLABEYA_WPH4_SESIONES=<json> reutiliza los datos ya creados y no borra nada. Activa el método «bank» de
 * Dokan solo durante la prueba (si no estaba ya configurado el ajuste `dokan_withdraw`). Si ISLABEYA_CAPTURAS apunta a una
 * carpeta, guarda capturas.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import { fileURLToPath } from 'node:url';

const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI =
	process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const MYSQL =
	process.env.ISLABEYA_MYSQL ||
	'C:/laragon2/bin/mariadb/mariadb-11.4.12-winx64/bin/mysql.exe';
const AQUI = path.dirname(fileURLToPath(import.meta.url));
const wp = (...args) =>
	execFileSync(PHP, [WPCLI, `--path=${SITIO}`, ...args], {
		encoding: 'utf8',
		stdio: ['ignore', 'pipe', 'ignore'],
		maxBuffer: 1 << 24,
	}).trim();
const sql = (consulta) =>
	execFileSync(
		MYSQL,
		[
			'--host=127.0.0.1',
			'--port=3307',
			'--user=root',
			'--batch',
			'--skip-column-names',
			`--execute=${consulta}`,
			'islabeya_ref',
		],
		{
			encoding: 'utf8',
			stdio: ['ignore', 'pipe', 'ignore'],
		}
	).trim();

test.describe.configure({ timeout: 280000, mode: 'serial' });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CAPTURAS = process.env.ISLABEYA_CAPTURAS;
const TIENDA = '/dashboard/settings/store/';
const COBROS = '/dashboard/settings/payment/';
let datos = {};
let creadas = false;
let bancoActivado = false;

test.beforeAll(() => {
	if (process.env.ISLABEYA_WPH4_SESIONES) {
		datos = JSON.parse(
			fs.readFileSync(process.env.ISLABEYA_WPH4_SESIONES, 'utf8')
		);
	} else {
		const salida = wp(
			'eval-file',
			path.join(AQUI, '..', 'php', 'wph4-fixtures.php')
		);
		datos = JSON.parse(salida.split('WPH4JSON').pop());
		creadas = true;
	}
	// Por defecto Dokan solo activa PayPal: el método bancario se activa mientras dura la prueba.
	if (
		!sql(
			"SELECT COUNT(*) FROM wp_options WHERE option_name='dokan_withdraw'"
		).startsWith('0')
	) {
		return;
	}
	const valor =
		'a:1:{s:16:"withdraw_methods";a:2:{s:6:"paypal";s:6:"paypal";s:4:"bank";s:4:"bank";}}';
	sql(
		`INSERT INTO wp_options (option_name, option_value, autoload) VALUES ('dokan_withdraw', '${valor}', 'yes')`
	);
	bancoActivado = true;
});

test.afterAll(() => {
	if (bancoActivado) {
		sql("DELETE FROM wp_options WHERE option_name='dokan_withdraw'");
	}
	if (!creadas) {
		return;
	}
	try {
		const ids = {
			orders: [datos.order],
			products: datos.products,
			users: [datos.a.id, datos.b.id],
		};
		fs.writeFileSync(path.join(AQUI, 'wph4-ids.json'), JSON.stringify(ids));
		wp(
			'eval-file',
			path.join(AQUI, '..', 'php', 'wph4-fixtures.php'),
			'borrar'
		);
	} catch {
		/* ya no existían */
	} finally {
		fs.rmSync(path.join(AQUI, 'wph4-ids.json'), { force: true });
	}
});

/**
 * Abre una ruta con la sesión de un vendedor de prueba (a o b).
 * @param browser
 * @param info
 * @param quien
 * @param ruta
 * @param ancho
 */
async function abrir(browser, info, quien, ruta, ancho) {
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const contexto = await browser.newContext({
		viewport: ancho ? { width: ancho, height: 900 } : viewport,
		isMobile,
		hasTouch,
		baseURL,
	});
	await contexto.addCookies(
		datos[quien].cookies
			.filter((c) => c.name.startsWith('wordpress_logged_in'))
			.map((c) => ({ name: c.name, value: c.value, url: baseURL }))
	);
	const page = await contexto.newPage();
	const respuesta = await page.goto(ruta, { waitUntil: 'load' });
	return { page, contexto, respuesta };
}

async function capturar(page, nombre) {
	if (CAPTURAS) {
		await page.screenshot({
			path: `${CAPTURAS}/${nombre}.png`,
			fullPage: true,
			animations: 'disabled',
			timeout: 120000,
		});
	}
}

async function sinIncumplimientos(page) {
	const { violations } = await new AxeBuilder({ page })
		.withTags(WCAG)
		.analyze();
	expect(
		violations.map(
			(v) =>
				`${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
		)
	).toEqual([]);
}

/**
 * Elige una opción en el selector del tema (isla-select) por el id del select nativo.
 * @param page
 * @param id
 * @param texto
 */
async function elegir(page, id, texto) {
	await page.locator(`#${id}-button`).click();
	await page.getByRole('option', { name: texto, exact: true }).click();
}

async function guardar(page, boton) {
	await boton.click();
	await expect(page.locator('#islabeya-toast-region')).toContainText(
		'Ajustes guardados',
		{ timeout: 60000 }
	);
}

/* eslint-disable no-bitwise -- CRC32 del formato PNG. */
/**
 * PNG sólido de w×h sin dependencias.
 *
 * @param {number}   w     Ancho.
 * @param {number}   h     Alto.
 * @param {number[]} color RGB.
 * @return {Buffer} Archivo PNG.
 */
function png(w, h, color = [30, 120, 80]) {
	const [r, g, b] = color;
	const fila = Buffer.alloc(w * 3 + 1);
	for (let x = 0; x < w; x++) {
		fila[1 + x * 3] = r;
		fila[2 + x * 3] = g;
		fila[3 + x * 3] = b;
	}
	const crudo = Buffer.concat(Array.from({ length: h }, () => fila));
	const tabla = Array.from({ length: 256 }, (_, n) => {
		let c = n;
		for (let k = 0; k < 8; k++) {
			c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
		}
		return c >>> 0;
	});
	const crc = (buf) => {
		let c = 0xffffffff;
		for (const byte of buf) {
			c = tabla[(c ^ byte) & 0xff] ^ (c >>> 8);
		}
		return (c ^ 0xffffffff) >>> 0;
	};
	const trozo = (tipo, cuerpo) => {
		const len = Buffer.alloc(4);
		len.writeUInt32BE(cuerpo.length);
		const sello = Buffer.alloc(4);
		sello.writeUInt32BE(crc(Buffer.concat([Buffer.from(tipo), cuerpo])));
		return Buffer.concat([len, Buffer.from(tipo), cuerpo, sello]);
	};
	const cab = Buffer.alloc(13);
	cab.writeUInt32BE(w, 0);
	cab.writeUInt32BE(h, 4);
	cab[8] = 8;
	cab[9] = 2;
	return Buffer.concat([
		Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
		trozo('IHDR', cab),
		trozo('IDAT', zlib.deflateSync(crudo)),
		trozo('IEND', Buffer.alloc(0)),
	]);
}

test('tienda: estructura, etiquetas visibles, español y un solo h1', async ({
	browser,
}, info) => {
	const { page, contexto, respuesta } = await abrir(
		browser,
		info,
		'a',
		TIENDA
	);
	expect(respuesta.status()).toBe(200);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText('Ajustes de la tienda');
	await expect(page.locator('#islabeya-header')).toHaveCount(0);
	// Una tarjeta por sección, cada una con su título.
	for (const titulo of [
		'Imagen de la tienda',
		'Datos de la tienda',
		'Dirección',
		'Horario de la tienda',
		'Zona de riesgo',
	]) {
		await expect(
			page.getByRole('heading', { level: 2, name: titulo })
		).toBeVisible();
	}
	// Etiquetas visibles asociadas a su campo.
	await expect(page.getByLabel('Nombre de la tienda')).toHaveValue(
		'Tienda A Ajustes'
	);
	await expect(page.getByLabel('Tipo de tienda')).toBeVisible();
	await expect(page.getByLabel('Calle y número')).toHaveValue(
		'Calle 5 nº 10'
	);
	await expect(page.getByLabel('Teléfono de la tienda')).toHaveValue(
		'55512345'
	);
	await expect(
		page.getByRole('checkbox', { name: 'Mostrar mi correo en la tienda' })
	).not.toBeChecked();
	// Los campos obligatorios y la ayuda quedan asociados por aria-describedby.
	const nombre = page.locator('#dokan_store_name');
	await expect(nombre).toHaveAttribute('aria-required', 'true');
	await expect(nombre).toHaveAttribute(
		'aria-describedby',
		'dokan_store_name-hint dokan_store_name-err'
	);
	// El prefijo es el componente del tema y el país va fijo (solo Cuba).
	await expect(
		page.locator('#islabeya-set-phone-country-button')
	).toContainText('+53');
	await expect(page.locator('#dokan_address_country')).toHaveValue('CU');
	// El municipio está bloqueado hasta elegir provincia.
	await expect(page.locator('#dokan_address_city')).toBeDisabled();
	// Todo el texto visible está en español (nada de las cadenas originales de Dokan).
	const texto = await page.locator('main').innerText();
	for (const ingles of [
		'Update Settings',
		'Store Name',
		'Profile Picture',
		'Visit Store',
		'Upload banner',
		'Phone No',
		'Store Schedule',
		'Show email address',
	]) {
		expect(texto).not.toContain(ingles);
	}
	// Los nombres de campo y el nonce de Dokan se conservan.
	for (const nombreCampo of [
		'dokan_store_name',
		'dokan_banner',
		'dokan_gravatar',
		'setting_phone',
		'setting_show_email',
		'dokan_address[street_1]',
		'dokan_address[country]',
		'dokan_address[state]',
		'dokan_address[city]',
		'dokan_address[zip]',
		'dokan_store_time_enabled',
		'_wpnonce',
		'dokan_update_store_settings',
	]) {
		await expect(
			page.locator(`#store-form [name="${nombreCampo}"]`).first()
		).toHaveCount(1);
	}
	await expect(page.locator('#store-form')).toHaveAttribute(
		'id',
		'store-form'
	);
	await capturar(page, 'h4-tienda-1440');
	await contexto.close();
});

test('tienda: guardar ajustes con ida y vuelta de datos (teléfono con prefijo, provincia y municipio, horario)', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', TIENDA);
	await page.getByLabel('Nombre de la tienda').fill('Tienda A Renombrada');
	await page.getByLabel('Tipo de tienda').fill('Combos y despensa');
	await page.getByLabel('Teléfono de la tienda').fill('5 234 5678');
	await page.getByLabel('Calle y número').fill('Calle 23 nº 456');
	await page
		.getByLabel('Entre calles, edificio o apartamento')
		.fill('entre 4 y 6, apto 2');
	// Provincia y municipio dependientes: el municipio solo ofrece los de la provincia.
	await elegir(page, 'dokan_address_state', datos.province);
	await expect(page.locator('#dokan_address_city')).toBeEnabled();
	await elegir(page, 'dokan_address_city', datos.municipality);
	await page.getByLabel('Código postal').fill('10400');
	await page
		.getByRole('checkbox', { name: 'Mostrar mi correo en la tienda' })
		.check();
	// Horario: lunes de 09:00 a 18:00.
	await page
		.getByRole('checkbox', {
			name: 'Mi tienda tiene horario de apertura y cierre',
		})
		.check();
	await expect(page.locator('#islabeya-set-schedule')).toBeVisible();
	const lunes = page.locator('[data-set-day]').filter({ hasText: /lunes/i });
	await lunes.getByRole('checkbox').check();
	await lunes.locator('[data-set-from]').fill('09:00');
	await lunes.locator('[data-set-to]').fill('18:00');
	await page
		.getByLabel('Aviso cuando la tienda está abierta')
		.fill('Abrimos de 9 a 18');
	// El botón superior de Dokan también envía el formulario.
	await guardar(page, page.locator('.dokan-update-setting-top-button'));
	await expect(
		page.locator('.dokan-ajax-response .dokan-alert-success')
	).toContainText('Tus ajustes se han guardado');
	await capturar(page, 'h4-tienda-guardada');

	// Vuelta: la misma pantalla recargada trae lo guardado.
	await page.reload({ waitUntil: 'load' });
	await expect(page.getByLabel('Nombre de la tienda')).toHaveValue(
		'Tienda A Renombrada'
	);
	await expect(page.getByLabel('Tipo de tienda')).toHaveValue(
		'Combos y despensa'
	);
	await expect(page.getByLabel('Teléfono de la tienda')).toHaveValue(
		'52345678'
	);
	await expect(page.locator('#setting_phone')).toHaveValue('+5352345678');
	await expect(page.locator('#islabeya-set-phone-country')).toHaveValue('CU');
	await expect(page.getByLabel('Calle y número')).toHaveValue(
		'Calle 23 nº 456'
	);
	await expect(page.locator('#dokan_address_state')).toHaveValue(
		datos.province
	);
	await expect(page.locator('#dokan_address_city')).toHaveValue(
		datos.municipality
	);
	await expect(page.locator('#dokan_address_country')).toHaveValue('CU');
	await expect(page.getByLabel('Código postal')).toHaveValue('10400');
	await expect(
		page.getByRole('checkbox', { name: 'Mostrar mi correo en la tienda' })
	).toBeChecked();
	await expect(
		page.getByRole('checkbox', {
			name: 'Mi tienda tiene horario de apertura y cierre',
		})
	).toBeChecked();
	const lunes2 = page.locator('[data-set-day]').filter({ hasText: /lunes/i });
	await expect(lunes2.locator('[data-set-from]')).toHaveValue('09:00');
	await expect(lunes2.locator('[data-set-to]')).toHaveValue('18:00');
	await expect(
		page.getByLabel('Aviso cuando la tienda está abierta')
	).toHaveValue('Abrimos de 9 a 18');
	// El nombre nuevo llega a la barra del panel.
	await expect(page.locator('.islabeya-dsh-top__name')).toHaveText(
		'Tienda A Renombrada'
	);
	await contexto.close();
});

test('tienda: validaciones con el error asociado al campo (cliente) y el mismo control en el servidor', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', TIENDA);
	const nombre = page.locator('#dokan_store_name');
	// Nombre vacío: error junto al campo, aria-invalid, foco y nada se envía.
	let peticiones = 0;
	page.on(
		'request',
		(r) =>
			r.url().includes('admin-ajax.php') &&
			r.postData()?.includes('dokan_settings') &&
			peticiones++
	);
	await nombre.fill('');
	await page.locator('#store-form input[type="submit"]').click();
	await expect(page.locator('#dokan_store_name-err')).toHaveText(
		'Ingresa el nombre de tu tienda.'
	);
	await expect(page.locator('#dokan_store_name-err')).toBeVisible();
	await expect(nombre).toHaveAttribute('aria-invalid', 'true');
	await expect(nombre).toBeFocused();
	expect(peticiones).toBe(0);
	await nombre.fill('Tienda A Renombrada');
	await expect(page.locator('#dokan_store_name-err')).toBeHidden();
	await expect(nombre).not.toHaveAttribute('aria-invalid', 'true');

	// Teléfono demasiado corto.
	const telefono = page.locator('#islabeya-set-phone');
	await telefono.fill('123');
	await page.locator('#store-form input[type="submit"]').click();
	await expect(page.locator('#islabeya-set-phone-err')).toHaveText(
		'Escribe un teléfono válido con su prefijo.'
	);
	await expect(telefono).toHaveAttribute('aria-invalid', 'true');
	await telefono.fill('52345678');

	// Horario: cierre antes de la apertura.
	await page
		.getByRole('checkbox', {
			name: 'Mi tienda tiene horario de apertura y cierre',
		})
		.check();
	const martes = page
		.locator('[data-set-day]')
		.filter({ hasText: /martes/i });
	await martes.getByRole('checkbox').check();
	await martes.locator('[data-set-from]').fill('18:00');
	await martes.locator('[data-set-to]').fill('09:00');
	await page.locator('#store-form input[type="submit"]').click();
	await expect(martes.locator('.islabeya-set-day__err')).toContainText(
		'la hora de cierre debe ser posterior a la de apertura'
	);
	await expect(martes.locator('[data-set-to]')).toHaveAttribute(
		'aria-invalid',
		'true'
	);
	expect(peticiones).toBe(0);
	await capturar(page, 'h4-tienda-errores');

	// Servidor: el mismo control sin pasar por el navegador (municipio de otra provincia, teléfono y nombre vacíos).
	const respuesta = await page.evaluate(
		async ({ provincia, ciudad }) => {
			const nonce = document.querySelector(
				'#store-form [name="_wpnonce"]'
			).value;
			const cuerpo = new URLSearchParams({
				action: 'dokan_settings',
				form_id: 'store-form',
				_wpnonce: nonce,
				dokan_store_name: '   ',
				islabeya_phone_country: 'CU',
				islabeya_phone_national: '12',
				'dokan_address[country]': 'US',
				'dokan_address[state]': provincia,
				'dokan_address[city]': ciudad,
			});
			const r = await fetch('/wp-admin/admin-ajax.php', {
				method: 'POST',
				body: cuerpo,
				credentials: 'same-origin',
			});
			return r.json();
		},
		{ provincia: datos.province_b, ciudad: datos.municipality }
	);
	expect(respuesta.success).toBe(false);
	const mensajes = [].concat(respuesta.data).join(' | ');
	expect(mensajes).toContain('Ingresa el nombre de tu tienda.');
	expect(mensajes).toContain('Escribe un teléfono válido con su prefijo.');
	expect(mensajes).toContain(
		'Ese municipio no pertenece a la provincia elegida.'
	);
	// Una imagen ajena (id de otro adjunto) tampoco se acepta.
	const ajena = await page.evaluate(async () => {
		const nonce = document.querySelector(
			'#store-form [name="_wpnonce"]'
		).value;
		const cuerpo = new URLSearchParams({
			action: 'dokan_settings',
			form_id: 'store-form',
			_wpnonce: nonce,
			dokan_store_name: 'X',
			dokan_gravatar: '1',
		});
		const r = await fetch('/wp-admin/admin-ajax.php', {
			method: 'POST',
			body: cuerpo,
			credentials: 'same-origin',
		});
		return r.json();
	});
	expect(ajena.success).toBe(false);
	expect([].concat(ajena.data).join(' ')).toContain('no es de tu tienda');
	await contexto.close();
});

test('logo y banner: subir con vista previa, validar tipo y tamaño, guardar y quitar', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', TIENDA);
	const logo = page.locator('[data-kind="logo"]');
	const banner = page.locator('[data-kind="banner"]');
	await expect(logo.locator('[data-set-image-empty]')).toBeVisible();
	await expect(logo.locator('[data-set-image-remove]')).toBeHidden();

	// Archivo que no es imagen aunque se llame .png: lo rechaza el servidor con el texto del contrato.
	await logo.locator('[data-set-image-file]').setInputFiles({
		name: 'falso.png',
		mimeType: 'image/png',
		buffer: Buffer.from('esto no es una imagen'),
	});
	await expect(page.locator('#islabeya-set-logo-err')).toHaveText(
		'Elige una imagen JPG, PNG o WebP.'
	);
	await expect(logo.locator('[data-set-image-file]')).toHaveAttribute(
		'aria-invalid',
		'true'
	);
	// Tipo no permitido (GIF) y más de 5 MB: se avisa antes de subir.
	await logo.locator('[data-set-image-file]').setInputFiles({
		name: 'animada.gif',
		mimeType: 'image/gif',
		buffer: Buffer.from('GIF89a'),
	});
	await expect(page.locator('#islabeya-set-logo-err')).toHaveText(
		'Elige una imagen JPG, PNG o WebP.'
	);
	await logo.locator('[data-set-image-file]').setInputFiles({
		name: 'enorme.png',
		mimeType: 'image/png',
		buffer: Buffer.alloc(5 * 1024 * 1024 + 10),
	});
	await expect(page.locator('#islabeya-set-logo-err')).toHaveText(
		'La imagen supera 5 MB.'
	);
	// Demasiado pequeña.
	await logo.locator('[data-set-image-file]').setInputFiles({
		name: 'chica.png',
		mimeType: 'image/png',
		buffer: png(100, 100),
	});
	await expect(page.locator('#islabeya-set-logo-err')).toContainText(
		'al menos 192'
	);
	await expect(logo.locator('[data-set-image-id]')).toHaveValue('0');

	// Logo válido: vista previa y el id que guarda Dokan.
	await logo.locator('[data-set-image-file]').setInputFiles({
		name: 'logo.png',
		mimeType: 'image/png',
		buffer: png(300, 300),
	});
	await expect(logo.locator('[data-set-image-img]')).toBeVisible({
		timeout: 60000,
	});
	await expect(logo.locator('[data-set-image-img]')).toHaveAttribute(
		'src',
		/islabeya-logo-.*\.webp/
	);
	await expect(page.locator('#islabeya-set-logo-err')).toBeHidden();
	const idLogo = await logo.locator('[data-set-image-id]').inputValue();
	expect(Number(idLogo)).toBeGreaterThan(0);
	await expect(logo.locator('[data-set-image-remove]')).toBeVisible();

	// Banner válido (más grande que las medidas de Dokan).
	await banner.locator('[data-set-image-file]').setInputFiles({
		name: 'banner.png',
		mimeType: 'image/png',
		buffer: png(800, 400, [20, 80, 140]),
	});
	await expect(banner.locator('[data-set-image-img]')).toBeVisible({
		timeout: 60000,
	});
	await expect(banner.locator('[data-set-image-img]')).toHaveAttribute(
		'src',
		/islabeya-banner-.*\.webp/
	);
	const idBanner = await banner.locator('[data-set-image-id]').inputValue();
	expect(Number(idBanner)).toBeGreaterThan(0);
	await capturar(page, 'h4-tienda-imagenes');

	// Guardar y volver: las dos imágenes siguen (Dokan guarda los ids que enviamos).
	await guardar(page, page.locator('#store-form input[type="submit"]'));
	await page.reload({ waitUntil: 'load' });
	await expect(
		page.locator('[data-kind="logo"] [data-set-image-id]')
	).toHaveValue(idLogo);
	await expect(
		page.locator('[data-kind="banner"] [data-set-image-id]')
	).toHaveValue(idBanner);
	await expect(
		page.locator('[data-kind="logo"] [data-set-image-img]')
	).toBeVisible();

	// Quitar el banner: se vacía el id y la vista previa; el foco no se pierde.
	const quitar = page.locator('[data-kind="banner"] [data-set-image-remove]');
	await quitar.click();
	await expect(page.locator('#islabeya-toast-region')).toContainText(
		'Imagen quitada',
		{ timeout: 60000 }
	);
	await expect(
		page.locator('[data-kind="banner"] [data-set-image-id]')
	).toHaveValue('0');
	await expect(
		page.locator('[data-kind="banner"] [data-set-image-empty]')
	).toBeVisible();
	await expect(quitar).toBeHidden();
	await expect(
		page.locator('[data-kind="banner"] [data-set-image-file]')
	).toBeFocused();
	await guardar(page, page.locator('.dokan-update-setting-top-button'));
	await page.reload({ waitUntil: 'load' });
	await expect(
		page.locator('[data-kind="banner"] [data-set-image-id]')
	).toHaveValue('0');
	await expect(
		page.locator('[data-kind="logo"] [data-set-image-id]')
	).toHaveValue(idLogo);
	await contexto.close();
});

test('zona de riesgo: con pedidos abiertos no se puede dejar de vender y el motivo enlaza a los pedidos', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'b', TIENDA);
	const zona = page.locator('#zona-de-riesgo');
	await expect(zona).toBeVisible();
	await expect(
		zona.getByRole('heading', { level: 2, name: 'Zona de riesgo' })
	).toBeVisible();
	await expect(zona).toContainText('Tienda activa');
	await expect(zona).toContainText('Productos:');
	await expect(zona).toContainText('Pedidos:');
	await expect(zona.locator('#islabeya-seller-blocked')).toContainText(
		'Tienes 1 pedido sin completar'
	);
	await expect(
		zona.getByRole('link', { name: 'Ver esos pedidos' })
	).toHaveAttribute('href', /\/dashboard\/orders\/?/);
	await expect(
		zona.getByRole('button', { name: 'Dejar de vender' })
	).toHaveCount(0);
	await capturar(page, 'h4-riesgo-bloqueada');
	await contexto.close();
});

test('zona de riesgo: dejar de vender (cancelar y confirmar) y reactivar desde el panel', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', TIENDA);
	const zona = page.locator('#zona-de-riesgo');
	await expect(zona).toContainText('Tienda activa');
	// Cancelar el diálogo no cambia nada.
	await zona.getByRole('button', { name: 'Dejar de vender' }).click();
	const dialogo = page.getByRole('alertdialog', {
		name: '¿Quieres dejar de vender?',
	});
	await expect(dialogo).toBeVisible();
	await capturar(page, 'h4-riesgo-dialogo');
	await dialogo.getByRole('button', { name: 'Cancelar' }).click();
	await expect(dialogo).toBeHidden();
	await expect(zona).toContainText('Tienda activa');
	await expect(
		zona.getByRole('button', { name: 'Dejar de vender' })
	).toBeFocused();
	// Confirmar: vuelve a los ajustes con el estado nuevo, el aviso y la opción de reactivar.
	await zona.getByRole('button', { name: 'Dejar de vender' }).click();
	await page
		.getByRole('alertdialog', { name: '¿Quieres dejar de vender?' })
		.getByRole('button', { name: 'Dejar de vender' })
		.click();
	await page.waitForURL(/guardado=baja/, { timeout: 120000 });
	await expect(page.locator('h1')).toHaveText('Ajustes de la tienda');
	const zona2 = page.locator('#zona-de-riesgo');
	await expect(zona2.locator('.islabeya-set-flash')).toContainText(
		'Dejaste de vender'
	);
	await expect(zona2).toContainText('Dejaste de vender');
	await expect(
		zona2.getByRole('button', { name: 'Reactivar mi tienda' })
	).toBeVisible();
	await expect(
		zona2.getByRole('button', { name: 'Dejar de vender' })
	).toHaveCount(0);
	await capturar(page, 'h4-riesgo-dejada');
	await sinIncumplimientos(page);
	// Reactivar.
	await zona2.getByRole('button', { name: 'Reactivar mi tienda' }).click();
	await page.waitForURL(/guardado=(reactivada|solicitud)/, {
		timeout: 120000,
	});
	const flash = page.locator('#zona-de-riesgo .islabeya-set-flash');
	if (page.url().includes('guardado=reactivada')) {
		await expect(flash).toContainText('Tu tienda vuelve a estar activa');
		await expect(page.locator('#zona-de-riesgo')).toContainText(
			'Tienda activa'
		);
		await expect(
			page
				.locator('#zona-de-riesgo')
				.getByRole('button', { name: 'Dejar de vender' })
		).toBeVisible();
	} else {
		await expect(flash).toContainText('solicitud');
		await expect(page.locator('#zona-de-riesgo')).toContainText(
			'Solicitud en revisión'
		);
	}
	await contexto.close();
});

test('cobros: lista, PayPal con validación y datos enmascarados', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'b', COBROS);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText('Métodos de cobro');
	await expect(
		page.getByRole('heading', { level: 2, name: 'Tus métodos de cobro' })
	).toBeVisible();
	// Repetible: si una ejecución anterior dejó PayPal configurado, se entra por «Gestionar».
	const nuevo = await page.getByText('Todavía no has configurado ningún método de cobro.').count();
	await expect(
		page.getByRole('heading', {
			level: 2,
			name: 'Añadir un método de cobro',
		})
	).toBeVisible();
	const texto = await page.locator('main').innerText();
	for (const ingles of [
		'Payment Methods',
		'Add Payment Method',
		'Manage',
		'Direct to',
		'There is no payment method',
	]) {
		expect(texto).not.toContain(ingles);
	}
	await capturar(page, 'h4-cobros-lista');
	await sinIncumplimientos(page);

	await page.getByRole('link', { name: nuevo ? /Añadir PayPal/ : /Gestionar PayPal/ }).click();
	await expect(page.locator('h1')).toHaveText('PayPal');
	const correo = page.locator('input[name="settings[paypal][email]"]');
	await correo.fill('esto-no-es-un-correo');
	await page.locator('#payment-form input[type="submit"]').click();
	await expect(
		page.locator('#payment-form .islabeya-field-error:visible')
	).toContainText('correo válido');
	await expect(correo).toHaveAttribute('aria-invalid', 'true');
	await correo.fill('cobros@example.test');
	await guardar(page, page.locator('#payment-form input[type="submit"]'));
	await page.goto(COBROS, { waitUntil: 'load' });
	const fila = page.locator('.islabeya-set-method', { hasText: 'PayPal' });
	await expect(fila.getByRole('link', { name: /Gestionar/ })).toBeVisible();
	// El correo solo se ve enmascarado en la lista.
	await expect(fila).not.toContainText('cobros@example.test');
	await expect(fila).toContainText(/c\*+@e\*+\.test/);
	await contexto.close();
});

test('cobros: cuenta bancaria (validación, guardado, enmascarado y desconexión confirmada)', async ({
	browser,
}, info) => {
	test.skip(
		!bancoActivado,
		'El ajuste dokan_withdraw ya existía: no se activa el método bancario.'
	);
	const { page, contexto } = await abrir(
		browser,
		info,
		'b',
		'/dashboard/settings/payment-manage-bank/'
	);
	await expect(page.locator('h1')).toHaveText('Cuenta bancaria');
	await expect(page.getByLabel('Titular de la cuenta')).toBeVisible();
	// Repetible: si una ejecución anterior dejó la cuenta conectada, se desconecta para empezar en blanco.
	if (await page.getByLabel('Titular de la cuenta').inputValue()) {
		await page.getByRole('button', { name: 'Desconectar cuenta' }).click();
		await page
			.getByRole('alertdialog', { name: 'Confirma la acción' })
			.getByRole('button', { name: 'Confirmar' })
			.click();
		await expect(page.locator('#islabeya-toast-region')).toContainText(
			'Ajustes guardados',
			{ timeout: 60000 }
		);
		await page.reload({ waitUntil: 'load' });
	}
	const texto = await page.locator('main').innerText();
	for (const ingles of [
		'Account Holder',
		'Account Number',
		'Bank Name',
		'Routing Number',
		'Add Account',
	]) {
		expect(texto).not.toContain(ingles);
	}
	await capturar(page, 'h4-cobros-banco');
	await sinIncumplimientos(page);
	// Sin datos: un error junto a cada obligatorio y nada se envía.
	await page.getByRole('checkbox', { name: /Declaro que soy titular/ }).uncheck();
	await page.getByRole('button', { name: 'Añadir cuenta' }).click();
	await expect(page.locator('#islabeya-bank-ac_name-err')).toHaveText(
		'Escribe el titular de la cuenta.'
	);
	await expect(page.locator('#islabeya-bank-ac_type-err')).toHaveText(
		'Elige el tipo de cuenta.'
	);
	await expect(page.locator('#islabeya-bank-ac_number-err')).toHaveText(
		'Escribe el número de cuenta.'
	);
	await expect(page.locator('#declaration-err')).toHaveText(
		'Confirma que la cuenta bancaria es tuya.'
	);
	await expect(page.locator('#islabeya-bank-ac_name')).toBeFocused();
	await capturar(page, 'h4-cobros-banco-errores');
	await page.getByLabel('Titular de la cuenta').fill('Vera Prueba');
	await elegir(page, 'islabeya-bank-ac_type', 'Personal');
	await page.getByLabel('Número de cuenta').fill('9205123412341234');
	await page.getByLabel('Código de enrutamiento').fill('123456');
	await page
		.getByRole('checkbox', { name: /Declaro que soy titular/ })
		.check();
	await guardar(
		page,
		page.getByRole('button', { name: /Añadir cuenta|Guardar cambios/ })
	);

	await page.goto(COBROS, { waitUntil: 'load' });
	const fila = page.locator('.islabeya-set-method', {
		hasText: 'Transferencia',
	});
	await expect(fila).toBeVisible();
	await expect(fila).toContainText('****1234');
	expect(await page.content()).not.toContain('9205123412341234');
	// Gestionar: el formulario viene con los datos y la declaración marcada.
	await fila.getByRole('link', { name: /Gestionar/ }).click();
	await expect(page.getByLabel('Titular de la cuenta')).toHaveValue(
		'Vera Prueba'
	);
	await expect(
		page.getByRole('checkbox', { name: /Declaro que soy titular/ })
	).toBeChecked();
	await page.waitForLoadState('load'); // Los scripts del tema son defer: antes de load el clic se perdería.
	// Desconectar pide confirmación con el diálogo del tema.
	await page.getByRole('button', { name: 'Desconectar cuenta' }).click();
	const dialogo = page.getByRole('alertdialog', {
		name: 'Confirma la acción',
	});
	await expect(dialogo).toContainText(
		'¿Quieres desconectar esta cuenta bancaria?'
	);
	await dialogo.getByRole('button', { name: 'Cancelar' }).click();
	await expect(dialogo).toBeHidden();
	await expect(page.getByLabel('Titular de la cuenta')).toHaveValue(
		'Vera Prueba'
	);
	await page.getByRole('button', { name: 'Desconectar cuenta' }).click();
	await page
		.getByRole('alertdialog', { name: 'Confirma la acción' })
		.getByRole('button', { name: 'Confirmar' })
		.click();
	await expect(page.locator('#islabeya-toast-region')).toContainText(
		'Ajustes guardados',
		{ timeout: 60000 }
	);
	await page.goto(COBROS, { waitUntil: 'load' });
	await expect(
		page
			.locator('.islabeya-set-method', { hasText: 'Transferencia' })
			.getByRole('link', { name: /Gestionar/ })
	).toHaveCount(0);
	await contexto.close();
});

test('axe: ajustes de la tienda (con horario abierto)', async ({
	browser,
}, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', TIENDA);
	await page
		.getByRole('checkbox', {
			name: 'Mi tienda tiene horario de apertura y cierre',
		})
		.check();
	await page.locator('#store-form input[type="submit"]').click(); // Puede haber errores visibles: también se revisan.
	await sinIncumplimientos(page);
	await capturar(page, 'h4-tienda-horario');
	await contexto.close();
});

// ISLABEYA_ANCHOS=375 (lista separada por comas) reparte la prueba en varios comandos: cada ancho carga tres pantallas.
test('sin desbordes a 1440, 1024, 768 y 375 y con capturas', async ({
	browser,
}, info) => {
	const anchos = (process.env.ISLABEYA_ANCHOS || '1440,1024,768,375').split(',').map(Number);
	for (const ancho of anchos) {
		const { page, contexto } = await abrir(
			browser,
			info,
			'a',
			TIENDA,
			ancho
		);
		const sobra = await page.evaluate(
			() => document.documentElement.scrollWidth - window.innerWidth
		);
		expect(sobra, `desborde horizontal a ${ancho}px`).toBeLessThanOrEqual(
			0
		);
		await capturar(page, `h4-tienda-${ancho}`);
		await page.goto(COBROS, { waitUntil: 'load' });
		expect(
			await page.evaluate(
				() => document.documentElement.scrollWidth - window.innerWidth
			)
		).toBeLessThanOrEqual(0);
		await capturar(page, `h4-cobros-${ancho}`);
		if (bancoActivado) {
			await page.goto('/dashboard/settings/payment-manage-bank/', {
				waitUntil: 'load',
			});
			expect(
				await page.evaluate(
					() =>
						document.documentElement.scrollWidth - window.innerWidth
				)
			).toBeLessThanOrEqual(0);
			await capturar(page, `h4-banco-${ancho}`);
		}
		await contexto.close();
	}
});
