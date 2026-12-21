import { ThemeProvider } from '@mui/material/styles';
import { createContext, useContext, useMemo, useState, type ReactNode } from 'react';
import { makeTheme, modeStorageKey, savedThemeSettings } from '../theme';
import { resolveTheme, type ThemeSettings } from './themes';

interface Appearance {
  /** The theme as saved. */
  saved: ThemeSettings;
  setSaved: (settings: ThemeSettings) => void;
  /** Shows a theme across the whole app before it is saved; null goes back to the saved one. */
  setPreview: (settings: ThemeSettings | null) => void;
}

const AppearanceContext = createContext<Appearance | null>(null);

export const useAppearance = () => {
  const appearance = useContext(AppearanceContext);
  if (!appearance) {
    throw new Error('useAppearance needs AppThemeProvider');
  }
  return appearance;
};

/** The app's theme provider: the saved theme, or the one being tried on the Appearance page. */
export const AppThemeProvider = ({ children }: { children: ReactNode }) => {
  const [saved, setSaved] = useState(savedThemeSettings);
  const [preview, setPreview] = useState<ThemeSettings | null>(null);
  const shown = preview ?? saved;
  const theme = useMemo(() => makeTheme(resolveTheme(shown)), [shown]);
  const appearance = useMemo(() => ({ saved, setSaved, setPreview }), [saved]);
  return (
    <AppearanceContext.Provider value={appearance}>
      <ThemeProvider theme={theme} modeStorageKey={modeStorageKey} colorSchemeStorageKey={`${modeStorageKey}-scheme`} disableTransitionOnChange>
        {children}
      </ThemeProvider>
    </AppearanceContext.Provider>
  );
};
