import { getCollection, type CollectionEntry } from 'astro:content';
import type { DocsGroup } from '../components/DocsMenu';
import { pages, type Page } from '../site';
import type { DocText } from './llms';

export type Doc = CollectionEntry<'docs'>;

/** The documentation, in the order of the menu. */
export async function getDocs(): Promise<Doc[]> {
	return ( await getCollection( 'docs' ) ).sort( ( a, b ) => a.data.order - b.data.order );
}

export function docPage( doc: Doc ): Page {
	return { path: `/docs/${ doc.id }/`, title: doc.data.title, description: doc.data.description };
}

/** Every page with a title of its own: all pages except the homepage and "not found". */
export async function getPages(): Promise<Page[]> {
	return [ ...Object.values( pages ), ...( await getDocs() ).map( docPage ) ];
}

export function docText( doc: Doc ): DocText {
	return { ...docPage( doc ), group: doc.data.group, text: doc.body ?? '' };
}

/** The documentation in its groups. `current` is the page that is open. */
export async function getDocsMenu( current?: string ): Promise<DocsGroup[]> {
	const docs = await getDocs();
	return [ ...new Set( docs.map( ( doc ) => doc.data.group ) ) ].map( ( name ) => ( {
		name,
		links: docs.filter( ( doc ) => doc.data.group === name ).map( ( doc ) => {
			const { path, title, description } = docPage( doc );
			return { href: path, title, description, current: doc.id === current };
		} ),
	} ) );
}
