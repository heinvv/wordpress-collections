import { createTheme } from '@mui/material/styles';
import type { CSSProperties } from 'react';
import { cleanThemeSettings, defaultThemeSettings, resolveTheme, type ResolvedTheme } from './design/themes';
import { color, colorVariables, font, muiColorAliases, radiusVariables, type ColorToken } from './design/tokens';

declare module '@mui/material/styles' {
  interface CssThemeVariables {
    enabled: true;
  }
  interface TypographyVariants {
    code: CSSProperties;
  }
  interface TypographyVariantsOptions {
    code?: CSSProperties;
  }
  interface Palette {
    surface: { sidebar: string; selected: string; subtle: string };
    waiting: { main: string; background: string; text: string };
  }
  interface PaletteOptions {
    surface: { sidebar: string; selected: string; subtle: string };
    waiting: { main: string; background: string; text: string };
  }
}

declare module '@mui/material/Typography' {
  interface TypographyPropsVariantOverrides {
    code: true;
  }
}

const palette = (values: Record<ColorToken, string>) => {
  const unsavedButtonColor = { main: values.waitingText, contrastText: values.background };
  return {
    primary: { main: values.primary, dark: values.primaryHover, contrastText: values.primaryText },
    secondary: { main: values.textSecondary },
    error: { main: values.error },
    warning: unsavedButtonColor,
    text: { primary: values.ink, secondary: values.textSecondary },
    divider: values.line,
    background: { default: values.background, paper: values.background },
    surface: { sidebar: values.sidebar, selected: values.selected, subtle: values.subtle },
    waiting: { main: values.waiting, background: values.waitingBackground, text: values.waitingText },
  };
};

export const modeStorageKey = 'collections-dashboard-mode';

const doubledRootSelectors = ':root:root, [data-color-scheme][data-color-scheme]';

export const themeVariables = (resolved: ResolvedTheme) => ({
  ':root': { ...colorVariables(resolved.light), ...radiusVariables(resolved.radius) },
  '[data-color-scheme="dark"]': colorVariables(resolved.dark),
  [doubledRootSelectors]: muiColorAliases,
});

export const makeTheme = (resolved: ResolvedTheme) => {
  const compact = resolved.density === 'compact';
  const control = compact ? 32 : 36;
  const input = compact ? 34 : 40;
  const scaledPx = (px: number) => Math.round(px * resolved.textScale * 2) / 2;
  const heading = resolved.headings === 'bold' ? 700 : 600;
  const material = resolved.style === 'material';
  const raised = '0 1px 3px rgba(0, 0, 0, 0.14), 0 1px 2px rgba(0, 0, 0, 0.1)';
  const inkOutlinedAndTextButtons = { props: { color: 'primary' as const }, style: { color: color.ink, borderColor: color.lineStrong, '&:hover': { borderColor: color.lineHover, backgroundColor: color.subtle } } };
  const shrunkenLabelScale = 0.875;
  const textFieldSize = 'small' as const;
  const raisedMaterialPapers = material ? { MuiPaper: { styleOverrides: { outlined: { borderColor: 'transparent', boxShadow: raised } } } } : {};
  return createTheme({
  cssVariables: { colorSchemeSelector: 'data-color-scheme' },
  colorSchemes: { light: { palette: palette(resolved.light) }, dark: { palette: palette(resolved.dark) } },
  shape: { borderRadius: resolved.radius.control },
  spacing: compact ? 7 : 8,
  typography: {
    fontFamily: resolved.fontFamily,
    fontSize: scaledPx(compact ? 15 : 16),
    h1: { fontSize: scaledPx(compact ? 26 : 30), fontWeight: resolved.headings === 'bold' ? 700 : 500, letterSpacing: '-0.02em', lineHeight: 1.2 },
    h2: { fontSize: scaledPx(compact ? 17 : 18), fontWeight: heading, lineHeight: 1.35 },
    h3: { fontSize: scaledPx(compact ? 15 : 16), fontWeight: heading, lineHeight: 1.4 },
    body1: { fontSize: scaledPx(compact ? 15 : 16), lineHeight: 1.5 },
    body2: { fontSize: scaledPx(compact ? 14 : 15), lineHeight: 1.45 },
    caption: { fontSize: scaledPx(14), lineHeight: 1.4 },
    subtitle2: { fontSize: scaledPx(16), fontWeight: 500, lineHeight: 1.4 },
    button: material
      ? { fontSize: scaledPx(15), fontWeight: 500, textTransform: 'uppercase', letterSpacing: '0.04em' }
      : { fontSize: scaledPx(15), fontWeight: 500, textTransform: 'none', letterSpacing: 0 },
    code: { fontFamily: font.code, fontSize: scaledPx(14), lineHeight: 1.4 },
  },
  components: {
    MuiCssBaseline: {
      styleOverrides: {
        ...themeVariables(resolved),
        ':focus-visible': { outline: `2px solid ${color.ink}`, outlineOffset: 1 },
        a: { color: 'inherit' },
      },
    },
    MuiTypography: { defaultProps: { variantMapping: { code: 'span' } } },
    MuiButtonBase: { defaultProps: { disableRipple: true } },
    MuiButton: {
      defaultProps: { variant: 'outlined', disableElevation: !material },
      styleOverrides: {
        root: { minHeight: control, paddingInline: compact ? 11 : 12, whiteSpace: 'nowrap', '@media (pointer: coarse)': { minHeight: 44 } },
        outlined: {
          variants: [inkOutlinedAndTextButtons],
        },
        text: { variants: [{ props: { color: 'primary' }, style: { color: color.ink } }] },
      },
    },
    MuiIconButton: { styleOverrides: { root: { borderRadius: resolved.radius.control, variants: [{ props: { color: 'default' }, style: { color: color.textSecondary } }], '@media (pointer: coarse)': { minWidth: 44, minHeight: 44 } } } },
    MuiOutlinedInput: {
      defaultProps: { size: 'small' },
      styleOverrides: {
        root: {
          backgroundColor: color.background,
          minHeight: input,
          '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderWidth: 1.5 },
          '@media (pointer: coarse)': { fontSize: 16 },
          '& .MuiOutlinedInput-notchedOutline legend': { fontSize: `${shrunkenLabelScale}em` },
        },
        notchedOutline: { borderColor: color.lineStrong },
      },
    },
    MuiTextField: { defaultProps: { size: textFieldSize } },
    MuiFormControl: { defaultProps: { size: 'small' } },
    MuiSelect: { defaultProps: { size: 'small' } },
    MuiAutocomplete: { defaultProps: { size: 'small' } },
    MuiCheckbox: { defaultProps: { size: 'small' } },
    MuiInputLabel: { styleOverrides: { shrink: { '&.MuiInputLabel-outlined': { transform: `translate(14px, -9px) scale(${shrunkenLabelScale})`, maxWidth: 'calc(114% - 32px)' } } } },
    MuiTableCell: {
      styleOverrides: {
        root: { borderColor: color.line, padding: compact ? '6px 10px' : '8px 12px' },
        head: { fontSize: scaledPx(14), fontWeight: 500, color: color.textSecondary, backgroundColor: color.subtle, whiteSpace: 'nowrap', lineHeight: 1.4 },
      },
    },
    ...raisedMaterialPapers,
    MuiDialog: { styleOverrides: { paper: { borderRadius: resolved.radius.dialog } } },
    MuiDialogTitle: { styleOverrides: { root: { fontSize: scaledPx(20), fontWeight: heading, letterSpacing: '-0.01em' } } },
    MuiDialogActions: { styleOverrides: { root: { padding: '12px 24px 24px' } } },
    MuiAlert: { styleOverrides: { root: { fontSize: scaledPx(16) } } },
    MuiTooltip: { styleOverrides: { tooltip: { fontSize: scaledPx(14), backgroundColor: color.ink } } },
    MuiToggleButton: {
      styleOverrides: {
        root: {
          textTransform: material ? 'uppercase' : 'none',
          minHeight: input,
          paddingBlock: compact ? 4 : 6,
          paddingInline: 12,
          color: color.ink,
          borderColor: color.lineStrong,
          '&.Mui-selected': { backgroundColor: color.primary, color: color.primaryText, '&:hover': { backgroundColor: color.primaryHover } },
        },
      },
    },
  },
});
};

export const savedThemeSettings = () => cleanThemeSettings(typeof window === 'undefined' ? undefined : window.collectionsDashboardTheme);

export const theme = makeTheme(resolveTheme(defaultThemeSettings));
