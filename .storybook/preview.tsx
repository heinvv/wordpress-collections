import '@fontsource-variable/geist';
import '@fontsource/geist-mono/400.css';
import CssBaseline from '@mui/material/CssBaseline';
import { ThemeProvider, useColorScheme } from '@mui/material/styles';
import type { Preview } from '@storybook/react-vite';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { useEffect } from 'react';
import { theme } from '../src/theme';

// What templates/app.php gives the app. Stories never call the server, so these only need to exist.
window.wordPressCollections = {
  root: '/data',
  api: '/wp-json/wordpress-collections/v1',
  nonce: 'storybook',
  nonceUrl: '',
  signOutUrl: '',
  editorCss: '/editor.css',
};

/** Follows the Mode menu in the toolbar, the way the app's own mode menu does. */
const ModeFromToolbar = ({ mode }: { mode: 'light' | 'dark' }) => {
  const { setMode } = useColorScheme();
  useEffect(() => setMode(mode), [mode, setMode]);
  return null;
};

const preview: Preview = {
  globalTypes: {
    mode: {
      description: 'Light or dark mode',
      toolbar: { title: 'Mode', icon: 'mirror', items: [{ value: 'light', title: 'Light' }, { value: 'dark', title: 'Dark' }], dynamicTitle: true },
    },
  },
  initialGlobals: { mode: 'light' },
  decorators: [
    (Story, context) => (
      <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
        <ThemeProvider theme={theme}>
          <CssBaseline />
          <ModeFromToolbar mode={context.globals.mode === 'dark' ? 'dark' : 'light'} />
          <Story />
        </ThemeProvider>
      </QueryClientProvider>
    ),
  ],
  parameters: {
    layout: 'padded',
    controls: { matchers: { color: /(background|color)$/i, date: /Date$/i } },
    // Accessibility problems fail the story tests, so they are fixed rather than ignored.
    a11y: { test: 'error' },
  },
  tags: ['autodocs'],
};

export default preview;
