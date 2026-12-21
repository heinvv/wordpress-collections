/** Colours in light mode. Styles use `color` below, which follows the chosen mode. */
export const lightColor = {
  ink: '#18181b',
  inkHover: '#333338',
  inkSoft: '#3f3f46',
  muted: '#52525b',
  textSecondary: '#5b5b64',
  dot: '#a1a1aa',
  dashed: '#8f8f99',
  lineHover: '#b5b5bd',
  lineStrong: '#d6d6db',
  lineFrame: '#e0e0e4',
  line: '#e6e6e9',
  lineSoft: '#ededf0',
  hover: '#efeff1',
  selected: '#e9e9ec',
  sidebar: '#f6f6f7',
  subtle: '#fafafa',
  background: '#ffffff',
  error: '#b3261e',
  waiting: '#d97706',
  waitingText: '#8a4b08',
  waitingBackground: '#fdf0d5',
  primary: '#18181b',
  primaryHover: '#333338',
  primaryText: '#ffffff',
} as const;

export type ColorToken = keyof typeof lightColor;

/** The same colours in dark mode: near-black surfaces, light ink, a brighter amber. */
export const darkColor: Record<ColorToken, string> = {
  ink: '#ececee',
  inkHover: '#d4d4d8',
  inkSoft: '#d4d4d8',
  muted: '#a8a8b0',
  textSecondary: '#a1a1aa',
  dot: '#71717a',
  dashed: '#7a7a84',
  lineHover: '#7a7a84',
  lineStrong: '#62626c',
  lineFrame: '#2e2e33',
  line: '#2a2a2f',
  lineSoft: '#232327',
  hover: '#232327',
  selected: '#2a2a2f',
  sidebar: '#18181b',
  subtle: '#18181b',
  background: '#111113',
  error: '#f2857c',
  waiting: '#f59e0b',
  waitingText: '#fbc46a',
  waitingBackground: '#3a2606',
  primary: '#ececee',
  primaryHover: '#d4d4d8',
  primaryText: '#111113',
};

const variableName = (token: string) => `--wpc-${token.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}`;

/** The colours of one mode as CSS custom properties, such as `--wpc-line-strong`. */
export const colorVariables = (values: Record<ColorToken, string>) =>
  Object.fromEntries(Object.entries(values).map(([token, value]) => [variableName(token), value]));

/** Colours for styles. Each is a CSS variable, so it changes with light and dark mode. */
export const color = Object.fromEntries(Object.keys(lightColor).map((token) => [token, `var(${variableName(token)})`])) as Record<ColorToken, string>;

/**
 * MUI's own palette variables, pointed at ours, so CSS that sets a `--wpc-*` colour (custom CSS,
 * an add-on stylesheet) also reaches MUI components. MUI writes them from hex values first.
 */
export const muiColorAliases = {
  '--mui-palette-primary-main': color.primary,
  '--mui-palette-primary-dark': color.primaryHover,
  '--mui-palette-primary-contrastText': color.primaryText,
  '--mui-palette-error-main': color.error,
  '--mui-palette-text-primary': color.ink,
  '--mui-palette-text-secondary': color.textSecondary,
  '--mui-palette-divider': color.line,
  '--mui-palette-background-default': color.background,
  '--mui-palette-background-paper': color.background,
  '--mui-palette-surface-sidebar': color.sidebar,
  '--mui-palette-surface-selected': color.selected,
  '--mui-palette-surface-subtle': color.subtle,
  '--mui-palette-waiting-main': color.waiting,
  '--mui-palette-waiting-background': color.waitingBackground,
  '--mui-palette-waiting-text': color.waitingText,
};

export const font = {
  text: '"Geist Variable", Inter, system-ui, sans-serif',
  code: '"Geist Mono", ui-monospace, monospace',
} as const;

/** Corner radius in pixels, as the default theme has them. A theme can change them (src/design/themes.ts). */
export const radiusDefaults = {
  tag: 4,
  item: 6,
  control: 7,
  panel: 10,
  dialog: 12,
} as const;

export type RadiusToken = keyof typeof radiusDefaults;

const radiusVariableName = (token: string) => `--wpc-radius-${token}`;

/** The radius of one theme as CSS custom properties, such as `--wpc-radius-control`. */
export const radiusVariables = (values: Record<RadiusToken, number>) =>
  Object.fromEntries(Object.entries(values).map(([token, value]) => [radiusVariableName(token), `${value}px`]));

/** Corner radius for styles. Each is a CSS variable, so it follows the chosen theme. */
export const radius = Object.fromEntries(Object.keys(radiusDefaults).map((token) => [token, `var(${radiusVariableName(token)})`])) as Record<RadiusToken, string>;

export const size = {
  control: 36,
  input: 40,
  touch: 44,
  header: 65,
  sidebar: 252,
  form: 720,
} as const;

export const shadow = {
  floating: '0 1px 3px rgb(0 0 0 / 0.25)',
} as const;
