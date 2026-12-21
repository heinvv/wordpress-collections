import type { APIRoute } from 'astro';
import releases from '../data/changelog.json';
import { docText, getDocs } from '../lib/docs';
import { llmsFull } from '../lib/llms';

export const GET: APIRoute = async ( { site } ) => new Response( llmsFull( ( await getDocs() ).map( docText ), releases, site ) );
