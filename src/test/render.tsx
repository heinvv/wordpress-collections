import { ThemeProvider } from '@mui/material/styles';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render, type RenderOptions } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement, ReactNode } from 'react';
import { theme } from '../theme';

const Providers = ({ children }: { children: ReactNode }) => (
  <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
    <ThemeProvider theme={theme}>{children}</ThemeProvider>
  </QueryClientProvider>
);

/** Renders with the app's theme and a fresh query client, and returns a user to click and type with. */
export const renderWithApp = (ui: ReactElement, options?: Omit<RenderOptions, 'wrapper'>) => ({
  user: userEvent.setup(),
  ...render(ui, { wrapper: Providers, ...options }),
});
