import type { APIRoute, GetStaticPaths } from 'astro';
import { shareImagePath } from '../../lib/address';
import { getPages } from '../../lib/docs';
import { shareImage } from '../../lib/share-image';

export const getStaticPaths = ( async () => ( await getPages() ).map( ( page, number ) => ( {
	params: { path: shareImagePath( page.path ).replace( /^\/share\/|\.jpg$/g, '' ) },
	props: { page, number },
} ) ) ) satisfies GetStaticPaths;

export const GET: APIRoute = async ( { props } ) =>
	new Response( new Uint8Array( await shareImage( props.page, props.number ) ), { headers: { 'Content-Type': 'image/jpeg' } } );
