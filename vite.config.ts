import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';
import { sharedReact } from './scripts/shared-react.ts';
import { wpI18n } from './scripts/wp-i18n.ts';

export default defineConfig({
  plugins: [react(), sharedReact(), wpI18n()],
  base: './',
  publicDir: 'public',
  build: {
    outDir: 'build',
    emptyOutDir: true,
    assetsInlineLimit: 0,
    chunkSizeWarningLimit: 1500,
    rollupOptions: {
      // The app, the settings screens in wp-admin (src/admin) and the sign-in page (src/sign-in), which share its theme and parts.
      input: { app: 'src/main.tsx', admin: 'src/admin/main.tsx', 'sign-in': 'src/sign-in/main.tsx' },
      output: {
        entryFileNames: '[name].js',
        // app.js and admin.js get ?ver= from PHP. Chunks are loaded by them, so the hash in the name keeps them fresh.
        chunkFileNames: 'chunks/[name]-[hash].js',
        assetFileNames: (asset) => (asset.names.some((name) => name.endsWith('.css')) ? 'app.css' : 'fonts/[name][extname]'),
        /*
         * Pages load when they are opened (see src/router.tsx). React changes less often than the app, so its
         * DOM renderer gets a chunk of its own that browsers keep between releases. Code that two or more pages use goes into one shared chunk,
         * rather than dozens of small ones. `npm run analyze` shows the result.
         */
        codeSplitting: {
          groups: [
            { name: 'react', test: /node_modules[\\/](react|react-dom|scheduler)[\\/]/, priority: 2 },
            // MUI's icons: with two entries (app and admin), an icon that the shell and one page share would otherwise land in app.js.
            { name: 'shared', test: /node_modules[\\/]@mui[\\/]icons-material[\\/]/, priority: 1 },
            { name: 'shared', minShareCount: 2, priority: 1 },
          ],
        },
      },
    },
  },
});
