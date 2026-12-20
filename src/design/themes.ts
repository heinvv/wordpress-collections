import { darkColor, font, lightColor, radiusDefaults, type ColorToken, type RadiusToken } from './tokens';

/**
 * Themes change how the app looks: colours, corners, density, font and one accent colour.
 * The saved choice comes from PHP (Settings::theme(), filter `wpcollections_theme`); the
 * Appearance page edits it. See docs/THEMES.md.
 */

declare global {
  interface Window {
    /** The saved theme, printed by templates/app.php. */
    wordPressCollectionsTheme?: unknown;
  }
}

export type Corners = 'square' | 'default' | 'round';
export type Density = 'comfortable' | 'compact';
export type FontChoice = 'geist' | 'system';

export interface ThemeSettings {
  preset: PresetName;
  corners: Corners;
  density: Density;
  font: FontChoice;
  /** A hex colour for the primary button and selected controls, or '' for ink. */
  accent: string;
}

type Palette = Record<ColorToken, string>;

export interface Preset {
  label: string;
  description: string;
  light: Partial<Palette>;
  dark: Partial<Palette>;
  /** What choosing the preset also sets; people can change it afterwards. */
  suggests: Pick<ThemeSettings, 'corners' | 'density'>;
}

export const presets = {
  repository: {
    label: 'Repository',
    description: 'Neutral greys and quiet lines. The default.',
    light: {},
    dark: {},
    suggests: { corners: 'default', density: 'comfortable' },
  },
  paper: {
    label: 'Paper',
    description: 'Warm, paper-like greys and rounder corners.',
    light: {
      ink: '#1c1917', inkHover: '#34302c', inkSoft: '#44403c', muted: '#57534e', textSecondary: '#5f5a55', dot: '#a8a29e', dashed: '#928b85',
      lineHover: '#b9b1a9', lineStrong: '#d6cfc7', lineFrame: '#e2ddd6', line: '#e7e2dc', lineSoft: '#eeeae5', hover: '#f0ece7',
      selected: '#e9e4de', sidebar: '#f6f3ef', subtle: '#faf8f5', background: '#fffefc',
    },
    dark: {
      ink: '#eeeae5', inkHover: '#d8d2cb', inkSoft: '#d8d2cb', muted: '#aaa39b', textSecondary: '#a39c94', dot: '#78716b', dashed: '#80786f',
      lineHover: '#80786f', lineStrong: '#665f58', lineFrame: '#332f2b', line: '#2f2b27', lineSoft: '#282522', hover: '#282522',
      selected: '#2f2b27', sidebar: '#1c1a18', subtle: '#1c1a18', background: '#141311',
    },
    suggests: { corners: 'round', density: 'comfortable' },
  },
  slate: {
    label: 'Slate',
    description: 'Cool blue-greys, a little more technical.',
    light: {
      ink: '#0f172a', inkHover: '#1e293b', inkSoft: '#334155', muted: '#475569', textSecondary: '#526075', dot: '#94a3b8', dashed: '#8492a6',
      lineHover: '#afbccb', lineStrong: '#cbd5e1', lineFrame: '#d9e0e8', line: '#e2e8f0', lineSoft: '#edf1f5', hover: '#eef2f7',
      selected: '#e5ebf2', sidebar: '#f5f7fa', subtle: '#f8fafc', background: '#ffffff',
    },
    dark: {
      ink: '#e8edf4', inkHover: '#cbd5e1', inkSoft: '#cbd5e1', muted: '#9aa8bb', textSecondary: '#94a3b8', dot: '#64748b', dashed: '#6b7a90',
      lineHover: '#6b7a90', lineStrong: '#526077', lineFrame: '#243044', line: '#1f2a3c', lineSoft: '#1a2434', hover: '#1a2434',
      selected: '#1f2a3c', sidebar: '#0f1726', subtle: '#0f1726', background: '#0a101c',
    },
    suggests: { corners: 'default', density: 'comfortable' },
  },
  contrast: {
    label: 'Contrast',
    description: 'Darker text and lines that stand out, and square corners.',
    light: {
      inkSoft: '#27272a', muted: '#3f3f46', textSecondary: '#3f3f46', dot: '#71717a', dashed: '#71717a',
      lineHover: '#52525b', lineStrong: '#71717a', lineFrame: '#a1a1aa', line: '#c4c4cc', lineSoft: '#d4d4d8',
    },
    dark: {
      inkSoft: '#f4f4f5', muted: '#d4d4d8', textSecondary: '#d4d4d8', dot: '#a1a1aa', dashed: '#a1a1aa',
      lineHover: '#d4d4d8', lineStrong: '#a1a1aa', lineFrame: '#52525b', line: '#46464e', lineSoft: '#3a3a40',
    },
    suggests: { corners: 'square', density: 'comfortable' },
  },
  compact: {
    label: 'Compact',
    description: 'The default colours with smaller controls, so more rows fit.',
    light: {},
    dark: {},
    suggests: { corners: 'default', density: 'compact' },
  },
} satisfies Record<string, Preset>;

export type PresetName = keyof typeof presets;

export const defaultThemeSettings: ThemeSettings = { preset: 'repository', corners: 'default', density: 'comfortable', font: 'geist', accent: '' };

const cornerScales: Record<Corners, Record<RadiusToken, number>> = {
  square: { tag: 2, item: 2, control: 3, panel: 4, dialog: 6 },
  default: radiusDefaults,
  round: { tag: 6, item: 9, control: 10, panel: 14, dialog: 18 },
};

const fonts: Record<FontChoice, string> = {
  geist: font.text,
  system: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
};

export interface ResolvedTheme {
  light: Palette;
  dark: Palette;
  radius: Record<RadiusToken, number>;
  density: Density;
  fontFamily: string;
}

const channels = (hex: string) => [1, 3, 5].map((index) => parseInt(hex.slice(index, index + 2), 16));

const luminance = (hex: string) => {
  const [red, green, blue] = channels(hex).map((value) => {
    const share = value / 255;
    return share <= 0.03928 ? share / 12.92 : ((share + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
};

/** WCAG contrast ratio of two hex colours. */
export const contrast = (first: string, second: string) => {
  const [lighter, darker] = [luminance(first), luminance(second)].sort((a, b) => b - a);
  return (lighter + 0.05) / (darker + 0.05);
};

const mix = (from: string, to: string, share: number) =>
  `#${channels(from)
    .map((value, index) => Math.round(value + (channels(to)[index] - value) * share).toString(16).padStart(2, '0'))
    .join('')}`;

export const isHexColor = (value: string) => /^#[0-9a-f]{6}$/i.test(value);

/**
 * The accent on one background: moved towards the text colour until it reaches 3:1, so a
 * button stays visible in both modes, with white or near-black text, whichever reads better.
 */
const accentOn = (accent: string, palette: Palette) => {
  let main = accent.toLowerCase();
  for (let step = 1; step <= 10 && contrast(main, palette.background) < 3; step++) {
    main = mix(accent.toLowerCase(), palette.ink, step / 10);
  }
  const text = contrast('#ffffff', main) >= contrast('#111113', main) ? '#ffffff' : '#111113';
  return { primary: main, primaryHover: mix(main, palette.background, 0.14), primaryText: text };
};

const withAccent = (palette: Palette, accent: string): Palette =>
  isHexColor(accent) ? { ...palette, ...accentOn(accent, palette) } : palette;

/** Reads what PHP saved; anything unknown falls back to the default. */
export const cleanThemeSettings = (saved: unknown): ThemeSettings => {
  const value = (saved ?? {}) as Partial<Record<keyof ThemeSettings, unknown>>;
  const pick = <T extends string>(candidate: unknown, allowed: readonly T[], fallback: T): T =>
    allowed.includes(candidate as T) ? (candidate as T) : fallback;
  return {
    preset: pick(value.preset, Object.keys(presets) as PresetName[], defaultThemeSettings.preset),
    corners: pick(value.corners, ['square', 'default', 'round'] as const, defaultThemeSettings.corners),
    density: pick(value.density, ['comfortable', 'compact'] as const, defaultThemeSettings.density),
    font: pick(value.font, ['geist', 'system'] as const, defaultThemeSettings.font),
    accent: typeof value.accent === 'string' && isHexColor(value.accent) ? value.accent.toLowerCase() : '',
  };
};

export const resolveTheme = (settings: ThemeSettings): ResolvedTheme => {
  const preset: Preset = presets[settings.preset];
  return {
    light: withAccent({ ...lightColor, ...preset.light }, settings.accent),
    dark: withAccent({ ...darkColor, ...preset.dark }, settings.accent),
    radius: cornerScales[settings.corners],
    density: settings.density,
    fontFamily: fonts[settings.font],
  };
};
