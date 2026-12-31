import { readdirSync, readFileSync, statSync } from 'node:fs';
import path from 'node:path';
import { gzipSync } from 'node:zlib';

const DIST = 'dist';
const HOMEPAGE_LIMIT_KB = 15;
const OTHER_PAGE_LIMIT_KB = 25;
const PHONE_PICTURE_LIMIT_KB = 100;
const PHONE_SCREEN_WIDTH_IN_DEVICE_PIXELS = 1080;
const PAGES_THAT_MAY_LOAD_JAVASCRIPT = [];

const problems = [];
const size = ( file ) => statSync( path.join( DIST, file ) ).size / 1024;
const attribute = ( tag, name ) => tag.match( new RegExp( `\\s${ name }="([^"]*)"`, 'i' ) )?.[ 1 ];

function phoneFileFromSrcset( srcset ) {
	const files = srcset.split( ',' ).map( ( part ) => part.trim().split( /\s+/ ) ).map( ( [ file, width ] ) => ( { file, width: parseInt( width, 10 ) } ) ).sort( ( a, b ) => a.width - b.width );
	return ( files.find( ( { width } ) => width >= PHONE_SCREEN_WIDTH_IN_DEVICE_PIXELS ) ?? files.at( -1 ) ).file;
}

let heaviest = { file: '', kilobytes: 0 };
let heaviestPicture = { file: '', kilobytes: 0 };
const pages = readdirSync( DIST, { recursive: true } ).filter( ( file ) => file.endsWith( '.html' ) );
for ( const page of pages ) {
	const html = readFileSync( path.join( DIST, page ), 'utf8' );
	const kilobytes = gzipSync( html ).length / 1024;
	const limit = page === 'index.html' ? HOMEPAGE_LIMIT_KB : OTHER_PAGE_LIMIT_KB;
	if ( kilobytes > heaviest.kilobytes ) heaviest = { file: page, kilobytes };
	if ( kilobytes > limit ) problems.push( `${ page }: ${ kilobytes.toFixed( 1 ) } KB, the limit is ${ limit } KB` );
	if ( /<link[^>]+rel="stylesheet"/.test( html ) ) problems.push( `${ page }: loads a separate stylesheet` );
	if ( ! PAGES_THAT_MAY_LOAD_JAVASCRIPT.includes( page ) && /<script(?![^>]*ld\+json)|<astro-island|<link[^>]+rel="modulepreload"/.test( html ) ) problems.push( `${ page }: loads JavaScript` );

	const pictures = new Set();
	const rest = html.replace( /<picture[\s\S]*?<\/picture>/g, ( picture ) => {
		const source = picture.match( /<source[^>]*media="\(max-width:[^>]*>/ )?.[ 0 ];
		if ( ! source ) return picture;
		pictures.add( phoneFileFromSrcset( attribute( source, 'srcset' ) ) );
		return '';
	} );
	for ( const [ tag ] of rest.matchAll( /<img[^>]*>/g ) ) {
		const srcset = attribute( tag, 'srcset' );
		pictures.add( srcset ? phoneFileFromSrcset( srcset ) : attribute( tag, 'src' ) );
		if ( ! attribute( tag, 'width' ) || ! attribute( tag, 'height' ) ) problems.push( `${ page }: a picture without width and height makes the page jump: ${ tag.slice( 0, 90 ) }` );
	}
	for ( const file of pictures ) {
		const isPartOfThePageItself = ! file.startsWith( '/' );
		if ( isPartOfThePageItself ) continue;
		if ( size( file ) > heaviestPicture.kilobytes ) heaviestPicture = { file, kilobytes: size( file ) };
		if ( size( file ) > PHONE_PICTURE_LIMIT_KB ) problems.push( `${ page }: ${ file } is ${ size( file ).toFixed( 0 ) } KB, the limit is ${ PHONE_PICTURE_LIMIT_KB } KB` );
	}
}
if ( problems.length ) { console.error( problems.join( '\n' ) ); process.exit( 1 ); }
const homepage = gzipSync( readFileSync( path.join( DIST, 'index.html' ) ) ).length / 1024;
console.log( `Homepage ${ homepage.toFixed( 1 ) } KB. Heaviest page ${ heaviest.file }, ${ heaviest.kilobytes.toFixed( 1 ) } KB. Heaviest picture on a phone ${ heaviestPicture.file }, ${ heaviestPicture.kilobytes.toFixed( 0 ) } KB.` );
