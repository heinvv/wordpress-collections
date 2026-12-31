import '@fontsource-variable/geist';
import CssBaseline from '@mui/material/CssBaseline';
import { useTheme } from '@mui/material/styles';
import { StrictMode, useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { AppThemeProvider } from '../design/AppTheme';
import type { SignInPageData } from './signInConfig';
import { SignInPage } from './SignInPage';

const isPreviewFrame = window.parent !== window && new URLSearchParams(window.location.search).has('wpcollections_preview');

const usePreviewPageData = (saved: SignInPageData) => {
  const [page, setPage] = useState(saved);
  useEffect(() => {
    if (!isPreviewFrame) {
      return undefined;
    }
    const listen = (event: MessageEvent) => {
      const data = event.data as { type?: string; login?: Partial<SignInPageData['settings']> & { css?: string }; loginImage?: string | null } | null;
      if (event.origin !== window.location.origin || event.source !== window.parent || data?.type !== 'wpcollections-preview' || !data.login) {
        return;
      }
      const { css, ...settings } = data.login;
      setPage((current) => ({ ...current, settings: { ...current.settings, ...settings }, image: data.loginImage ?? null }));
      const style = document.getElementById('wpcollections-sign-in-css');
      if (style && typeof css === 'string') {
        style.textContent = css;
      }
    };
    window.addEventListener('message', listen);
    return () => window.removeEventListener('message', listen);
  }, []);
  return page;
};

const Root = ({ saved }: { saved: SignInPageData }) => {
  const page = usePreviewPageData(saved);
  const theme = useTheme();
  return <SignInPage page={page} fontFamily={theme.typography.fontFamily ?? ''} />;
};

const root = document.getElementById('collections-dashboard-sign-in');
const saved = window.collectionsDashboardSignIn;

if (root && saved) {
  createRoot(root).render(
    <StrictMode>
      <AppThemeProvider>
        <CssBaseline />
        <Root saved={saved} />
      </AppThemeProvider>
    </StrictMode>,
  );
}
