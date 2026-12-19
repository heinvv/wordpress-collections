import '@fontsource-variable/geist';
import '@fontsource/geist-mono/400.css';
import CssBaseline from '@mui/material/CssBaseline';
import { ThemeProvider } from '@mui/material/styles';
import type { Preview } from '@storybook/react-vite';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { theme } from '../src/theme';

// What templates/app.php gives the app. Stories never call the server, so these only need to exist.
window.wordPressCollections = {
  root: '/data',
  api: '/wp-json/wordpress-collections/v1',
  nonce: 'storybook',
  nonceUrl: '',
  signInUrl: '',
  signOutUrl: '',
  editorCss: '/editor.css',
};

const preview: Preview = {
  decorators: [
    (Story) => (
      <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
        <ThemeProvider theme={theme}>
          <CssBaseline />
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
