/** Draws the picture that social media and chat apps show with a link: the social card, with the title of the page. */
import { readFile } from 'node:fs/promises';
import { Resvg } from '@resvg/resvg-js';
import satori from 'satori';
import sharp from 'sharp';
import type { Page } from '../site';
import { ARRANGEMENTS, squares } from '../tidy';

export const WIDTH = 1200;
export const HEIGHT = 630;
const SQUARE = 46;
const STEP = 53;

const font = async ( weight: 400 | 500 ) => ( { name: 'Outfit', weight, data: await readFile( `node_modules/@fontsource/outfit/files/outfit-latin-${ weight }-normal.woff` ) } );
const [ regular, medium, logo ] = await Promise.all( [ font( 400 ), font( 500 ), readFile( 'brand-source/collections-logo-dark-lettering.svg', 'base64' ) ] );

// satori has no stylesheets, so in this file the styling is part of the drawing.
interface Box { type: string; key: null; props: { style: Record<string, string | number>; children?: string | Box | Box[] } }
const box = ( style: Box[ 'props' ][ 'style' ], children?: Box[ 'props' ][ 'children' ] ): Box => ( { type: 'div', key: null, props: { style: { display: 'flex', ...style }, children } } );

function tidySquares( arrangement: number ) {
	return squares().map( ( square ) => ( { ...square.steps[ arrangement ], vermilion: square.vermilion } ) ).filter( ( { visible } ) => visible ).map( ( { column, row, tone, vermilion } ) =>
		box( { position: 'absolute', left: 26 + column * STEP, top: 53 + row * STEP, width: SQUARE, height: SQUARE, borderRadius: 4, background: vermilion ? '#f0441a' : '#fff', opacity: vermilion ? 1 : tone } )
	);
}

/** `number` chooses one of the arrangements of the hero, so that neighbouring pages look different. */
export async function shareImage( { title, description }: Page, number: number ): Promise<Buffer> {
	const card = box( { width: WIDTH, height: HEIGHT, background: '#fff', color: '#141414', fontFamily: 'Outfit' }, [
		box( { flexDirection: 'column', justifyContent: 'space-between', width: 730, padding: 64, boxSizing: 'border-box' }, [
			box( { width: 270, height: 56, backgroundImage: `url(data:image/svg+xml;base64,${ logo })`, backgroundSize: '100% 100%' } ),
			box( { flexDirection: 'column' }, [
				box( { fontSize: 76, fontWeight: 500, lineHeight: 1.05, letterSpacing: '-.03em' }, title ),
				box( { marginTop: 24, fontSize: 32, lineHeight: 1.35, color: '#5b5b64' }, description ),
			] ),
		] ),
		box( { position: 'relative', flexShrink: 0, width: 470, height: HEIGHT, background: '#14215e' }, tidySquares( number % ARRANGEMENTS.length ) ),
	] );
	const svg = await satori( card, { width: WIDTH, height: HEIGHT, fonts: [ { ...regular, style: 'normal' }, { ...medium, style: 'normal' } ] } );
	return sharp( new Resvg( svg ).render().asPng() ).flatten( { background: '#fff' } ).jpeg( { quality: 85, mozjpeg: true } ).toBuffer();
}
