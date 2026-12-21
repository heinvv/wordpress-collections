import { visualizer } from 'rollup-plugin-visualizer';
import { mergeConfig } from 'vite';
import viteConfig from './vite.config.ts';

// `npm run analyze`: the normal build, plus a treemap of what is in each chunk, in stats.html.
export default mergeConfig(viteConfig, {
  plugins: [visualizer({ filename: 'stats.html', gzipSize: true, template: 'treemap' })],
});
