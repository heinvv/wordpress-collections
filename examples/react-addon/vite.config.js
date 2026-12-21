import { defineConfig } from 'vite';

// React comes from the app, so the build leaves it out.
const shared = {
	react: 'wpCollections.React',
	'react/jsx-runtime': 'wpCollections.ReactJSXRuntime',
	'react-dom': 'wpCollections.ReactDOM',
};

export default defineConfig( {
	define: { 'process.env.NODE_ENV': '"production"' },
	build: {
		outDir: 'build',
		lib: { entry: 'src/index.jsx', formats: [ 'iife' ], name: 'collectionsReactAddon', fileName: () => 'index.js' },
		rollupOptions: { external: Object.keys( shared ), output: { globals: shared } },
	},
} );
