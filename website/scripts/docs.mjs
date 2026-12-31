const BLOB = 'https://github.com/heinvv/wordpress-collections/blob/main/';

export const DOCS = [
	{ slug: 'install', source: 'docs/INSTALL.md', title: 'Install', order: 1, group: 'Start', description: 'From download to your first change.' },
	{ slug: 'guide', source: 'docs/GUIDE.md', title: 'A tour of the app', order: 2, group: 'Start', description: 'What Collections Dashboard does, one screen at a time.' },
	{ slug: 'collections', source: 'docs/COLLECTIONS.md', title: 'Collections and fields', order: 3, group: 'For administrators', description: 'Which post types become collections, which fields appear, and who can do what.' },
	{ slug: 'themes', source: 'docs/THEMES.md', title: 'Themes', order: 4, group: 'For administrators', description: 'Give the app your own colours, corners, density and font.' },
	{ slug: 'developers', source: 'docs/DEVELOPERS.md', title: 'Developer guide', order: 5, group: 'For developers', description: 'What you can extend, an add-on to copy, a snippet for each task, and every hook.' },
	{ slug: 'field-ui', source: 'docs/FIELD-UI.md', title: 'Changing the form', order: 6, group: 'For developers', description: 'Change the label, place or control of chosen fields, in PHP or JavaScript.' },
	{ slug: 'slots', source: 'docs/SLOTS.md', title: 'Slots', order: 7, group: 'For developers', description: 'Put your own content, such as agency branding, in the app.' },
	{ slug: 'abilities', source: 'docs/ABILITIES.md', title: 'Abilities', order: 8, group: 'For developers', description: 'Let AI assistants and automations manage content, with the same checks as the app.' },
];

const GUIDE_INTRODUCTION = 'What Collections Dashboard does, one screen at a time. Each section has a heading, two sentences and a screenshot from a demo shop.';

const REPOSITORY_ONLY_PARTS = {
	'docs/GUIDE.md': [
		[ GUIDE_INTRODUCTION, '' ],
		[ /\n## Taking the screenshots again\n[\s\S]*$/, '\n' ],
	],
	'docs/SLOTS.md': [
		[ / The dev site [^\n]*/, '' ],
	],
	'docs/DEVELOPERS.md': [
		[ /\n- \*\*The dev site has examples\.\*\*[^\n]*/, '' ],
	],
	'docs/FIELD-UI.md': [
		[ /\n[^\n]*docker\/mu-plugins\/[^\n]*\n/, '\n' ],
	],
};

export function convert( markdown, doc ) {
	let text = markdown.replace( /\r\n/g, '\n' );
	for ( const [ from, to ] of REPOSITORY_ONLY_PARTS[ doc.source ] ?? [] ) {
		const next = text.replace( from, to );
		if ( next === text ) throw new Error( `${ doc.source }: this part has changed, update scripts/docs.mjs: ${ from }` );
		text = next;
	}
	const titleThePageShowsItself = /^# .*\n+/;
	const sectionSignHeading = /^(#{2,6}) § /gm;
	text = text.replace( titleThePageShowsItself, '' );
	text = text.replace( sectionSignHeading, '$1 ' );
	text = text.replace( /\[([^\]]*)\]\(([^)\s]+)\)/g, ( _, label, target ) => `[${ pageTitleInsteadOfFileName( label ) }](${ link( target ) })` );
	const front = { title: doc.title, description: doc.description, order: doc.order, group: doc.group, source: doc.source };
	return `---\n${ Object.entries( front ).map( ( [ key, value ] ) => `${ key }: ${ JSON.stringify( value ) }` ).join( '\n' ) }\n---\n\n${ text.trim() }\n`;
}

function pageTitleInsteadOfFileName( label ) {
	return DOCS.find( ( doc ) => doc.source === `docs/${ label }` )?.title ?? label;
}

function link( target ) {
	if ( /^(https?:|mailto:|#)/.test( target ) ) return target;
	const image = target.match( /^\.\.\/\.wordpress-org\/([\w.-]+)$/ );
	if ( image ) return `../../assets/screenshots/${ image[ 1 ] }`;
	const [ file, hash ] = target.split( '#' );
	const source = file.startsWith( '../' ) ? file.slice( 3 ) : `docs/${ file }`;
	const page = DOCS.find( ( doc ) => doc.source === source );
	return ( page ? `/docs/${ page.slug }/` : BLOB + source ) + ( hash ? `#${ hash }` : '' );
}

export function changelog( readme ) {
	const part = readme.split( /^== Changelog ==$/m )[ 1 ]?.split( /^== .+ ==$/m )[ 0 ];
	if ( ! part ) throw new Error( 'readme.txt has no changelog.' );
	const releases = [];
	for ( const line of part.split( '\n' ) ) {
		const version = line.match( /^= (.+) =$/ );
		const change = line.match( /^\* (.+)$/ );
		if ( version ) releases.push( { version: version[ 1 ], changes: [] } );
		else if ( change ) releases.at( -1 ).changes.push( change[ 1 ] );
	}
	return releases;
}
