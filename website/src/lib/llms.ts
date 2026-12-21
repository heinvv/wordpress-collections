/** The website as plain Markdown, for AI assistants. See https://llmstxt.org. */
import { pages, site, type Page } from '../site.ts';
import { address } from './address.ts';

export interface DocText extends Page { group: string; text: string }
export interface Release { version: string; changes: string[] }

const about = [
	`# ${ site.name }`,
	'',
	`> ${ site.tagline }`,
	'',
	'Collections Dashboard is a free WordPress plugin, in beta. It gives the owner of a website a dashboard with only the content: pages, posts, products and media, at an address of its own such as `yoursite.com/data`. The WordPress admin stays as it is, for the developer. It finds post types, taxonomies and fields by itself, including those of ACF, Meta Box, Pods and WooCommerce. Changes are saved first and go live when someone publishes them.',
	'',
];

export function llms( docs: DocText[], base: URL | undefined ): string {
	const line = ( { path, title, description }: Page ) => `- [${ title }](${ address( path, base ) }): ${ description }`;
	const groups = [ ...new Set( docs.map( ( doc ) => doc.group ) ) ];
	return [
		...about,
		...groups.flatMap( ( group ) => [ `## ${ group }`, '', ...docs.filter( ( doc ) => doc.group === group ).map( line ), '' ] ),
		'## More',
		'',
		`- [Download](${ site.download }): the latest version, as a zip file.`,
		`- [Source code](${ site.repository }): the plugin and this website, on GitHub.`,
		line( pages.changelog ),
		line( pages.privacy ),
		'',
		'## Optional',
		'',
		`- [Everything in one file](${ address( '/llms-full.txt', base ) }): all documentation and the changelog.`,
		line( pages.brand ),
		line( pages.guidelines ),
		'',
	].join( '\n' );
}

export function llmsFull( docs: DocText[], releases: Release[], base: URL | undefined ): string {
	return [
		...about,
		...docs.flatMap( ( doc ) => [ `## ${ doc.title }`, '', address( doc.path, base ), '', doc.description, '', toPlain( doc.text, base ), '' ] ),
		`## ${ pages.changelog.title }`,
		'',
		...releases.flatMap( ( { version, changes } ) => [ `### ${ version }`, '', ...changes.map( ( change ) => `- ${ change }` ), '' ] ),
	].join( '\n' );
}

/** Headings one level down, full addresses, and screenshots as their description. Code stays as it is. */
export function toPlain( markdown: string, base: URL | undefined ): string {
	return markdown.trim().split( /(^```[\s\S]*?^```$)/m ).map( ( part, i ) => i % 2 ? part : part
		.replace( /^#{2,5} /gm, '#$&' )
		.replace( /!\[([^\]]*)\]\([^)]*\)/g, 'Screenshot: $1' )
		.replace( /\]\((\/[^)]*)\)/g, ( _, path ) => `](${ address( path, base ) })` )
	).join( '' );
}
