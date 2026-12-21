/**
 * Lógica del armador de kits (T3). Piezas de prueba con los datos reales del catálogo (EUR = USD / 1,15).
 *   node --test tests/js/armador-core.test.mjs
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const A = createRequire( import.meta.url )( '../../assets/js/armador-core.js' );
const eur = ( usd ) => Math.round( ( usd / 1.15 ) * 100 ) / 100;
const P = ( id, r, n, usd, o = {} ) => ( { id, r, n, e: eur( usd ), s: o.env ? eur( o.env ) : 0, w: o.w || 0, wh: o.wh || 0, v: o.v || 0, f: o.f || '', c: o.c || null, u: '#' } );
const PIEZAS = [
	P( 'inv36', 'inv', 'Inversor 3,6 kW', 410, { w: 3600, f: 'mono', env: 25 } ),
	P( 'inv5', 'inv', 'Inversor 5 kW', 580, { w: 5000, v: 48, f: 'mono' } ),
	P( 'inv72', 'inv', 'Inversor 7,2 kW', 920, { w: 7200, f: 'mono', env: 60 } ),
	P( 'inv12t', 'inv', 'Inversor trifásico 12 kW', 1759, { w: 12000, f: 'trifasica', env: 70 } ),
	P( 'bat5', 'bat', 'Batería 5,12 kWh', 840, { wh: 5120, v: 51.2, env: 80 } ),
	P( 'bat10', 'bat', 'Batería 10,24 kWh', 1520, { wh: 10240, v: 51.2, env: 120 } ),
	P( 'bat32', 'bat', 'Batería 32 kWh', 3450, { wh: 32000, v: 51.2, env: 200 } ),
	P( 'alpha36', 'ess', 'Todo en uno 3,6 kW 8 kWh', 1650, { w: 3600, wh: 8000 } ),
	P( 'reg', 'acc', 'Regulador', 100, { c: [ 7200, 12000 ] } ),
	P( 'mc4', 'acc', 'MC4', 1.5 ),
];
const casa = ( o = {} ) => Object.assign( A.estadoInicial( true ), o );

test( 'casa típica: inversor de 3,6 kW y una batería, total = suma de líneas, sin paneles', () => {
	const k = A.armar( casa(), PIEZAS );
	assert.equal( k.vacio, false );
	assert.equal( k.elegida.inv.id, 'inv36' );
	assert.equal( k.elegida.bat.p.id, 'bat5' );
	assert.equal( k.total, Math.round( k.lineas.reduce( ( s, l ) => s + l.sub, 0 ) * 100 ) / 100 );
	assert.ok( k.avisos.some( ( a ) => a.k === 'paneles' && a.tipo === 'falta' ) );
	assert.ok( k.envio > 0 && k.sinEnvio.includes( 'Batería 5,12 kWh' ) === false );
} );

test( 'poca carga: un router y 2 horas piden la batería más pequeña', () => {
	const s = A.estadoInicial( false );
	s.eq.router.q = 1;
	s.horas = 2;
	const k = A.armar( s, PIEZAS );
	assert.equal( k.elegida.inv.id, 'inv36' );
	assert.equal( k.elegida.bat.n, 1 );
} );

test( 'mucha carga: sube a un inversor mayor y a varias baterías, y avisa de que se juntan por confirmar', () => {
	const s = casa();
	s.eq.split.q = 2;
	s.eq.lavadora.q = 1;
	s.horas = 12;
	const k = A.armar( s, PIEZAS );
	assert.ok( k.elegida.inv.w >= k.necesarioW );
	assert.ok( k.elegida.bat.p.wh * k.elegida.bat.n * A.CFG.util >= k.consumo.apagonWh );
	if ( k.elegida.bat.n > 1 ) {
		assert.ok( k.avisos.some( ( a ) => a.k === 'varias' && a.tipo === 'confirmar' ) );
	}
} );

test( 'ningún inversor cubre: dice que falta, da el más cercano y propone dejar un equipo para después', () => {
	const s = A.estadoInicial( false );
	s.eq.hornilla.q = 5; // 6 kW
	s.eq.split.q = 2;
	const sin = PIEZAS.filter( ( p ) => p.id !== 'inv12t' );
	const k = A.armar( s, sin );
	assert.equal( k.elegida.inv.id, 'inv72' );
	const av = k.avisos.find( ( a ) => a.k === 'inversor' );
	assert.ok( av && av.tipo === 'falta' );
	assert.equal( k.elegida.cubre, false );
} );

test( 'sin batería adecuada: muestra la mayor y ofrece las horas que sí cubre', () => {
	const s = casa( { horas: 24 } );
	s.eq.split.q = 4;
	s.eq.refri.q = 4;
	const soloPequena = PIEZAS.filter( ( p ) => p.id !== 'bat10' && p.id !== 'bat32' );
	const k = A.armar( s, soloPequena );
	const av = k.avisos.find( ( a ) => a.k === 'bateria' );
	assert.ok( av, 'aviso de batería insuficiente' );
	assert.equal( k.elegida.cubre, false );
	if ( av.accion ) {
		assert.equal( av.accion.tipo, 'horas' );
		assert.ok( av.accion.valor < 24 );
	}
} );

test( 'sin baterías en el catálogo: arma lo que hay y lo dice', () => {
	const k = A.armar( casa(), PIEZAS.filter( ( p ) => p.r !== 'bat' && p.r !== 'ess' ) );
	assert.ok( k.avisos.some( ( a ) => a.k === 'sin-bat' ) );
	assert.equal( k.elegida.bat, null );
} );

test( 'inversor sin voltaje de batería declarado: por confirmar, sin veredicto; con voltaje: solo «coinciden»', () => {
	const sinV = A.compatibilidad( PIEZAS[ 0 ], PIEZAS[ 4 ] );
	assert.equal( sinV.ok, false );
	assert.match( sinV.texto, /por confirmar/ );
	const conV = A.compatibilidad( PIEZAS[ 1 ], PIEZAS[ 4 ] );
	assert.equal( conV.ok, true );
	assert.match( conV.texto, /confirma por WhatsApp/ );
	const otro = A.compatibilidad( { v: 24 }, PIEZAS[ 4 ] );
	assert.equal( otro.ok, false );
	assert.match( otro.texto, /no coincide/ );
} );

test( 'accesorios: regulador solo con 7,2 o 12 kW; MC4 libre; no se aplican si no corresponde', () => {
	assert.equal( A.aplica( PIEZAS[ 8 ], 7200 ), 'si' );
	assert.equal( A.aplica( PIEZAS[ 8 ], 3600 ), 'no' );
	assert.equal( A.aplica( PIEZAS[ 8 ], 7000 ), 'confirmar' );
	assert.equal( A.aplica( PIEZAS[ 9 ], 3600 ), 'libre' );
	const s = casa();
	s.acc = { reg: 1, mc4: 4 };
	const k = A.armar( s, PIEZAS );
	assert.equal( k.lineas.some( ( l ) => l.p.id === 'reg' ), false, 'el regulador no aplica a 3,6 kW' );
	assert.equal( k.lineas.find( ( l ) => l.p.id === 'mc4' ).q, 4 );
} );

test( 'todo en uno: solo se ofrece si cubre; se puede elegir por la opción', () => {
	const s = A.estadoInicial( false );
	s.eq.router.q = 1;
	s.eq.luz.q = 3;
	s.horas = 4;
	const k = A.armar( s, PIEZAS );
	assert.ok( k.opciones.some( ( o ) => o.key === 'ess' ) );
	const e = A.armar( Object.assign( s, { opt: 'ess' } ), PIEZAS );
	assert.equal( e.elegida.key, 'ess' );
	assert.ok( e.avisos.some( ( a ) => a.k === 'ess' ) );
	const grande = casa( { horas: 24 } );
	grande.eq.split.q = 3;
	assert.equal( A.armar( grande, PIEZAS ).opciones.some( ( o ) => o.key === 'ess' ), false );
} );

test( 'enlace compartible: ida y vuelta, y un hash manipulado no rompe', () => {
	const s = casa( { horas: 8, panel: 'ya', opt: 'sep' } );
	s.acc = { mc4: 4 };
	const h = A.aHash( s );
	const r = A.desdeHash( '#' + h, [ 'mc4', 'reg' ] );
	assert.deepEqual( r.eq.refri, s.eq.refri );
	assert.equal( r.horas, 8 );
	assert.equal( r.panel, 'ya' );
	assert.equal( r.acc.mc4, 4 );
	const roto = A.desdeHash( '#e=refri.99.-5.0,__proto__.1.1.1,xx.3.3.3,split.a.b.c&h=999&p=<x>&o=zzz&a=mc4.50,hack.1', [ 'mc4' ] );
	assert.equal( roto.eq.refri.q, 0, 'cantidad fuera de rango se ignora' );
	assert.equal( roto.eq.refri.h, 24 );
	assert.equal( roto.horas, 6 );
	assert.equal( roto.panel, 'no' );
	assert.equal( roto.opt, '' );
	assert.equal( roto.acc.mc4, 0 );
	assert.equal( roto.acc.hack, undefined );
	assert.equal( A.desdeHash( '#nada', [] ), null );
	assert.equal( A.desdeHash( '', [] ), null );
	assert.doesNotThrow( () => A.armar( roto, PIEZAS ) );
} );

test( 'factor distinto: el total sigue la suma de los precios de las piezas que se le pasan', () => {
	const x2 = PIEZAS.map( ( p ) => Object.assign( {}, p, { e: p.e * 2, s: p.s * 2 } ) );
	const a = A.armar( casa(), PIEZAS );
	const b = A.armar( casa(), x2 );
	assert.ok( Math.abs( b.total - a.total * 2 ) < 0.05 );
} );

test( 'resumen: rótulo de precio de referencia, envío aparte, sin paneles, sin datos personales y recorte', () => {
	const s = casa();
	const k = A.armar( s, PIEZAS );
	const t = A.resumen( s, k, 'https://x.test/armador-solar/#e=1', 1000 );
	assert.match( t, /Precio de referencia de las piezas, sin paneles; envío aparte/ );
	assert.match( t, /orientativo/ );
	assert.match( t, /Paneles: no incluidos/ );
	assert.doesNotMatch( t, /kit completo/i );
	const corto = A.resumen( s, k, 'https://x.test/#e', 330 );
	assert.ok( corto.length <= 400 && /Precio de referencia/.test( corto ) && /Enlace/.test( corto ) );
} );

test( 'casa vacía: no inventa un kit', () => {
	const k = A.armar( A.estadoInicial( false ), PIEZAS );
	assert.equal( k.vacio, true );
	assert.equal( k.lineas.length, 0 );
} );

test( 'eur respeta el formato de WooCommerce y el cálculo no cambia', () => {
	assert.equal( A.eur( 1086.954 ), '1086,95 €' );
	A.setFormat( { dec: '.', mil: ',', n: 2, sim: '€', pos: 'left' } );
	assert.equal( A.eur( 1086.954 ), '€1,086.95' );
	assert.equal( A.eur( 730.43 ), '€730.43' );
	assert.equal( eur( 840 ), 730.43 );
	A.setFormat( { dec: ',', mil: '', pos: 'right_space' } );
} );
