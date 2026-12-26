import { __ } from '@wordpress/i18n';
import { darkColor, font, lightColor, radiusDefaults, type ColorToken, type RadiusToken } from './tokens';

/**
 * Themes change how the app looks: colours, corners, density, font and one accent colour.
 * The saved choice comes from PHP (Settings::theme(), filter `wpcollections_theme`); the
 * Appearance page edits it. See docs/THEMES.md.
 */

declare global {
  interface Window {
    /** The saved theme, printed by templates/app.php. */
    collectionsDashboardTheme?: unknown;
  }
}

export type Corners = 'square' | 'default' | 'round';
export type Density = 'comfortable' | 'compact';
export type FontChoice = 'geist' | 'system' | 'humanist' | 'serif' | 'typewriter' | 'roboto';
/** The size of reading text in px; the other sizes follow from it (src/theme.ts). */
export type TextSize = 15 | 16 | 17 | 18;
export type Headings = 'regular' | 'bold';
/** Flat: lines and no shadows. Material: raised cards and menus, and buttons in capitals, as MUI's own look. */
export type SurfaceStyle = 'flat' | 'material';
export type Mode = 'light' | 'dark';

type Palette = Record<ColorToken, string>;

/** Colours someone chose themselves, per mode, on top of the template's. */
export type ColorOverrides = Record<Mode, Partial<Palette>>;

export interface ThemeSettings {
  preset: PresetName;
  corners: Corners;
  density: Density;
  font: FontChoice;
  textSize: TextSize;
  headings: Headings;
  style: SurfaceStyle;
  /** A hex colour for the primary button and selected controls in both modes, or '' for ink. Older setting: a colour in `colors` wins. */
  accent: string;
  colors: ColorOverrides;
}

/** The colours the colour editor shows first; the others follow from them unless set too. */
export const keyColors = ['background', 'sidebar', 'ink', 'textSecondary', 'line', 'primary'] as const satisfies readonly ColorToken[];

export const textSizes: TextSize[] = [15, 16, 17, 18];

export interface Preset {
  label: string;
  description: string;
  light: Partial<Palette>;
  dark: Partial<Palette>;
  /** What choosing the preset also sets; people can change it afterwards. */
  suggests: Pick<ThemeSettings, 'corners' | 'density' | 'font' | 'style' | 'headings'>;
}

const plain = { font: 'geist', style: 'flat', headings: 'regular' } as const;

export const presets = {
  repository: {
    label: __('Repository', 'collections-dashboard'),
    description: __('Neutral greys and quiet lines. The default.', 'collections-dashboard'),
    light: {},
    dark: {},
    suggests: { ...plain, corners: 'default', density: 'comfortable' },
  },
  paper: {
    label: __('Paper', 'collections-dashboard'),
    description: __('Warm, paper-like greys and rounder corners.', 'collections-dashboard'),
    light: {
      ink: '#1c1917', inkHover: '#34302c', inkSoft: '#44403c', textSecondary: '#5f5a55', dot: '#a8a29e', dashed: '#928b85',
      lineHover: '#78736e', lineStrong: '#8f8a84', hover: '#f0ece7',
      selected: '#e9e4de', sidebar: '#f6f3ef', subtle: '#faf8f5', background: '#fffefc',
    },
    dark: {
      ink: '#eeeae5', inkHover: '#d8d2cb', inkSoft: '#d8d2cb', textSecondary: '#a39c94', dot: '#78716b', dashed: '#80786f',
      lineHover: '#837d76', lineStrong: '#6b655e', hover: '#282522',
      selected: '#2f2b27', sidebar: '#1c1a18', subtle: '#1c1a18', background: '#141311',
    },
    suggests: { ...plain, corners: 'round', density: 'comfortable' },
  },
  slate: {
    label: __('Slate', 'collections-dashboard'),
    description: __('Cool blue-greys, a little more technical.', 'collections-dashboard'),
    light: {
      ink: '#0f172a', inkHover: '#1e293b', inkSoft: '#334155', textSecondary: '#526075', dot: '#94a3b8', dashed: '#8492a6',
      lineHover: '#6d7584', lineStrong: '#848d9b', hover: '#eef2f7',
      selected: '#e5ebf2', sidebar: '#f5f7fa', subtle: '#f8fafc', background: '#ffffff',
    },
    dark: {
      ink: '#e8edf4', inkHover: '#cbd5e1', inkSoft: '#cbd5e1', textSecondary: '#94a3b8', dot: '#64748b', dashed: '#6b7a90',
      lineHover: '#727e92', lineStrong: '#58667c', hover: '#1a2434',
      selected: '#1f2a3c', sidebar: '#0f1726', subtle: '#0f1726', background: '#0a101c',
    },
    suggests: { ...plain, corners: 'default', density: 'comfortable' },
  },
  contrast: {
    label: __('Contrast', 'collections-dashboard'),
    description: __('Darker text and lines that stand out, and square corners.', 'collections-dashboard'),
    light: {
      inkSoft: '#27272a', textSecondary: '#3f3f46', dot: '#71717a', dashed: '#71717a',
      lineHover: '#52525b', lineStrong: '#71717a', line: 'rgba(0, 0, 0, 0.24)',
    },
    dark: {
      inkSoft: '#f4f4f5', textSecondary: '#d4d4d8', dot: '#a1a1aa', dashed: '#a1a1aa',
      lineHover: '#d4d4d8', lineStrong: '#a1a1aa', line: 'rgba(255, 255, 255, 0.24)',
    },
    suggests: { ...plain, corners: 'square', density: 'comfortable' },
  },
  compact: {
    label: __('Compact', 'collections-dashboard'),
    description: __('The default colours with smaller controls, so more rows fit.', 'collections-dashboard'),
    light: {},
    dark: {},
    suggests: { ...plain, corners: 'default', density: 'compact' },
  },
  ocean: {
    label: __('Ocean', 'collections-dashboard'),
    description: __('Blue from top to bottom: sky-blue surfaces, deep blue buttons.', 'collections-dashboard'),
    light: {
      ink: '#0b1f3a', inkHover: '#163259', inkSoft: '#1c3a63', textSecondary: '#3c5a80', dot: '#8aa6c8', dashed: '#7392b8',
      lineHover: '#56739a', lineStrong: '#6a86ab', line: 'rgba(11, 59, 117, 0.16)', hover: '#e6effb',
      selected: '#d9e7fa', sidebar: '#e3eefc', subtle: '#f0f6ff', background: '#f8fbff',
      primary: '#1660c7', primaryHover: '#124fa5', primaryText: '#ffffff',
    },
    dark: {
      ink: '#e6f0ff', inkHover: '#c8dcf7', inkSoft: '#c8dcf7', textSecondary: '#9db6d6', dot: '#5a7aa3', dashed: '#5f7fa8',
      lineHover: '#6d8cb4', lineStrong: '#56739a', line: 'rgba(140, 190, 255, 0.16)', hover: '#10243f',
      selected: '#143059', sidebar: '#0b2747', subtle: '#0b1d35', background: '#071425',
      primary: '#5aa2ff', primaryHover: '#7db6ff', primaryText: '#071425',
    },
    suggests: { ...plain, corners: 'round', density: 'comfortable' },
  },
  typewriter: {
    label: __('Typewriter', 'collections-dashboard'),
    description: __('Courier on cream paper, ink-black lines and square corners.', 'collections-dashboard'),
    light: {
      ink: '#1d1a14', inkHover: '#3a342a', inkSoft: '#2e2a22', textSecondary: '#4f4637', dot: '#9b917c', dashed: '#857b66',
      lineHover: '#5c5444', lineStrong: '#6e6553', line: 'rgba(29, 26, 20, 0.3)', hover: '#f1ead6',
      selected: '#ebe2c9', sidebar: '#f3ecd9', subtle: '#f7f1e2', background: '#fbf7ec',
      primary: '#1d1a14', primaryHover: '#3a342a', primaryText: '#fbf7ec',
    },
    dark: {
      ink: '#efe8d6', inkHover: '#d9d0b9', inkSoft: '#d9d0b9', textSecondary: '#bcb29b', dot: '#7d745f', dashed: '#857b66',
      lineHover: '#9b917c', lineStrong: '#837a65', line: 'rgba(239, 232, 214, 0.28)', hover: '#24211a',
      selected: '#2c281f', sidebar: '#1f1c15', subtle: '#1b1913', background: '#17150f',
      primary: '#efe8d6', primaryHover: '#d9d0b9', primaryText: '#17150f',
    },
    suggests: { font: 'typewriter', style: 'flat', headings: 'bold', corners: 'square', density: 'comfortable' },
  },
  material: {
    label: __('Material', 'collections-dashboard'),
    description: __('The MUI look: Roboto, blue, raised cards and buttons in capitals.', 'collections-dashboard'),
    light: {
      ink: '#212121', inkHover: '#424242', inkSoft: '#424242', textSecondary: '#5f5f5f', dot: '#9e9e9e', dashed: '#8a8a8a',
      lineHover: '#616161', lineStrong: '#8a8a8a', line: 'rgba(0, 0, 0, 0.12)', hover: '#eeeeee',
      selected: '#e3f2fd', sidebar: '#ffffff', subtle: '#fafafa', background: '#f5f5f5',
      primary: '#1976d2', primaryHover: '#1565c0', primaryText: '#ffffff',
    },
    dark: {
      ink: '#ffffff', inkHover: '#e0e0e0', inkSoft: '#e0e0e0', textSecondary: '#b0b0b0', dot: '#757575', dashed: '#7d7d7d',
      lineHover: '#9e9e9e', lineStrong: '#7d7d7d', line: 'rgba(255, 255, 255, 0.12)', hover: '#2a2a2a',
      selected: '#1d3047', sidebar: '#1e1e1e', subtle: '#1a1a1a', background: '#121212',
      primary: '#90caf9', primaryHover: '#b3dafb', primaryText: '#0d1b2a',
    },
    suggests: { font: 'roboto', style: 'material', headings: 'regular', corners: 'default', density: 'comfortable' },
  },
} satisfies Record<string, Preset>;

export type PresetName = keyof typeof presets;

export const defaultThemeSettings: ThemeSettings = {
  preset: 'repository',
  corners: 'default',
  density: 'comfortable',
  font: 'geist',
  textSize: 16,
  headings: 'regular',
  style: 'flat',
  accent: '',
  colors: { light: {}, dark: {} },
};

const cornerScales: Record<Corners, Record<RadiusToken, number>> = {
  square: { tag: 2, item: 2, control: 3, panel: 4, dialog: 6 },
  default: radiusDefaults,
  round: { tag: 6, item: 9, control: 10, panel: 14, dialog: 18 },
};

/** Fonts that need no download: Geist comes with the app, the others are on people's computers or fall back to one that is. */
export const fonts: Record<FontChoice, string> = {
  geist: font.text,
  system: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
  humanist: '"Segoe UI", "Helvetica Neue", Helvetica, Arial, sans-serif',
  serif: 'Georgia, Cambria, "Times New Roman", serif',
  typewriter: '"Courier Prime", "Courier New", Courier, monospace',
  roboto: 'Roboto, "Helvetica Neue", Arial, sans-serif',
};

export interface ResolvedTheme {
  light: Palette;
  dark: Palette;
  radius: Record<RadiusToken, number>;
  density: Density;
  fontFamily: string;
  /** Text size against the default 14 px, such as 16 / 14. */
  textScale: number;
  headings: Headings;
  style: SurfaceStyle;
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

/** White or near-black, whichever reads better on this colour. */
const textOn = (background: string) => (contrast('#ffffff', background) >= contrast('#111113', background) ? '#ffffff' : '#111113');

/** A colour as six-digit hex: rgba() lines are laid over the background, as they look. */
export const solid = (value: string, background: string) => {
  const rgba = /^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/i.exec(value);
  if (!rgba) {
    return isHexColor(value) ? value.toLowerCase() : background;
  }
  const color = `#${rgba.slice(1, 4).map((part) => Number(part).toString(16).padStart(2, '0')).join('')}`;
  return mix(background, color, rgba[4] === undefined ? 1 : Number(rgba[4]));
};

/**
 * The accent on one background: moved towards the text colour until it reaches 3:1, so a
 * button stays visible in both modes, with white or near-black text, whichever reads better.
 */
const accentOn = (accent: string, palette: Palette) => {
  let main = accent.toLowerCase();
  for (let step = 1; step <= 10 && contrast(main, palette.background) < 3; step++) {
    main = mix(accent.toLowerCase(), palette.ink, step / 10);
  }
  return { primary: main, primaryHover: mix(main, palette.background, 0.14), primaryText: textOn(main) };
};

const withAccent = (palette: Palette, accent: string): Palette =>
  isHexColor(accent) ? { ...palette, ...accentOn(accent, palette) } : palette;

/** Colours someone set, per mode: known names with a six-digit hex value only. */
const cleanColors = (saved: unknown): ColorOverrides => {
  const modes = (saved ?? {}) as Partial<Record<Mode, unknown>>;
  const clean = (values: unknown): Partial<Palette> =>
    Object.fromEntries(
      Object.entries((values ?? {}) as Record<string, unknown>)
        .filter(([token, value]) => token in lightColor && typeof value === 'string' && isHexColor(value))
        .map(([token, value]) => [token, (value as string).toLowerCase()]),
    );
  return { light: clean(modes.light), dark: clean(modes.dark) };
};

/** Reads what PHP saved; anything unknown falls back to the default. */
export const cleanThemeSettings = (saved: unknown): ThemeSettings => {
  const value = (saved ?? {}) as Partial<Record<keyof ThemeSettings, unknown>>;
  const pick = <T extends string | number>(candidate: unknown, allowed: readonly T[], fallback: T): T =>
    allowed.includes(candidate as T) ? (candidate as T) : fallback;
  return {
    preset: pick(value.preset, Object.keys(presets) as PresetName[], defaultThemeSettings.preset),
    corners: pick(value.corners, ['square', 'default', 'round'] as const, defaultThemeSettings.corners),
    density: pick(value.density, ['comfortable', 'compact'] as const, defaultThemeSettings.density),
    font: pick(value.font, Object.keys(fonts) as FontChoice[], defaultThemeSettings.font),
    textSize: pick(Number(value.textSize), textSizes, defaultThemeSettings.textSize),
    headings: pick(value.headings, ['regular', 'bold'] as const, defaultThemeSettings.headings),
    style: pick(value.style, ['flat', 'material'] as const, defaultThemeSettings.style),
    accent: typeof value.accent === 'string' && isHexColor(value.accent) ? value.accent.toLowerCase() : '',
    colors: cleanColors(value.colors),
  };
};

/**
 * The colours that follow from the key colours, for those someone changed: hover and
 * selected shades from the background, softer ink and lines from the text, and the button's
 * hover and text from the accent. A colour they set themselves always wins.
 */
const withOwnColors = (palette: Palette, own: Partial<Palette>): Palette => {
  const next = { ...palette, ...own };
  const derived: Partial<Palette> = {};
  if (own.background || own.ink) {
    Object.assign(derived, {
      subtle: mix(next.background, next.ink, 0.02),
      hover: mix(next.background, next.ink, 0.06),
      selected: mix(next.background, next.ink, 0.09),
      inkHover: mix(next.ink, next.background, 0.15),
      inkSoft: mix(next.ink, next.background, 0.1),
      lineHover: mix(next.ink, next.background, 0.4),
      lineStrong: mix(next.ink, next.background, 0.45),
      dot: mix(next.ink, next.background, 0.6),
      dashed: mix(next.ink, next.background, 0.5),
    });
  }
  if (own.primary) {
    Object.assign(derived, { primaryHover: mix(own.primary, next.background, 0.14), primaryText: textOn(own.primary) });
  }
  return { ...next, ...derived, ...own };
};

export const resolveTheme = (settings: ThemeSettings): ResolvedTheme => {
  const preset: Preset = presets[settings.preset];
  return {
    light: withOwnColors(withAccent({ ...lightColor, ...preset.light }, settings.accent), settings.colors.light),
    dark: withOwnColors(withAccent({ ...darkColor, ...preset.dark }, settings.accent), settings.colors.dark),
    radius: cornerScales[settings.corners],
    density: settings.density,
    fontFamily: fonts[settings.font],
    textScale: settings.textSize / 16,
    headings: settings.headings,
    style: settings.style,
  };
};

/** Text needs 4.5:1 against what it is on (WCAG AA). */
export const readableContrast = 4.5;

/**
 * How well text reads on or in each key colour, for the colour editor: the text on the
 * background and sidebar, grey text on both, and the button's text on the accent.
 */
export const contrastOf = (palette: Palette): Partial<Record<ColorToken, number>> => {
  const onBackground = contrast(palette.ink, palette.background);
  return {
    background: onBackground,
    ink: Math.min(onBackground, contrast(palette.ink, palette.sidebar)),
    sidebar: contrast(palette.ink, palette.sidebar),
    textSecondary: Math.min(contrast(palette.textSecondary, palette.background), contrast(palette.textSecondary, palette.sidebar)),
    primary: contrast(palette.primaryText, palette.primary),
  };
};

/**
 * Dark mode made from the light colours: the light background's tint, deepened, behind text
 * in the light background's colour, and the accent lightened so it stays visible.
 */
export const darkFromLight = (light: Palette): Partial<Palette> => {
  const background = mix(light.sidebar, '#000000', 0.9);
  const ink = mix(light.background, '#ffffff', 0.5);
  return {
    background,
    sidebar: mix(light.sidebar, '#000000', 0.84),
    ink,
    textSecondary: mix(ink, background, 0.32),
    line: mix(ink, background, 0.84),
    // Lightened, then towards the text until it stands out on the dark background.
    primary: accentOn(mix(solid(light.primary, light.background), '#ffffff', 0.35), { ...light, background, ink }).primary,
  };
};

/**
 * The older accent setting as accent colours per mode, as the colour editor sets them; the
 * same colours, so nothing changes in how the app looks.
 */
export const withoutAccent = (settings: ThemeSettings): ThemeSettings => {
  if (!settings.accent) {
    return settings;
  }
  const resolved = resolveTheme(settings);
  return {
    ...settings,
    accent: '',
    colors: {
      light: { primary: resolved.light.primary, ...settings.colors.light },
      dark: { primary: resolved.dark.primary, ...settings.colors.dark },
    },
  };
};
