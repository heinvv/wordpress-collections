/**
 * The settings screens of Collections in wp-admin (includes/AdminScreen.php): Permissions,
 * Setup and Appearance. Same theme and parts as the app; WordPress keeps its menu around them.
 */
import { CacheProvider } from '@emotion/react';
import GlobalStyles from '@mui/material/GlobalStyles';
import ScopedCssBaseline from '@mui/material/ScopedCssBaseline';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { StrictMode, useMemo } from 'react';
import { createRoot } from 'react-dom/client';
import { MessageProvider } from '../components/Messages';
import { AppThemeProvider } from '../design/AppTheme';
import { resolveTheme } from '../design/themes';
import { savedThemeSettings, themeVariables } from '../theme';
import { adminConfig } from './adminApi';
import { AdminScreens } from './AdminScreens';
import { adminStyleCache } from './scopedStyles';

const queryClient = new QueryClient({ defaultOptions: { queries: { staleTime: 15000, retry: 1, refetchOnWindowFocus: false } } });

/** The app's colour variables, without the rest of the app's baseline, which would restyle all of wp-admin. */
const Variables = () => {
  const styles = useMemo(() => themeVariables(resolveTheme(savedThemeSettings())), []);
  return <GlobalStyles styles={styles} />;
};

const root = document.getElementById('wpcollections-admin');

if (root) {
  createRoot(root).render(
    <StrictMode>
      <CacheProvider value={adminStyleCache}>
        <QueryClientProvider client={queryClient}>
          <AppThemeProvider>
            <Variables />
            <ScopedCssBaseline>
              <MessageProvider>
                <AdminScreens screen={adminConfig.screen ?? (root.dataset.screen as never)} />
              </MessageProvider>
            </ScopedCssBaseline>
          </AppThemeProvider>
        </QueryClientProvider>
      </CacheProvider>
    </StrictMode>,
  );
}
