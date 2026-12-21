import type { APIRoute } from 'astro';
import { docText, getDocs } from '../lib/docs';
import { llms } from '../lib/llms';

export const GET: APIRoute = async ( { site } ) => new Response( llms( ( await getDocs() ).map( docText ), site ) );
