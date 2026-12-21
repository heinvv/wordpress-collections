/** After a build: does every internal link, image, download and #part on every page exist? */
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import path from 'node:path';

const DIST = 'dist';
const pages = readdirSync( DIST, { recursive: true } ).filter( ( file ) => file.endsWith( '.html' ) );
const html = new Map( pages.map( ( file ) => [ file, readFileSync( path.join( DIST, file ), 'utf8' ) ] ) );
const problems = [];
let count = 0;
for ( const [ page, text ] of html ) {
	const base = new URL( page.replace( /index\.html$/, '' ), 'https://site.test/' );
	const targets = [ ...text.matchAll( /\s(?:href|src)="([^"]+)"/g ) ].map( ( m ) => m[ 1 ] );
	for ( const [ , set ] of text.matchAll( /\ssrcset="([^"]+)"/g ) ) targets.push( ...set.split( ',' ).map( ( part ) => part.trim().split( ' ' )[ 0 ] ) );
	for ( const target of targets ) {
		const url = new URL( target.replaceAll( '&amp;', '&' ), base );
		if ( url.host !== base.host || ! /^https?:$/.test( url.protocol ) ) continue;
		count++;
		let file = decodeURIComponent( url.pathname ).slice( 1 );
		if ( file === '' || file.endsWith( '/' ) ) file += 'index.html';
		if ( ! existsSync( path.join( DIST, file ) ) || statSync( path.join( DIST, file ) ).isDirectory() ) problems.push( `${ page }: ${ target }` );
		else if ( url.hash && html.has( file ) && ! html.get( file ).includes( `id="${ decodeURIComponent( url.hash.slice( 1 ) ) }"` ) ) problems.push( `${ page }: ${ target } (no such part)` );
	}
	if ( /<script(?![^>]*json)/.test( text ) ) problems.push( `${ page }: contains JavaScript` );
	if ( /fonts\.g(oogleapis|static)\.com/.test( text ) ) problems.push( `${ page }: loads fonts from Google` );
}
if ( problems.length ) { console.error( problems.join( '\n' ) ); process.exit( 1 ); }
console.log( `${ html.size } pages, ${ count } links and files: all fine, and no JavaScript.` );
