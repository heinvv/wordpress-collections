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
