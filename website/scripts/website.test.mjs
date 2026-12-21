import assert from 'node:assert/strict';
import test from 'node:test';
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
