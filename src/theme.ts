import { createTheme } from '@mui/material/styles';
import type { CSSProperties } from 'react';

declare module '@mui/material/styles' {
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

const fontFamily = '"Geist Variable", Inter, system-ui, sans-serif';
const ink = '#18181b';
const lineStrong = '#d6d6db';

export const theme = createTheme({
  palette: {
    primary: { main: ink },
    secondary: { main: '#52525b' },
    error: { main: '#b3261e' },
    text: { primary: ink, secondary: '#5b5b64' },
    divider: '#e6e6e9',
    background: { default: '#ffffff', paper: '#ffffff' },
    surface: { sidebar: '#f6f6f7', selected: '#e9e9ec', subtle: '#fafafa' },
    waiting: { main: '#d97706', background: '#fdf0d5', text: '#8a4b08' },
  },
  shape: { borderRadius: 7 },
  typography: {
    fontFamily,
    fontSize: 14,
    h1: { fontSize: 24, fontWeight: 600, letterSpacing: '-0.02em', lineHeight: 1.25 },
    h2: { fontSize: 16, fontWeight: 600, lineHeight: 1.35 },
    h3: { fontSize: 14, fontWeight: 600, lineHeight: 1.4 },
    body1: { fontSize: 14, lineHeight: 1.5 },
    body2: { fontSize: 13, lineHeight: 1.45 },
    caption: { fontSize: 12, lineHeight: 1.4 },
    subtitle2: { fontSize: 14, fontWeight: 500, lineHeight: 1.4 },
    button: { fontSize: 14, fontWeight: 500, textTransform: 'none', letterSpacing: 0 },
    code: { fontFamily: '"Geist Mono", ui-monospace, monospace', fontSize: 12, lineHeight: 1.4 },
  },
  components: {
    MuiCssBaseline: {
      styleOverrides: {
        ':focus-visible': { outline: `2px solid ${ink}`, outlineOffset: 1 },
        a: { color: 'inherit' },
      },
    },
    MuiTypography: { defaultProps: { variantMapping: { code: 'span' } } },
    MuiButtonBase: { defaultProps: { disableRipple: true } },
    MuiButton: {
      defaultProps: { variant: 'outlined', disableElevation: true },
      styleOverrides: {
        root: { minHeight: 36, paddingInline: 13, whiteSpace: 'nowrap', '@media (pointer: coarse)': { minHeight: 44 } },
        outlined: {
          variants: [{ props: { color: 'primary' }, style: { borderColor: lineStrong, '&:hover': { borderColor: '#b5b5bd', backgroundColor: '#fafafa' } } }],
        },
      },
    },
    MuiIconButton: { styleOverrides: { root: { borderRadius: 7, variants: [{ props: { color: 'default' }, style: { color: '#52525b' } }], '@media (pointer: coarse)': { minWidth: 44, minHeight: 44 } } } },
    MuiOutlinedInput: {
      defaultProps: { size: 'small' },
      styleOverrides: {
        root: {
          backgroundColor: '#ffffff',
          minHeight: 40,
          '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderWidth: 1.5 },
          '@media (pointer: coarse)': { fontSize: 16 },
        },
        notchedOutline: { borderColor: lineStrong },
      },
    },
    MuiSelect: { defaultProps: { size: 'small' } },
    MuiAutocomplete: { defaultProps: { size: 'small' } },
    MuiCheckbox: { defaultProps: { size: 'small' } },
    MuiTableCell: {
      styleOverrides: {
        root: { borderColor: '#ededf0', padding: '9px 12px' },
        head: { fontSize: 12, fontWeight: 500, color: '#52525b', backgroundColor: '#fafafa', whiteSpace: 'nowrap', lineHeight: 1.4 },
      },
    },
    MuiDialog: { styleOverrides: { paper: { borderRadius: 12 } } },
    MuiDialogTitle: { styleOverrides: { root: { fontSize: 18, fontWeight: 600, letterSpacing: '-0.01em' } } },
    MuiDialogActions: { styleOverrides: { root: { padding: '12px 24px 20px' } } },
    MuiAlert: { styleOverrides: { root: { fontSize: 14 } } },
    MuiTooltip: { styleOverrides: { tooltip: { fontSize: 12, backgroundColor: ink } } },
    MuiToggleButton: {
      styleOverrides: {
        root: {
          textTransform: 'none',
          minHeight: 40,
          paddingBlock: 6,
          paddingInline: 14,
          color: ink,
          borderColor: lineStrong,
          '&.Mui-selected': { backgroundColor: ink, color: '#ffffff', '&:hover': { backgroundColor: '#333338' } },
        },
      },
    },
  },
});
