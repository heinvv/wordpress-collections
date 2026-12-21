import { storybookTest } from '@storybook/addon-vitest/vitest-plugin';
import react from '@vitejs/plugin-react';
import { playwright } from '@vitest/browser-playwright';
import { defineConfig } from 'vitest/config';

// Every story is also a test: it must render, pass its play function and have no accessibility problems.
export default defineConfig( {
	plugins: [ react(), storybookTest( { configDir: '.storybook' } ) ],
	test: {
		name: 'storybook',
		browser: { enabled: true, headless: true, provider: playwright( {} ), instances: [ { browser: 'chromium' } ] },
	},
} );
