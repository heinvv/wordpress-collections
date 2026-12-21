/**
 * Makes the documentation, its screenshots and the changelog from the plugin's own files:
 * docs/, .wordpress-org/ and readme.txt. Runs by itself before `dev`, `build` and `check`.
 */
import { copyFile, mkdir, readFile, rm, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { changelog, convert, DOCS } from './docs.mjs';

const website = path.join( import.meta.dirname, '..' );
const plugin = path.join( website, '..' );
const pages = path.join( website, 'src/content/docs' );
const images = path.join( website, 'src/assets/screenshots' );
const data = path.join( website, 'src/data' );

// Start empty, so that a page or screenshot that is gone from the plugin is gone here too.
await Promise.all( [ pages, images, data ].map( async ( folder ) => {
	await rm( folder, { recursive: true, force: true } );
	await mkdir( folder, { recursive: true } );
} ) );

const screenshots = new Set();
await Promise.all( DOCS.map( async ( doc ) => {
	const text = convert( await readFile( path.join( plugin, doc.source ), 'utf8' ), doc );
	for ( const [ , name ] of text.matchAll( /screenshots\/([\w.-]+)/g ) ) screenshots.add( name );
	await writeFile( path.join( pages, `${ doc.slug }.md` ), text );
} ) );
await Promise.all( [ ...screenshots ].map( ( name ) => copyFile( path.join( plugin, '.wordpress-org', name ), path.join( images, name ) ) ) );
await writeFile( path.join( data, 'changelog.json' ), JSON.stringify( changelog( await readFile( path.join( plugin, 'readme.txt' ), 'utf8' ) ), null, '\t' ) + '\n' );
console.log( `${ DOCS.length } pages, ${ screenshots.size } screenshots and the changelog come from the plugin.` );
