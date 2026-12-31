import { visualizer } from 'rollup-plugin-visualizer';
import { mergeConfig } from 'vite';
import viteConfig from './vite.config.ts';

export default mergeConfig(viteConfig, {
  plugins: [visualizer({ filename: 'stats.html', gzipSize: true, template: 'treemap' })],
});
