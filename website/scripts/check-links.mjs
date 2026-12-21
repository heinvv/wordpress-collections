/**
 * After a build: does every internal link, image, download and #part on every page exist? And is every page complete
 * for search engines? Uses the same SITE_URL as the build.
 */
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import path from 'node:path';

const DIST = 'dist';
const SITE = process.env.SITE_URL ?? 'http://localhost:4321';
const pages = readdirSync( DIST, { recursive: true } ).filter( ( file ) => file.endsWith( '.html' ) );
const html = new Map( pages.map( ( file ) => [ file, readFileSync( path.join( DIST, file ), 'utf8' ) ] ) );
const problems = [];
const seen = new Map();
let count = 0;
for ( const [ page, text ] of html ) {
	const base = new URL( page.replace( /index\.html$/, '' ), SITE );
	const targets = [ ...text.matchAll( /\s(?:href|src)="([^"]+)"/g ) ].map( ( m ) => m[ 1 ] );
	targets.push( ...[ ...text.matchAll( /property="og:image" content="([^"]+)"/g ) ].map( ( m ) => m[ 1 ] ) );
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
	const hidden = text.includes( 'content="noindex"' );
	const data = text.match( /<script type="application\/ld\+json">(.*?)<\/script>/ )?.[ 1 ];
	if ( hidden !== ! data ) problems.push( `${ page }: ${ hidden ? 'has' : 'no' } structured data` );
	if ( data && ! JSON.parse( data )[ '@graph' ].length ) problems.push( `${ page }: empty structured data` );
	if ( ( text.match( /<h1[\s>]/g ) ?? [] ).length !== 1 ) problems.push( `${ page }: needs exactly one h1` );
	for ( const [ what, value ] of [ [ 'title', text.match( /<title>(.*?)<\/title>/ )?.[ 1 ] ], [ 'description', text.match( /name="description" content="(.*?)"/ )?.[ 1 ] ] ] ) {
		if ( hidden ) break;
		const other = seen.get( `${ what }: ${ value }` );
		if ( ! value || other ) problems.push( `${ page }: ${ other ? `same ${ what } as ${ other }` : `no ${ what }` }` );
		seen.set( `${ what }: ${ value }`, page );
	}
	if ( /<script(?![^>]*json)/.test( text ) ) problems.push( `${ page }: contains JavaScript` );
	if ( /fonts\.g(oogleapis|static)\.com/.test( text ) ) problems.push( `${ page }: loads fonts from Google` );
}
for ( const file of [ 'llms.txt', 'llms-full.txt' ] ) {
	const text = readFileSync( path.join( DIST, file ), 'utf8' );
	for ( const [ , target ] of text.matchAll( /\]\(([^)\s]+)\)/g ) ) {
		const url = URL.canParse( target ) && new URL( target );
		if ( ! url && ! target.startsWith( '#' ) ) problems.push( `${ file }: ${ target } is not a full address` );
		if ( ! url || url.host !== new URL( SITE ).host ) continue;
		count++;
		if ( ! existsSync( path.join( DIST, url.pathname, url.pathname.endsWith( '/' ) ? 'index.html' : '' ) ) ) problems.push( `${ file }: ${ target }` );
	}
}
if ( problems.length ) { console.error( problems.join( '\n' ) ); process.exit( 1 ); }
console.log( `${ html.size } pages, ${ count } links and files: all fine, and no JavaScript.` );
