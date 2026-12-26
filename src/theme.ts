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


const palette = (values: Record<ColorToken, string>) => ({
  primary: { main: values.primary, dark: values.primaryHover, contrastText: values.primaryText },
  secondary: { main: values.textSecondary },
  error: { main: values.error },
  // The Save button while something is not saved (src/admin/AdminLayout.tsx): the amber of waiting changes, dark enough for text on it.
  warning: { main: values.waitingText, contrastText: values.background },
  text: { primary: values.ink, secondary: values.textSecondary },
  divider: values.line,
  background: { default: values.background, paper: values.background },
  surface: { sidebar: values.sidebar, selected: values.selected, subtle: values.subtle },
  waiting: { main: values.waiting, background: values.waitingBackground, text: values.waitingText },
});

/** Where the chosen mode is kept in the browser. The script in templates/app.php reads it before the app loads. */
export const modeStorageKey = 'collections-dashboard-mode';

/** The app's colour and corner variables, for light and dark. The wp-admin screens print them without the rest of the baseline. */
export const themeVariables = (resolved: ResolvedTheme) => ({
  ':root': { ...colorVariables(resolved.light), ...radiusVariables(resolved.radius) },
  '[data-color-scheme="dark"]': colorVariables(resolved.dark),
  // Doubled selectors: MUI prints its own palette variables after these styles.
  ':root:root, [data-color-scheme][data-color-scheme]': muiColorAliases,
});

/** The MUI theme for one resolved app theme (src/design/themes.ts). */
export const makeTheme = (resolved: ResolvedTheme) => {
  const compact = resolved.density === 'compact';
  const control = compact ? 32 : 36;
  const input = compact ? 34 : 40;
  /**
   * A size in px at the chosen text size, to the half pixel. The sizes below are at text size 16: reading text is
   * 16 px (15 compact), secondary text 15 px (14 compact), and nothing is under 14 px, the smallest size for labels,
   * table headings and code that stays readable without zooming.
   */
  const size = (px: number) => Math.round(px * resolved.textScale * 2) / 2;
  const heading = resolved.headings === 'bold' ? 700 : 600;
  const material = resolved.style === 'material';
  const raised = '0 1px 3px rgba(0, 0, 0, 0.14), 0 1px 2px rgba(0, 0, 0, 0.1)';
  return createTheme({
  cssVariables: { colorSchemeSelector: 'data-color-scheme' },
  colorSchemes: { light: { palette: palette(resolved.light) }, dark: { palette: palette(resolved.dark) } },
  shape: { borderRadius: resolved.radius.control },
  spacing: compact ? 7 : 8,
  typography: {
    fontFamily: resolved.fontFamily,
    fontSize: size(compact ? 15 : 16),
    h1: { fontSize: size(compact ? 26 : 30), fontWeight: resolved.headings === 'bold' ? 700 : 500, letterSpacing: '-0.02em', lineHeight: 1.2 },
    h2: { fontSize: size(compact ? 17 : 18), fontWeight: heading, lineHeight: 1.35 },
    h3: { fontSize: size(compact ? 15 : 16), fontWeight: heading, lineHeight: 1.4 },
    body1: { fontSize: size(compact ? 15 : 16), lineHeight: 1.5 },
    body2: { fontSize: size(compact ? 14 : 15), lineHeight: 1.45 },
    caption: { fontSize: size(14), lineHeight: 1.4 },
    subtitle2: { fontSize: size(16), fontWeight: 500, lineHeight: 1.4 },
    button: material
      ? { fontSize: size(15), fontWeight: 500, textTransform: 'uppercase', letterSpacing: '0.04em' }
      : { fontSize: size(15), fontWeight: 500, textTransform: 'none', letterSpacing: 0 },
    code: { fontFamily: font.code, fontSize: size(14), lineHeight: 1.4 },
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
          // Outlined and text buttons stay ink; only the one main button takes the accent.
          variants: [{ props: { color: 'primary' }, style: { color: color.ink, borderColor: color.lineStrong, '&:hover': { borderColor: color.lineHover, backgroundColor: color.subtle } } }],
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
          // The gap in the outline for a label above it, as wide as that label at 14 px (MuiInputLabel below).
          '& .MuiOutlinedInput-notchedOutline legend': { fontSize: '0.875em' },
        },
        notchedOutline: { borderColor: color.lineStrong },
      },
    },
    // The label sits by the size of the field around the input, so it is small too: else it rests too low in the box.
    MuiTextField: { defaultProps: { size: 'small' } },
    MuiFormControl: { defaultProps: { size: 'small' } },
    MuiSelect: { defaultProps: { size: 'small' } },
    MuiAutocomplete: { defaultProps: { size: 'small' } },
    MuiCheckbox: { defaultProps: { size: 'small' } },
    // A label that moved up onto the outline: 14 px instead of MUI's three quarters (12 px).
    MuiInputLabel: { styleOverrides: { shrink: { '&.MuiInputLabel-outlined': { transform: 'translate(14px, -9px) scale(0.875)', maxWidth: 'calc(114% - 32px)' } } } },
    MuiTableCell: {
      styleOverrides: {
        root: { borderColor: color.line, padding: compact ? '6px 10px' : '8px 12px' },
        head: { fontSize: size(14), fontWeight: 500, color: color.textSecondary, backgroundColor: color.subtle, whiteSpace: 'nowrap', lineHeight: 1.4 },
      },
    },
    // Material: cards and panels are raised instead of outlined.
    ...(material ? { MuiPaper: { styleOverrides: { outlined: { borderColor: 'transparent', boxShadow: raised } } } } : {}),
    MuiDialog: { styleOverrides: { paper: { borderRadius: resolved.radius.dialog } } },
    MuiDialogTitle: { styleOverrides: { root: { fontSize: size(20), fontWeight: heading, letterSpacing: '-0.01em' } } },
    MuiDialogActions: { styleOverrides: { root: { padding: '12px 24px 24px' } } },
    MuiAlert: { styleOverrides: { root: { fontSize: size(16) } } },
    MuiTooltip: { styleOverrides: { tooltip: { fontSize: size(14), backgroundColor: color.ink } } },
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

/** The saved theme, from templates/app.php; the default theme where there is none (tests, Storybook). */
export const savedThemeSettings = () => cleanThemeSettings(typeof window === 'undefined' ? undefined : window.collectionsDashboardTheme);

export const theme = makeTheme(resolveTheme(defaultThemeSettings));
