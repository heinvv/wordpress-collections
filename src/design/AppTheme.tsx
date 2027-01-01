import { ThemeProvider } from '@mui/material/styles';
import { useEffect, useMemo, useState, type ReactNode } from 'react';
import { makeTheme, modeStorageKey, savedThemeSettings } from '../theme';
import { ShownThemeSettings } from './shownThemeSettings';
import { cleanThemeSettings, resolveTheme, type ThemeSettings } from './themes';

const customCssId = 'wpcollections-custom-css';

const showCustomCssWhileTried = (css: string) => {
  let element = document.getElementById(customCssId);
  if (!element) {
    element = document.createElement('style');
    element.id = customCssId;
    document.head.appendChild(element);
  }
  element.textContent = css;
};

const isPreviewFrame = typeof window !== 'undefined' && window.parent !== window && new URLSearchParams(window.location.search).has('wpcollections_preview');

const usePreviewFromAppearancePage = (setPreview: (settings: ThemeSettings | null) => void) => {
  useEffect(() => {
    if (!isPreviewFrame) {
      return undefined;
    }
    const listen = (event: MessageEvent) => {
      const data = event.data as { type?: string; theme?: unknown; css?: unknown; mode?: unknown } | null;
      if (event.origin !== window.location.origin || event.source !== window.parent || data?.type !== 'wpcollections-preview') {
        return;
      }
      setPreview(cleanThemeSettings(data.theme));
      if (typeof data.css === 'string') {
        showCustomCssWhileTried(data.css);
      }
      if (data.mode === 'light' || data.mode === 'dark') {
        document.documentElement.setAttribute('data-color-scheme', data.mode);
      }
    };
    window.addEventListener('message', listen);
    window.parent.postMessage({ type: 'wpcollections-preview-ready' }, window.location.origin);
    return () => window.removeEventListener('message', listen);
  }, [setPreview]);
};

export const AppThemeProvider = ({ children }: { children: ReactNode }) => {
  const [saved] = useState(savedThemeSettings);
  const [preview, setPreview] = useState<ThemeSettings | null>(null);
  usePreviewFromAppearancePage(setPreview);
  const shown = preview ?? saved;
  const theme = useMemo(() => makeTheme(resolveTheme(shown)), [shown]);
  return (
    <ThemeProvider theme={theme} modeStorageKey={modeStorageKey} colorSchemeStorageKey={`${modeStorageKey}-scheme`} disableTransitionOnChange>
      <ShownThemeSettings.Provider value={shown}>{children}</ShownThemeSettings.Provider>
    </ThemeProvider>
  );
};
