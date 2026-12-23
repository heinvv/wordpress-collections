/** Everything that may change when the plugin or the website moves. */
const repository = 'https://github.com/heinvv/wordpress-collections';

export const site = {
	name: 'Collections Dashboard',
	tagline: 'A clean, light way to manage your website content.',
	repository,
	issues: `${ repository }/issues`,
	/** Until the plugin is on WordPress.org, the zip is attached to the GitHub release. */
	download: `${ repository }/releases/latest`,
};

/** The title and description of every page that is not documentation. They are used on the page, in search results, in share images and in llms.txt. */
export const pages = {
	docs: { path: '/docs/', title: 'Documentation', description: 'Install Collections Dashboard, set it up and make it your own.' },
	changelog: { path: '/changelog/', title: 'Changelog', description: 'What is new in each version of Collections Dashboard.' },
	brand: { path: '/brand/', title: 'Brand assets', description: 'Download the Collections Dashboard logos, icons and colours.' },
	guidelines: { path: '/brand/guidelines/', title: 'Brand guidelines', description: 'How the Collections brand looks and sounds.' },
	privacy: { path: '/privacy/', title: 'Privacy', description: 'In short: we don’t follow you.' },
};

export interface Page { path: string; title: string; description: string }
