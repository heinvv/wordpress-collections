import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';
import { sharedReact } from './scripts/shared-react.ts';

export default defineConfig({
  plugins: [react(), sharedReact()],
  base: './',
  publicDir: 'public',
  build: {
    outDir: 'build',
    emptyOutDir: true,
    assetsInlineLimit: 0,
    chunkSizeWarningLimit: 1500,
    rollupOptions: {
      input: 'src/main.tsx',
      output: {
        entryFileNames: 'app.js',
        // app.js gets ?ver= from templates/app.php. Chunks are loaded by app.js itself, so the hash in the name keeps them fresh.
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
            { name: 'shared', minShareCount: 2, priority: 1 },
          ],
        },
      },
    },
  },
});
