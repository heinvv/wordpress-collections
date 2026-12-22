import { ThemeProvider } from '@mui/material/styles';
import { useEffect, useMemo, useState, type ReactNode } from 'react';
import { makeTheme, modeStorageKey, savedThemeSettings } from '../theme';
import { cleanThemeSettings, resolveTheme, type ThemeSettings } from './themes';

const customCssId = 'wpcollections-custom-css';

/** Shows custom CSS on the page while it is tried; the saved CSS comes from PHP on the next load. */
const showCss = (css: string) => {
  let element = document.getElementById(customCssId);
  if (!element) {
    element = document.createElement('style');
    element.id = customCssId;
    document.head.appendChild(element);
  }
  element.textContent = css;
};

// Read once when the app loads: the router drops the query argument when it moves on to a collection.
const isPreviewFrame = typeof window !== 'undefined' && window.parent !== window && new URLSearchParams(window.location.search).has('wpcollections_preview');

/**
 * Collections → Appearance in wp-admin shows the app in a frame, opened with
 * ?wpcollections_preview, and sends it the theme and CSS being chosen, and the mode whose colours are being changed. Only that page, on the
 * same site, can do so; it changes nothing but what this one frame shows.
 */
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
        showCss(data.css);
      }
      // Only on the page, not saved: the frame shares the app's stored mode.
      if (data.mode === 'light' || data.mode === 'dark') {
        document.documentElement.setAttribute('data-color-scheme', data.mode);
      }
    };
    window.addEventListener('message', listen);
    window.parent.postMessage({ type: 'wpcollections-preview-ready' }, window.location.origin);
    return () => window.removeEventListener('message', listen);
  }, [setPreview]);
};

/** The app's theme provider: the saved theme, or the one being tried on the Appearance page in wp-admin. */
export const AppThemeProvider = ({ children }: { children: ReactNode }) => {
  const [saved] = useState(savedThemeSettings);
  const [preview, setPreview] = useState<ThemeSettings | null>(null);
  usePreviewFromAppearancePage(setPreview);
  const shown = preview ?? saved;
  const theme = useMemo(() => makeTheme(resolveTheme(shown)), [shown]);
  return (
    <ThemeProvider theme={theme} modeStorageKey={modeStorageKey} colorSchemeStorageKey={`${modeStorageKey}-scheme`} disableTransitionOnChange>
      {children}
    </ThemeProvider>
  );
};
