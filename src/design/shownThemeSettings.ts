import { createContext, useContext } from 'react';
import { defaultThemeSettings, type ThemeSettings } from './themes';

export const ShownThemeSettings = createContext<ThemeSettings>(defaultThemeSettings);

export const useShownThemeSettings = () => useContext(ShownThemeSettings);
