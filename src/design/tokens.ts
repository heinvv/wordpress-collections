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
};

const variableName = (token: string) => `--wpc-${token.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}`;

/** The colours of one mode as CSS custom properties, such as `--wpc-line-strong`. */
export const colorVariables = (values: Record<ColorToken, string>) =>
  Object.fromEntries(Object.entries(values).map(([token, value]) => [variableName(token), value]));

/** Colours for styles. Each is a CSS variable, so it changes with light and dark mode. */
export const color = Object.fromEntries(Object.keys(lightColor).map((token) => [token, `var(${variableName(token)})`])) as Record<ColorToken, string>;

export const font = {
  text: '"Geist Variable", Inter, system-ui, sans-serif',
  code: '"Geist Mono", ui-monospace, monospace',
} as const;

export const radius = {
  tag: 4,
  item: 6,
  control: 7,
  panel: 10,
  dialog: 12,
} as const;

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
