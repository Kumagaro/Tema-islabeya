/**
 * Genera un WebM mínimo y válido (VP8, 10 fotogramas iguales de 100 ms) sin ffmpeg: toma el fotograma clave de un WebP
 * con pérdida (que es un fotograma VP8) y lo envuelve en un contenedor Matroska/WebM.
 */
const id = ( hex ) => Buffer.from( hex, 'hex' );
const size = ( n ) => {
	const b = Buffer.alloc( 8 );
	b.writeUIntBE( 0x01, 0, 1 );
	b.writeUIntBE( n, 2, 6 );
	return b;
};
const el = ( hex, data ) => Buffer.concat( [ id( hex ), size( data.length ), data ] );
const uint = ( hex, n ) => el( hex, Buffer.from( n.toString( 16 ).padStart( n > 255 ? 4 : 2, '0' ), 'hex' ) );

/**
 * @param {Buffer} webp Archivo WebP con pérdida.
 * @return {Buffer} WebM.
 */
export function webmDesdeWebp( webp ) {
	let pos = 12;
	let frame = null;
	while ( pos < webp.length ) {
		const tag = webp.toString( 'ascii', pos, pos + 4 );
		const len = webp.readUInt32LE( pos + 4 );
		if ( tag === 'VP8 ' ) {
			frame = webp.subarray( pos + 8, pos + 8 + len );
		}
		pos += 8 + len + ( len % 2 );
	}
	if ( ! frame ) {
		throw new Error( 'El WebP no es con pérdida' );
	}
	const w = frame.readUInt16LE( 6 ) & 0x3fff;
	const h = frame.readUInt16LE( 8 ) & 0x3fff;
	const head = el( '1A45DFA3', Buffer.concat( [ uint( '4286', 1 ), uint( '42F7', 1 ), uint( '42F2', 4 ), uint( '42F3', 8 ), el( '4282', Buffer.from( 'webm' ) ), uint( '4287', 2 ), uint( '4285', 2 ) ] ) );
	const dur = Buffer.alloc( 4 );
	dur.writeFloatBE( 1000 );
	const info = el( '1549A966', Buffer.concat( [ uint( '2AD7B1', 1000000 ), el( '4489', dur ), el( '4D80', Buffer.from( 'islabeya' ) ), el( '5741', Buffer.from( 'islabeya' ) ) ] ) );
	const wh = ( hex, n ) => el( hex, Buffer.from( n.toString( 16 ).padStart( 4, '0' ), 'hex' ) );
	const tracks = el( '1654AE6B', el( 'AE', Buffer.concat( [ uint( 'D7', 1 ), uint( '73C5', 1 ), uint( '83', 1 ), el( '86', Buffer.from( 'V_VP8' ) ), el( 'E0', Buffer.concat( [ wh( 'B0', w ), wh( 'BA', h ) ] ) ) ] ) ) );
	const blocks = [ uint( 'E7', 0 ) ];
	for ( let i = 0; i < 10; i++ ) {
		const t = Buffer.alloc( 2 );
		t.writeInt16BE( i * 100 );
		blocks.push( el( 'A3', Buffer.concat( [ Buffer.from( [ 0x81 ] ), t, Buffer.from( [ 0x80 ] ), frame ] ) ) );
	}
	return Buffer.concat( [ head, el( '18538067', Buffer.concat( [ info, tracks, el( '1F43B675', Buffer.concat( blocks ) ) ] ) ) ] );
}
