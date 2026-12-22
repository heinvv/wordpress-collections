import type { StorybookConfig } from '@storybook/react-vite';

const config: StorybookConfig = {
  stories: ['../src/**/*.mdx', '../src/**/*.stories.@(ts|tsx)'],
  addons: ['@storybook/addon-docs', '@storybook/addon-a11y', '@storybook/addon-vitest'],
  framework: '@storybook/react-vite',
  staticDirs: [{ from: '../public', to: '/' }],
  core: { disableTelemetry: true },
  // Storybook has a React of its own; only the app shares React with add-ons. It has no WordPress either,
  // so texts come from @wordpress/i18n itself, untranslated.
  viteFinal: async (viteConfig) => ({
    ...viteConfig,
    plugins: (await Promise.all((viteConfig.plugins ?? []).flat())).filter((plugin) => !(plugin && 'name' in plugin && ['shared-react', 'wp-i18n'].includes(plugin.name))),
  }),
};

export default config;
