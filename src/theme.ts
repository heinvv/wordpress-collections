import { createTheme } from '@mui/material/styles';
import type { CSSProperties } from 'react';
import { color, font, radius } from './design/tokens';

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


export const theme = createTheme({
  palette: {
    primary: { main: color.ink },
    secondary: { main: color.muted },
    error: { main: color.error },
    text: { primary: color.ink, secondary: color.textSecondary },
    divider: color.line,
    background: { default: color.background, paper: color.background },
    surface: { sidebar: color.sidebar, selected: color.selected, subtle: color.subtle },
    waiting: { main: color.waiting, background: color.waitingBackground, text: color.waitingText },
  },
  shape: { borderRadius: radius.control },
  typography: {
    fontFamily: font.text,
    fontSize: 14,
    h1: { fontSize: 24, fontWeight: 600, letterSpacing: '-0.02em', lineHeight: 1.25 },
    h2: { fontSize: 16, fontWeight: 600, lineHeight: 1.35 },
    h3: { fontSize: 14, fontWeight: 600, lineHeight: 1.4 },
    body1: { fontSize: 14, lineHeight: 1.5 },
    body2: { fontSize: 13, lineHeight: 1.45 },
    caption: { fontSize: 12, lineHeight: 1.4 },
    subtitle2: { fontSize: 14, fontWeight: 500, lineHeight: 1.4 },
    button: { fontSize: 14, fontWeight: 500, textTransform: 'none', letterSpacing: 0 },
    code: { fontFamily: font.code, fontSize: 12, lineHeight: 1.4 },
  },
  components: {
    MuiCssBaseline: {
      styleOverrides: {
        ':focus-visible': { outline: `2px solid ${color.ink}`, outlineOffset: 1 },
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
          variants: [{ props: { color: 'primary' }, style: { borderColor: color.lineStrong, '&:hover': { borderColor: color.lineHover, backgroundColor: color.subtle } } }],
        },
      },
    },
    MuiIconButton: { styleOverrides: { root: { borderRadius: 7, variants: [{ props: { color: 'default' }, style: { color: color.muted } }], '@media (pointer: coarse)': { minWidth: 44, minHeight: 44 } } } },
    MuiOutlinedInput: {
      defaultProps: { size: 'small' },
      styleOverrides: {
        root: {
          backgroundColor: color.background,
          minHeight: 40,
          '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderWidth: 1.5 },
          '@media (pointer: coarse)': { fontSize: 16 },
        },
        notchedOutline: { borderColor: color.lineStrong },
      },
    },
    MuiSelect: { defaultProps: { size: 'small' } },
    MuiAutocomplete: { defaultProps: { size: 'small' } },
    MuiCheckbox: { defaultProps: { size: 'small' } },
    MuiTableCell: {
      styleOverrides: {
        root: { borderColor: color.lineSoft, padding: '9px 12px' },
        head: { fontSize: 12, fontWeight: 500, color: color.muted, backgroundColor: color.subtle, whiteSpace: 'nowrap', lineHeight: 1.4 },
      },
    },
    MuiDialog: { styleOverrides: { paper: { borderRadius: radius.dialog } } },
    MuiDialogTitle: { styleOverrides: { root: { fontSize: 18, fontWeight: 600, letterSpacing: '-0.01em' } } },
    MuiDialogActions: { styleOverrides: { root: { padding: '12px 24px 20px' } } },
    MuiAlert: { styleOverrides: { root: { fontSize: 14 } } },
    MuiTooltip: { styleOverrides: { tooltip: { fontSize: 12, backgroundColor: color.ink } } },
    MuiToggleButton: {
      styleOverrides: {
        root: {
          textTransform: 'none',
          minHeight: 40,
          paddingBlock: 6,
          paddingInline: 14,
          color: color.ink,
          borderColor: color.lineStrong,
          '&.Mui-selected': { backgroundColor: color.ink, color: color.background, '&:hover': { backgroundColor: color.inkHover } },
        },
      },
    },
  },
});
