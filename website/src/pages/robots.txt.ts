import type { APIRoute } from 'astro';
import { address } from '../lib/address';

export const GET: APIRoute = ( { site } ) =>
	new Response( [ 'User-agent: *', 'Allow: /', ...( site ? [ '', `Sitemap: ${ address( '/sitemap-index.xml', site ) }` ] : [] ), '' ].join( '\n' ) );
