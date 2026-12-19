export const color = {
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
  errorText: '#8f1d14',
  errorBackground: '#fdecea',
  waiting: '#d97706',
  waitingText: '#8a4b08',
  waitingBackground: '#fdf0d5',
} as const;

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
