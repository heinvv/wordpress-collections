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
      input: { app: 'src/main.tsx', admin: 'src/admin/main.tsx', 'sign-in': 'src/sign-in/main.tsx' },
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: 'chunks/[name]-[hash].js',
        assetFileNames: (asset) => (asset.names.some((name) => name.endsWith('.css')) ? 'app.css' : 'fonts/[name][extname]'),
        codeSplitting: {
          groups: [
            { name: 'react', test: /node_modules[\\/](react|react-dom|scheduler)[\\/]/, priority: 2 },
            { name: 'shared', test: /node_modules[\\/]@mui[\\/]icons-material[\\/]/, priority: 1 },
            { name: 'shared', minShareCount: 2, priority: 1 },
          ],
        },
      },
    },
  },
});
