import '@fontsource-variable/geist';
import '@fontsource/geist-mono/400.css';
import CssBaseline from '@mui/material/CssBaseline';
import { ThemeProvider } from '@mui/material/styles';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { RouterProvider } from 'react-router';
import { ApiError } from './api';
import { MessageProvider } from './components/Messages';
import { startPublicApi } from './extensions';
import { router } from './router';
import { modeStorageKey, theme } from './theme';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: { staleTime: 15000, retry: (failures, error) => failures < 2 && (!(error instanceof ApiError) || error.code === 'offline') },
  },
});

startPublicApi();

createRoot(document.getElementById('wordpress-collections')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <ThemeProvider theme={theme} modeStorageKey={modeStorageKey} colorSchemeStorageKey={`${modeStorageKey}-scheme`} disableTransitionOnChange>
        <CssBaseline />
        <MessageProvider>
          <RouterProvider router={router} />
        </MessageProvider>
      </ThemeProvider>
    </QueryClientProvider>
  </StrictMode>,
);
