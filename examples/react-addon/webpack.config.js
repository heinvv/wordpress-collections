import path from 'node:path';

const reactFromTheApp = {
	react: [ 'wpCollections', 'React' ],
	'react/jsx-runtime': [ 'wpCollections', 'ReactJSXRuntime' ],
	'react-dom': [ 'wpCollections', 'ReactDOM' ],
};

export default {
	mode: 'production',
	entry: './src/index.jsx',
	output: { path: path.resolve( 'build' ), filename: 'index.js' },
	externals: reactFromTheApp,
	externalsType: 'window',
	module: {
		rules: [ { test: /\.jsx$/, loader: 'esbuild-loader', options: { jsx: 'automatic' } } ],
	},
};
