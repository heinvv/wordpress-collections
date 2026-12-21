/**
 * Makes every file on the Brand assets page from the SVGs in brand-source: PNGs, icons and the full kit.
 * The social card and the banner are pictures of brand-source/cards.html, see the README.
 */
import { copyFile, mkdir, readFile, readdir, writeFile } from 'node:fs/promises';
import sharp from 'sharp';
import { zipSync } from 'fflate';

const IN = 'brand-source/';
const OUT = 'public/brand/';
await mkdir( OUT, { recursive: true } );

const png = ( svg, width ) => sharp( svg, { density: 1200, limitInputPixels: false } ).resize( { width } ).png().toBuffer();
const names = ( await readdir( IN ) ).filter( ( file ) => file.endsWith( '.svg' ) );

await Promise.all( names.map( async ( file ) => {
	const svg = await readFile( IN + file );
	await writeFile( OUT + file, svg );
	if ( file === 'collections-favicon.svg' ) return;
	await writeFile( OUT + file.replace( '.svg', '.png' ), await png( svg, /logo|wordmark/.test( file ) ? 2400 : 1024 ) );
} ) );

/** An ICO file is a small table followed by PNGs. */
const favicon = await readFile( IN + 'collections-favicon.svg' );
const sizes = [ 16, 32, 48 ];
const pictures = await Promise.all( sizes.map( ( size ) => png( favicon, size ) ) );
const head = Buffer.alloc( 6 + 16 * sizes.length );
head.writeUInt16LE( 1, 2 );
head.writeUInt16LE( sizes.length, 4 );
let offset = head.length;
sizes.forEach( ( size, i ) => {
	const at = 6 + 16 * i;
	head.writeUInt8( size, at );
	head.writeUInt8( size, at + 1 );
	head.writeUInt16LE( 1, at + 4 );
	head.writeUInt16LE( 32, at + 6 );
	head.writeUInt32LE( pictures[ i ].length, at + 8 );
	head.writeUInt32LE( offset, at + 12 );
	offset += pictures[ i ].length;
} );
await writeFile( OUT + 'collections-favicon.ico', Buffer.concat( [ head, ...pictures ] ) );

await sharp( OUT + 'collections-plugin-banner-1544x500.png' ).resize( { width: 772 } ).png().toFile( OUT + 'collections-plugin-banner-772x250.png' );
const icon = await readFile( IN + 'collections-app-icon-vermilion.svg' );
await writeFile( OUT + 'collections-plugin-icon-256.png', await png( icon, 256 ) );
await writeFile( OUT + 'collections-plugin-icon-128.png', await png( icon, 128 ) );
// iOS rounds the corners itself, so its icon has a full, square background.
const mark = await png( await readFile( IN + 'collections-mark-white.svg' ), 116 );
await writeFile( OUT + 'collections-apple-touch-icon.png', await sharp( { create: { width: 180, height: 180, channels: 3, background: '#f0441a' } } ).composite( [ { input: mark } ] ).png().toBuffer() );
await copyFile( IN + 'collections-colours.json', OUT + 'collections-colours.json' );

await copyFile( OUT + 'collections-favicon.ico', 'public/favicon.ico' );
await copyFile( IN + 'collections-favicon.svg', 'public/favicon.svg' );
await copyFile( OUT + 'collections-apple-touch-icon.png', 'public/apple-touch-icon.png' );

const KIT = 'collections-brand-kit.zip';
const kit = {};
for ( const file of ( await readdir( OUT ) ).filter( ( name ) => name !== KIT && ! name.startsWith( '.' ) ).sort() ) kit[ `collections-brand-kit/${ file }` ] = new Uint8Array( await readFile( OUT + file ) );
await writeFile( OUT + KIT, zipSync( kit, { level: 9, mtime: new Date( '2026-01-01' ) } ) );
console.log( `${ Object.keys( kit ).length } files and the kit are in ${ OUT }` );
