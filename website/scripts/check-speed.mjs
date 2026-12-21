/** After a build: is every page still light? Change a limit only on purpose. */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import path from 'node:path';
import { gzipSync } from 'node:zlib';

const DIST = 'dist';
const HOMEPAGE = 15; // KB of HTML and CSS, compressed.
const PAGE = 25; // The same, for every other page.
const PICTURE = 100; // KB for one picture on a phone.
const PHONE = 1080; // The width of a phone's screen, in its own pixels.
/** Pages that may load JavaScript, such as 'account/index.html'. */
const WITH_JAVASCRIPT = [];

const problems = [];
const size = ( file ) => statSync( path.join( DIST, file ) ).size / 1024;
const attribute = ( tag, name ) => tag.match( new RegExp( `\\s${ name }="([^"]*)"`, 'i' ) )?.[ 1 ];

/** The file a phone picks from a srcset: the first that is wide enough, or else the widest. */
function forPhone( srcset ) {
	const files = srcset.split( ',' ).map( ( part ) => part.trim().split( /\s+/ ) ).map( ( [ file, width ] ) => ( { file, width: parseInt( width, 10 ) } ) ).sort( ( a, b ) => a.width - b.width );
	return ( files.find( ( { width } ) => width >= PHONE ) ?? files.at( -1 ) ).file;
}

let heaviest = { file: '', kilobytes: 0 };
let heaviestPicture = { file: '', kilobytes: 0 };
const pages = readdirSync( DIST, { recursive: true } ).filter( ( file ) => file.endsWith( '.html' ) );
for ( const page of pages ) {
	const html = readFileSync( path.join( DIST, page ), 'utf8' );
	const kilobytes = gzipSync( html ).length / 1024;
	const limit = page === 'index.html' ? HOMEPAGE : PAGE;
	if ( kilobytes > heaviest.kilobytes ) heaviest = { file: page, kilobytes };
	if ( kilobytes > limit ) problems.push( `${ page }: ${ kilobytes.toFixed( 1 ) } KB, the limit is ${ limit } KB` );
	if ( /<link[^>]+rel="stylesheet"/.test( html ) ) problems.push( `${ page }: loads a separate stylesheet` );
	if ( ! WITH_JAVASCRIPT.includes( page ) && /<script(?![^>]*ld\+json)|<astro-island|<link[^>]+rel="modulepreload"/.test( html ) ) problems.push( `${ page }: loads JavaScript` );

	const pictures = new Set();
	const rest = html.replace( /<picture[\s\S]*?<\/picture>/g, ( picture ) => {
		const source = picture.match( /<source[^>]*media="\(max-width:[^>]*>/ )?.[ 0 ];
		if ( ! source ) return picture;
		pictures.add( forPhone( attribute( source, 'srcset' ) ) );
		return '';
	} );
	for ( const [ tag ] of rest.matchAll( /<img[^>]*>/g ) ) {
		const srcset = attribute( tag, 'srcset' );
		pictures.add( srcset ? forPhone( srcset ) : attribute( tag, 'src' ) );
		if ( ! attribute( tag, 'width' ) || ! attribute( tag, 'height' ) ) problems.push( `${ page }: a picture without width and height makes the page jump: ${ tag.slice( 0, 90 ) }` );
	}
	for ( const file of pictures ) {
		if ( ! file.startsWith( '/' ) ) continue; // Part of the page itself.
		if ( size( file ) > heaviestPicture.kilobytes ) heaviestPicture = { file, kilobytes: size( file ) };
		if ( size( file ) > PICTURE ) problems.push( `${ page }: ${ file } is ${ size( file ).toFixed( 0 ) } KB, the limit is ${ PICTURE } KB` );
	}
}
if ( problems.length ) { console.error( problems.join( '\n' ) ); process.exit( 1 ); }
const homepage = gzipSync( readFileSync( path.join( DIST, 'index.html' ) ) ).length / 1024;
console.log( `Homepage ${ homepage.toFixed( 1 ) } KB. Heaviest page ${ heaviest.file }, ${ heaviest.kilobytes.toFixed( 1 ) } KB. Heaviest picture on a phone ${ heaviestPicture.file }, ${ heaviestPicture.kilobytes.toFixed( 0 ) } KB.` );
