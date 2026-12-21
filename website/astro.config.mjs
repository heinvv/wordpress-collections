import { defineConfig } from 'astro/config';
import react from '@astrojs/react';
import sitemap from '@astrojs/sitemap';

// The domain name is not decided yet. Set SITE_URL when building for the real address,
// so that the sitemap and the links in the page head are complete.
const site = process.env.SITE_URL;

export default defineConfig( {
	site,
	trailingSlash: 'always',
	// The stylesheet is small: inside the page it saves a request.
	build: { inlineStylesheets: 'always' },
	integrations: [ react(), ...( site ? [ sitemap() ] : [] ) ],
	markdown: { shikiConfig: { theme: 'github-light' } },
} );
