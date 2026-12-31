import { defineConfig } from 'astro/config';
import react from '@astrojs/react';
import sitemap from '@astrojs/sitemap';

const siteUrl = process.env.SITE_URL;

export default defineConfig( {
	site: siteUrl,
	trailingSlash: 'always',
	build: { inlineStylesheets: 'always' },
	integrations: [ react(), ...( siteUrl ? [ sitemap() ] : [] ) ],
	markdown: { shikiConfig: { theme: 'github-light' } },
} );
