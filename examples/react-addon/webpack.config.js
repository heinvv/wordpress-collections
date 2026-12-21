// The same with webpack: `npx webpack`. You need only one of the two.
// With @wordpress/scripts, use these externals and turn off its own list, which points at
// WordPress's React: `new DependencyExtractionWebpackPlugin( { useDefaults: false } )`.
import path from 'node:path';

export default {
	mode: 'production',
	entry: './src/index.jsx',
	output: { path: path.resolve( 'build' ), filename: 'index.js' },
	// React comes from the app, so the build leaves it out.
	externals: {
		react: [ 'wpCollections', 'React' ],
		'react/jsx-runtime': [ 'wpCollections', 'ReactJSXRuntime' ],
		'react-dom': [ 'wpCollections', 'ReactDOM' ],
	},
	externalsType: 'window',
	module: {
		rules: [ { test: /\.jsx$/, loader: 'esbuild-loader', options: { jsx: 'automatic' } } ],
	},
};
