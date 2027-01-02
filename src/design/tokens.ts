export const lightColor = {
  ink: '#18181b',
  inkHover: '#333338',
  inkSoft: '#3f3f46',
  textSecondary: '#5b5b64',
  dot: '#a1a1aa',
  dashed: '#8f8f99',
  lineHover: '#76767a',
  lineStrong: '#8e8e92',
  line: 'rgba(0, 0, 0, 0.1)',
  hover: '#efeff1',
  selected: '#e9e9ec',
  sidebar: '#f6f6f7',
  sidebarText: '#18181b',
  sidebarSelected: '#e9e9ec',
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

export const darkColor: Record<ColorToken, string> = {
  ink: '#ececee',
  inkHover: '#d4d4d8',
  inkSoft: '#d4d4d8',
  textSecondary: '#a1a1aa',
  dot: '#71717a',
  dashed: '#7a7a84',
  lineHover: '#7d7d86',
  lineStrong: '#65656f',
  line: 'rgba(255, 255, 255, 0.1)',
  hover: '#232327',
  selected: '#2a2a2f',
  sidebar: '#18181b',
  sidebarText: '#ececee',
  sidebarSelected: '#2a2a2f',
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

export const colorVariables = (values: Record<ColorToken, string>) =>
  Object.fromEntries(Object.entries(values).map(([token, value]) => [variableName(token), value]));

export const color = Object.fromEntries(Object.keys(lightColor).map((token) => [token, `var(${variableName(token)})`])) as Record<ColorToken, string>;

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
  code: 'ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace',
} as const;

export const radiusDefaults = {
  tag: 4,
  item: 6,
  control: 7,
  panel: 10,
  dialog: 12,
} as const;

export type RadiusToken = keyof typeof radiusDefaults;

const radiusVariableName = (token: string) => `--wpc-radius-${token}`;

export const radiusVariables = (values: Record<RadiusToken, number>) =>
  Object.fromEntries(Object.entries(values).map(([token, value]) => [radiusVariableName(token), `${value}px`]));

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
