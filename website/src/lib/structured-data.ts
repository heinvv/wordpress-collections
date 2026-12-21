/** What a page is about, in the words of schema.org, for search engines. */
import { pages, site, type Page } from '../site.ts';
import { address } from './address.ts';

type Data = Record<string, unknown>;

export function organization( base: URL | undefined ): Data {
	return {
		'@type': 'Organization',
		'@id': address( '/#organization', base ),
		name: 'Collections',
		url: address( '/', base ),
		logo: address( '/brand/collections-app-icon-vermilion.png', base ),
		sameAs: [ site.repository ],
	};
}

export function website( base: URL | undefined ): Data {
	return {
		'@type': 'WebSite',
		'@id': address( '/#website', base ),
		name: site.name,
		description: site.tagline,
		url: address( '/', base ),
		inLanguage: 'en',
		publisher: { '@id': address( '/#organization', base ) },
	};
}

export function plugin( base: URL | undefined, version: string ): Data {
	return {
		'@type': 'SoftwareApplication',
		'@id': address( '/#plugin', base ),
		name: site.name,
		description: site.tagline,
		url: address( '/', base ),
		applicationCategory: 'BusinessApplication',
		operatingSystem: 'WordPress',
		softwareVersion: version,
		downloadUrl: site.download,
		license: 'https://www.gnu.org/licenses/gpl-2.0.html',
		offers: { '@type': 'Offer', price: 0, priceCurrency: 'EUR' },
		publisher: { '@id': address( '/#organization', base ) },
	};
}

export function article( page: Page, image: string, base: URL | undefined ): Data[] {
	const trail = [ { path: '/', title: 'Home' }, pages.docs, page ];
	return [
		{
			'@type': 'TechArticle',
			headline: page.title,
			description: page.description,
			url: address( page.path, base ),
			image,
			inLanguage: 'en',
			about: { '@id': address( '/#plugin', base ) },
			isPartOf: { '@id': address( '/#website', base ) },
			publisher: { '@id': address( '/#organization', base ) },
		},
		{
			'@type': 'BreadcrumbList',
			itemListElement: trail.map( ( { path, title }, i ) => ( { '@type': 'ListItem', position: i + 1, name: title, item: address( path, base ) } ) ),
		},
	];
}

/** The text of the script tag. "<" is escaped, so no text can close the tag. */
export function toJson( data: Data[] ): string {
	return JSON.stringify( { '@context': 'https://schema.org', '@graph': data } ).replaceAll( '<', '\\u003c' );
}
