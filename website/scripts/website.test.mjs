import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import test from 'node:test';
import { llms, llmsFull, toPlain } from '../src/lib/llms.ts';
import { toJson } from '../src/lib/structured-data.ts';
import { ARRANGEMENTS, COLUMNS, HOME, ROWS, squares } from '../src/tidy.ts';
import { changelog, convert, DOCS } from './docs.mjs';

test( 'every arrangement is filled exactly, inside the grid', () => {
	const all = squares();
	assert.equal( all.length, HOME.length );
	ARRANGEMENTS.forEach( ( blocks, i ) => {
		const wanted = blocks.flatMap( ( [ x, y, w, h ] ) => Array.from( { length: w * h }, ( _, n ) => `${ x + n % w },${ y + Math.floor( n / w ) }` ) ).sort();
		const got = all.filter( ( s ) => s.steps[ i ].visible ).map( ( s ) => `${ s.steps[ i ].column },${ s.steps[ i ].row }` ).sort();
		assert.deepEqual( got, wanted );
		assert.equal( new Set( wanted ).size, wanted.length, 'blocks overlap' );
	} );
	for ( const s of all ) for ( const p of s.steps ) assert.ok( p.column >= 0 && p.column < COLUMNS && p.row >= 0 && p.row < ROWS );
} );

test( 'there is one vermilion square and it never disappears', () => {
	const vermilion = squares().filter( ( s ) => s.vermilion );
	assert.equal( vermilion.length, 1 );
	assert.ok( vermilion[ 0 ].steps.every( ( s ) => s.visible ) );
} );

test( 'documentation becomes website pages', () => {
	const doc = { slug: 'x', source: 'docs/X.md', title: 'X', description: 'Y', order: 1, group: 'Start' };
	const text = convert( '# X\n\n## § Part\n\n[THEMES.md](THEMES.md#in-code), [code](../src/a.ts), [IDENTITY.md](IDENTITY.md)\n\n![A](../.wordpress-org/screenshot-1.png)\n', doc );
	assert.match( text, /^---\ntitle: "X"/ );
	assert.doesNotMatch( text, /^# X|§/m );
	assert.match( text, /\[Themes\]\(\/docs\/themes\/#in-code\)/ );
	assert.match( text, /blob\/main\/src\/a\.ts/ );
	assert.match( text, /blob\/main\/docs\/IDENTITY\.md/ );
	assert.match( text, /\.\.\/\.\.\/assets\/screenshots\/screenshot-1\.png/ );
	assert.equal( new Set( DOCS.map( ( d ) => d.slug ) ).size, DOCS.length );
	assert.throws( () => convert( '# Guide\n', DOCS.find( ( d ) => d.slug === 'guide' ) ), /has changed/ );
} );

test( 'the changelog is read from readme.txt', () => {
	assert.deepEqual( changelog( 'a\n== Changelog ==\n\n= 0.2.0 =\n* One\n* Two\n\n= 0.1.0 =\n* Old\n' ), [ { version: '0.2.0', changes: [ 'One', 'Two' ] }, { version: '0.1.0', changes: [ 'Old' ] } ] );
	assert.throws( () => changelog( 'nothing' ) );
} );

test( 'llms.txt lists the documentation, llms-full.txt contains it', () => {
	const base = new URL( 'https://example.com' );
	const docs = [ { path: '/docs/x/', title: 'X', description: 'About X.', group: 'Start', text: 'Text of X.' } ];
	assert.match( llms( docs, base ), /^# Collections Dashboard\n\n> / );
	assert.match( llms( docs, base ), /## Start\n\n- \[X\]\(https:\/\/example\.com\/docs\/x\/\): About X\./ );
	const full = llmsFull( docs, [ { version: '0.1.0', changes: [ 'First' ] } ], base );
	assert.match( full, /## X\n\nhttps:\/\/example\.com\/docs\/x\/\n\nAbout X\.\n\nText of X\./ );
	assert.match( full, /### 0\.1\.0\n\n- First/ );
} );

test( 'plain Markdown has full addresses, and leaves code alone', () => {
	const text = toPlain( '## Part\n\n[a](/docs/y/#z) ![A form](../../assets/a.png)\n\n```sh\n## not a heading\n```\n', new URL( 'https://example.com' ) );
	assert.equal( text, '### Part\n\n[a](https://example.com/docs/y/#z) Screenshot: A form\n\n```sh\n## not a heading\n```' );
} );

test( 'structured data cannot close its script tag', () => {
	assert.doesNotMatch( toJson( [ { name: '</script>' } ] ), /</ );
} );

test( 'every component and view has a story', () => {
	for ( const folder of [ 'components', 'views' ] ) {
		const files = readdirSync( `src/${ folder }` );
		const missing = files.filter( ( file ) => /^[A-Za-z]+\.tsx$/.test( file ) && ! files.includes( file.replace( '.tsx', '.stories.tsx' ) ) );
		assert.deepEqual( missing, [] );
	}
} );

test( 'styling is in CSS files, not in pages or components', () => {
	const files = readdirSync( 'src', { recursive: true } ).filter( ( file ) => /\.(astro|tsx)$/.test( file ) );
	assert.ok( files.length > 20 );
	for ( const file of files ) {
		const code = readFileSync( `src/${ file }`, 'utf8' );
		assert.doesNotMatch( code, /<style/, `${ file } has a style block` );
		assert.doesNotMatch( code, /style=(?!\{ (variables|places)\()/, `${ file } has inline styling: use a class, or variables() for a value` );
	}
} );
