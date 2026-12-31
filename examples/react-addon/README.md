# Example: an add-on with React

Shows the number of characters under every short text field in Collections. Copy this folder to start an add-on of your own.

1. Put the folder in `wp-content/plugins/`.
2. Run `npm install`, then `npm run build` (Vite) or `npm run build:webpack`. Keep the one you like and delete the other.
3. Activate "Collections add-on example" in WordPress.

React is not in the built file: it comes from the app. Both build configs list `react`, `react/jsx-runtime` and `react-dom` as externals that point at `window.wpCollections`, and `react-addon.php` enqueues the build with the `collections-dashboard-react` dependency, which puts React on the page before the script runs.

With `@wordpress/scripts`, use the externals of `webpack.config.js` and turn off its own list, which points at WordPress's React: `new DependencyExtractionWebpackPlugin( { useDefaults: false } )`.

See [docs/DEVELOPERS.md](../../docs/DEVELOPERS.md) for everything an add-on can do, and [docs/FIELD-UI.md](../../docs/FIELD-UI.md) for the controls.
