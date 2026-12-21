/**
 * The squares in the hero: scattered, then tidied into blocks, three times, then scattered again.
 *
 * Which square goes where is worked out while building, so the page itself only needs CSS.
 */
export const COLUMNS = 8;
export const ROWS = 10;

/** The scattered start: column, row, tone (opacity). Tone 1 is the vermilion square. */
export const HOME: ReadonlyArray<readonly [ number, number, number ]> = [
	[ 1, 0, .12 ], [ 4, 0, .12 ], [ 5, 0, .12 ], [ 6, 0, .28 ], [ 7, 0, .28 ],
	[ 0, 1, .45 ], [ 2, 1, .12 ], [ 4, 1, .12 ], [ 5, 1, .28 ], [ 6, 1, .12 ], [ 7, 1, .28 ],
	[ 1, 2, .28 ], [ 3, 2, .28 ], [ 4, 2, .28 ], [ 5, 2, .45 ], [ 6, 2, .45 ], [ 7, 2, .12 ],
	[ 0, 3, .28 ], [ 1, 3, .28 ], [ 3, 3, .12 ], [ 5, 3, .28 ], [ 6, 3, .45 ], [ 7, 3, .28 ],
	[ 0, 4, .28 ], [ 1, 4, .45 ], [ 2, 4, .12 ], [ 3, 4, .12 ], [ 5, 4, 1 ], [ 6, 4, .45 ], [ 7, 4, .12 ],
	[ 2, 5, .12 ], [ 3, 5, .12 ], [ 4, 5, .28 ], [ 5, 5, .45 ], [ 6, 5, .45 ], [ 7, 5, .28 ],
	[ 5, 6, .28 ], [ 6, 6, .45 ], [ 7, 6, .28 ],
	[ 0, 7, .45 ], [ 2, 7, .45 ], [ 3, 7, .12 ], [ 5, 7, .28 ], [ 6, 7, .12 ], [ 7, 7, .12 ],
	[ 0, 8, .12 ], [ 2, 8, .12 ], [ 3, 8, .28 ], [ 4, 8, .12 ], [ 5, 8, .28 ], [ 6, 8, .28 ], [ 7, 8, .12 ],
	[ 1, 9, .45 ], [ 2, 9, .28 ], [ 4, 9, .12 ], [ 5, 9, .12 ], [ 6, 9, .12 ], [ 7, 9, .28 ],
];

/** The tidy arrangements. A block is: column, row, width, height, tone. */
export const ARRANGEMENTS: ReadonlyArray<ReadonlyArray<readonly [ number, number, number, number, number ]>> = [
	[ [ 0, 0, 3, 2, .45 ], [ 4, 0, 4, 3, .28 ], [ 0, 3, 3, 4, .32 ], [ 4, 4, 2, 2, .6 ], [ 7, 4, 1, 2, .45 ], [ 4, 7, 4, 3, .45 ], [ 0, 8, 3, 2, .24 ] ],
	[ [ 0, 0, 5, 3, .32 ], [ 6, 0, 2, 2, .6 ], [ 6, 3, 2, 4, .45 ], [ 0, 4, 2, 2, .45 ], [ 3, 4, 2, 3, .24 ], [ 0, 7, 2, 3, .6 ], [ 3, 8, 5, 2, .36 ] ],
	[ [ 0, 0, 2, 4, .45 ], [ 3, 0, 3, 2, .6 ], [ 7, 0, 1, 2, .28 ], [ 3, 3, 5, 3, .36 ], [ 0, 5, 2, 2, .28 ], [ 0, 8, 4, 2, .45 ], [ 5, 7, 3, 3, .6 ] ],
];

export interface Step { column: number; row: number; visible: boolean; tone: number }
export interface Square { column: number; row: number; tone: number; vermilion: boolean; steps: Step[] }

/** Gives every row of the cost table its own column, at the lowest total cost (the Hungarian method). */
function assign( cost: number[][] ): number[] {
	const n = cost.length;
	const m = cost[ 0 ].length;
	const u = new Array( n + 1 ).fill( 0 );
	const v = new Array( m + 1 ).fill( 0 );
	const match = new Array( m + 1 ).fill( 0 );
	const way = new Array( m + 1 ).fill( 0 );
	for ( let i = 1; i <= n; i++ ) {
		match[ 0 ] = i;
		let j0 = 0;
		const least = new Array( m + 1 ).fill( Infinity );
		const used = new Array( m + 1 ).fill( false );
		do {
			used[ j0 ] = true;
			let delta = Infinity;
			let next = 0;
			for ( let j = 1; j <= m; j++ ) {
				if ( used[ j ] ) continue;
				const current = cost[ match[ j0 ] - 1 ][ j - 1 ] - u[ match[ j0 ] ] - v[ j ];
				if ( current < least[ j ] ) { least[ j ] = current; way[ j ] = j0; }
				if ( least[ j ] < delta ) { delta = least[ j ]; next = j; }
			}
			for ( let j = 0; j <= m; j++ ) {
				if ( used[ j ] ) { u[ match[ j ] ] += delta; v[ j ] -= delta; } else least[ j ] -= delta;
			}
			j0 = next;
		} while ( match[ j0 ] !== 0 );
		while ( j0 ) { match[ j0 ] = match[ way[ j0 ] ]; j0 = way[ j0 ]; }
	}
	const result = new Array( n ).fill( -1 );
	for ( let j = 1; j <= m; j++ ) if ( match[ j ] ) result[ match[ j ] - 1 ] = j - 1;
	return result;
}

/** Every square with its place in each arrangement, moving as little as possible. */
export function squares(): Square[] {
	const result: Square[] = HOME.map( ( [ column, row, tone ] ) => ( { column, row, tone, vermilion: tone === 1, steps: [] } ) );
	const distance = ( a: { column: number; row: number }, column: number, row: number ) => ( a.column - column ) ** 2 + ( a.row - row ) ** 2;

	ARRANGEMENTS.forEach( ( blocks, index ) => {
		const places = blocks.flatMap( ( [ x, y, w, h, tone ] ) =>
			Array.from( { length: w * h }, ( _, i ) => ( { column: x + ( i % w ), row: y + Math.floor( i / w ), tone } ) )
		);
		const last = index === ARRANGEMENTS.length - 1;
		const chosen = assign( places.map( ( place ) => result.map( ( square ) => {
			const from = square.steps.at( -1 ) ?? square;
			// The vermilion square always gets a place; before the end of the loop, stay near the start.
			return distance( from, place.column, place.row ) + ( last ? distance( square, place.column, place.row ) : 0 ) - ( square.vermilion ? 9999 : 0 );
		} ) ) );
		result.forEach( ( square, i ) => {
			const place = places[ chosen.indexOf( i ) ];
			const from = square.steps.at( -1 ) ?? square;
			square.steps.push( place ? { ...place, visible: true } : { column: from.column, row: from.row, visible: false, tone: .3 } );
		} );
	} );
	return result;
}
