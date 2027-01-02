import { __ } from '@wordpress/i18n';
import { darkColor, font, lightColor, radiusDefaults, type ColorToken, type RadiusToken } from './tokens';

declare global {
  interface Window {
    collectionsDashboardTheme?: unknown;
  }
}

export type Corners = 'square' | 'default' | 'round';
export type Density = 'comfortable' | 'compact';
export type FontChoice = 'geist' | 'system' | 'humanist' | 'serif' | 'typewriter' | 'roboto';
export type TextSize = 15 | 16 | 17 | 18;
export type Headings = 'regular' | 'bold';
export type SurfaceStyle = 'flat' | 'material';
export const layouts = ['sidebar-left', 'sidebar-right', 'top-bar', 'icon-rail'] as const;
export type Layout = (typeof layouts)[number];
export const phoneMenus = ['menu-button', 'tab-bar'] as const;
export type PhoneMenu = (typeof phoneMenus)[number];
export const menuIconChoices = ['shown', 'hidden'] as const;
export type MenuIcons = (typeof menuIconChoices)[number];
export const menuGroupChoices = ['open', 'collapsible'] as const;
export type MenuGroups = (typeof menuGroupChoices)[number];
export const sidebarWidths = ['narrow', 'default', 'wide'] as const;
export type SidebarWidth = (typeof sidebarWidths)[number];
export const headerStyles = ['plain', 'tinted', 'line'] as const;
export type HeaderStyle = (typeof headerStyles)[number];
export const sidebarColourChoices = ['page', 'own'] as const;
export type SidebarColours = (typeof sidebarColourChoices)[number];
export const menuSearchChoices = ['hidden', 'top'] as const;
export type MenuSearch = (typeof menuSearchChoices)[number];
export const sidebarShapes = ['attached', 'floating'] as const;
export type SidebarShape = (typeof sidebarShapes)[number];
export type Mode = 'light' | 'dark';

type Palette = Record<ColorToken, string>;

export type ColorOverrides = Record<Mode, Partial<Palette>>;

export interface ThemeSettings {
  preset: PresetName;
  corners: Corners;
  density: Density;
  font: FontChoice;
  textSize: TextSize;
  headings: Headings;
  style: SurfaceStyle;
  layout: Layout;
  phoneMenu: PhoneMenu;
  menuIcons: MenuIcons;
  menuGroups: MenuGroups;
  sidebarWidth: SidebarWidth;
  header: HeaderStyle;
  sidebarColors: SidebarColours;
  menuSearch: MenuSearch;
  sidebarShape: SidebarShape;
  accent: string;
  colors: ColorOverrides;
}

export const keyColors = ['background', 'sidebar', 'ink', 'textSecondary', 'line', 'primary'] as const satisfies readonly ColorToken[];

export const textSizes: TextSize[] = [15, 16, 17, 18];

export interface Preset {
  label: string;
  description: string;
  light: Partial<Palette>;
  dark: Partial<Palette>;
  suggests: Pick<ThemeSettings, 'corners' | 'density' | 'font' | 'style' | 'headings'>;
  sets?: Partial<Pick<ThemeSettings, 'layout' | 'phoneMenu' | 'menuGroups' | 'header' | 'sidebarColors'>>;
  derivesShades?: boolean;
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
  night: {
    label: __('Night shift', 'collections-dashboard'),
    description: __('A near-black sidebar beside a white page, with electric blue.', 'collections-dashboard'),
    light: { background: '#ffffff', ink: '#16181d', textSecondary: '#5d6370', line: 'rgba(22, 24, 29, 0.12)', sidebar: '#16181d', sidebarText: '#f2f3f5', sidebarSelected: '#2a2e37', primary: '#2f6bff' },
    dark: { background: '#0e1014', ink: '#eceef2', textSecondary: '#9aa1ad', line: 'rgba(255, 255, 255, 0.1)', sidebar: '#07080b', sidebarText: '#eceef2', sidebarSelected: '#1f232b', primary: '#6b95ff' },
    suggests: { ...plain, corners: 'default', density: 'comfortable' },
    sets: { layout: 'sidebar-left', sidebarColors: 'own', menuGroups: 'open' },
    derivesShades: true,
  },
  signal: {
    label: __('Signal', 'collections-dashboard'),
    description: __('Bold violet from top to bottom, round corners and a bar across the top.', 'collections-dashboard'),
    light: { background: '#f7f5ff', ink: '#1d1640', textSecondary: '#5a5478', line: 'rgba(69, 39, 214, 0.14)', sidebar: '#4a2ad8', sidebarText: '#ffffff', sidebarSelected: '#2f1896', primary: '#5b3df5' },
    dark: { background: '#120d2b', ink: '#ece9ff', textSecondary: '#a9a2d6', line: 'rgba(180, 165, 255, 0.16)', sidebar: '#2a1d7a', sidebarText: '#ffffff', sidebarSelected: '#3a2a9e', primary: '#9b87ff' },
    suggests: { font: 'geist', style: 'flat', headings: 'bold', corners: 'round', density: 'comfortable' },
    sets: { layout: 'top-bar', sidebarColors: 'own', menuGroups: 'open' },
    derivesShades: true,
  },
  terracotta: {
    label: __('Terracotta', 'collections-dashboard'),
    description: __('Cream paper, a sand sidebar and clay buttons. Warm and calm.', 'collections-dashboard'),
    light: { background: '#fbf6ef', ink: '#2e221a', textSecondary: '#6e5b4d', line: 'rgba(110, 80, 55, 0.16)', sidebar: '#f1e5d6', primary: '#a64b25' },
    dark: { background: '#1a140f', ink: '#f3e9de', textSecondary: '#bba898', line: 'rgba(243, 233, 222, 0.14)', sidebar: '#14100c', primary: '#e08a5f' },
    suggests: { font: 'humanist', style: 'flat', headings: 'regular', corners: 'round', density: 'comfortable' },
    sets: { layout: 'sidebar-left', sidebarColors: 'page', menuGroups: 'collapsible' },
    derivesShades: true,
  },
  playground: {
    label: __('Playground', 'collections-dashboard'),
    description: __('Mint and raspberry, very round, with the icon rail and a tab bar on phones.', 'collections-dashboard'),
    light: { background: '#fbfffd', ink: '#13261e', textSecondary: '#4d6358', line: 'rgba(19, 38, 30, 0.12)', sidebar: '#dff5ea', sidebarText: '#0f3d2b', sidebarSelected: '#f9d3e2', primary: '#c72a66' },
    dark: { background: '#0d1713', ink: '#e6f5ee', textSecondary: '#9cb8ab', line: 'rgba(230, 245, 238, 0.12)', sidebar: '#0f241b', sidebarText: '#e6f5ee', sidebarSelected: '#5a1f38', primary: '#ff7aa8' },
    suggests: { font: 'humanist', style: 'flat', headings: 'bold', corners: 'round', density: 'comfortable' },
    sets: { layout: 'icon-rail', phoneMenu: 'tab-bar', sidebarColors: 'own', menuGroups: 'open' },
    derivesShades: true,
  },
  broadsheet: {
    label: __('Broadsheet', 'collections-dashboard'),
    description: __('Serif headings, black on white, square corners and one newspaper red.', 'collections-dashboard'),
    light: { background: '#ffffff', ink: '#111111', textSecondary: '#555555', line: 'rgba(17, 17, 17, 0.28)', sidebar: '#ffffff', primary: '#c8102e' },
    dark: { background: '#121212', ink: '#f2f2f2', textSecondary: '#b3b3b3', line: 'rgba(242, 242, 242, 0.28)', sidebar: '#121212', primary: '#ff5a6e' },
    suggests: { font: 'serif', style: 'flat', headings: 'bold', corners: 'square', density: 'comfortable' },
    sets: { layout: 'top-bar', sidebarColors: 'page', header: 'line', menuGroups: 'open' },
    derivesShades: true,
  },
  ledger: {
    label: __('Ledger', 'collections-dashboard'),
    description: __('Small type, tight rows, square corners and the icon rail: as many entries as fit.', 'collections-dashboard'),
    light: { background: '#fafaf9', ink: '#1f1f1d', textSecondary: '#5c5c57', line: 'rgba(31, 31, 29, 0.12)', sidebar: '#f0f0ee', primary: '#0f7b4f' },
    dark: { background: '#121211', ink: '#ececea', textSecondary: '#a3a39e', line: 'rgba(236, 236, 234, 0.12)', sidebar: '#1a1a18', primary: '#4fc08d' },
    suggests: { font: 'system', style: 'flat', headings: 'regular', corners: 'square', density: 'compact' },
    sets: { layout: 'icon-rail', sidebarColors: 'page', menuGroups: 'collapsible' },
    derivesShades: true,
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
  layout: 'sidebar-left',
  phoneMenu: 'menu-button',
  menuIcons: 'shown',
  menuGroups: 'open',
  sidebarWidth: 'default',
  header: 'plain',
  sidebarColors: 'page',
  menuSearch: 'hidden',
  sidebarShape: 'attached',
  accent: '',
  colors: { light: {}, dark: {} },
};

const cornerScales: Record<Corners, Record<RadiusToken, number>> = {
  square: { tag: 2, item: 2, control: 3, panel: 4, dialog: 6 },
  default: radiusDefaults,
  round: { tag: 6, item: 9, control: 10, panel: 14, dialog: 18 },
};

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

export const contrast = (first: string, second: string) => {
  const [lighter, darker] = [luminance(first), luminance(second)].sort((a, b) => b - a);
  return (lighter + 0.05) / (darker + 0.05);
};

const mix = (from: string, to: string, share: number) =>
  `#${channels(from)
    .map((value, index) => Math.round(value + (channels(to)[index] - value) * share).toString(16).padStart(2, '0'))
    .join('')}`;

export const isHexColor = (value: string) => /^#[0-9a-f]{6}$/i.test(value);

const whiteOrNearBlackTextOn = (background: string) => (contrast('#ffffff', background) >= contrast('#111113', background) ? '#ffffff' : '#111113');

export const solid = (value: string, background: string) => {
  const rgba = /^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/i.exec(value);
  if (!rgba) {
    return isHexColor(value) ? value.toLowerCase() : background;
  }
  const color = `#${rgba.slice(1, 4).map((part) => Number(part).toString(16).padStart(2, '0')).join('')}`;
  return mix(background, color, rgba[4] === undefined ? 1 : Number(rgba[4]));
};

const withAccentContrast = (accent: string, palette: Palette) => {
  let main = accent.toLowerCase();
  for (let step = 1; step <= 10 && contrast(main, palette.background) < 3; step++) {
    main = mix(accent.toLowerCase(), palette.ink, step / 10);
  }
  return { primary: main, primaryHover: mix(main, palette.background, 0.14), primaryText: whiteOrNearBlackTextOn(main) };
};

const withAccent = (palette: Palette, accent: string): Palette =>
  isHexColor(accent) ? { ...palette, ...withAccentContrast(accent, palette) } : palette;

const cleanOwnColorsPerMode = (saved: unknown): ColorOverrides => {
  const modes = (saved ?? {}) as Partial<Record<Mode, unknown>>;
  const clean = (values: unknown): Partial<Palette> =>
    Object.fromEntries(
      Object.entries((values ?? {}) as Record<string, unknown>)
        .filter(([token, value]) => token in lightColor && typeof value === 'string' && isHexColor(value))
        .map(([token, value]) => [token, (value as string).toLowerCase()]),
    );
  return { light: clean(modes.light), dark: clean(modes.dark) };
};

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
    layout: pick(value.layout, layouts, defaultThemeSettings.layout),
    phoneMenu: pick(value.phoneMenu, phoneMenus, defaultThemeSettings.phoneMenu),
    menuIcons: pick(value.menuIcons, menuIconChoices, defaultThemeSettings.menuIcons),
    menuGroups: pick(value.menuGroups, menuGroupChoices, defaultThemeSettings.menuGroups),
    sidebarWidth: pick(value.sidebarWidth, sidebarWidths, defaultThemeSettings.sidebarWidth),
    header: pick(value.header, headerStyles, defaultThemeSettings.header),
    sidebarColors: pick(value.sidebarColors, sidebarColourChoices, defaultThemeSettings.sidebarColors),
    menuSearch: pick(value.menuSearch, menuSearchChoices, defaultThemeSettings.menuSearch),
    sidebarShape: pick(value.sidebarShape, sidebarShapes, defaultThemeSettings.sidebarShape),
    accent: typeof value.accent === 'string' && isHexColor(value.accent) ? value.accent.toLowerCase() : '',
    colors: cleanOwnColorsPerMode(value.colors),
  };
};

const withDerivedColors = (palette: Palette, own: Partial<Palette>): Palette => {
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
    Object.assign(derived, { primaryHover: mix(own.primary, next.background, 0.14), primaryText: whiteOrNearBlackTextOn(own.primary) });
  }
  return { ...next, ...derived, ...own };
};

const withSidebarFollowingThePage = (palette: Palette, given: Partial<Palette>): Palette => ({
  ...palette,
  sidebarText: given.sidebarText ?? palette.ink,
  sidebarSelected: given.sidebarSelected ?? palette.selected,
});

export const resolveTheme = (settings: ThemeSettings): ResolvedTheme => {
  const preset: Preset = presets[settings.preset];
  const presetPalette = (base: Palette, presetColours: Partial<Palette>) => (preset.derivesShades ? withDerivedColors(base, presetColours) : { ...base, ...presetColours });
  const paletteOf = (base: Palette, presetColours: Partial<Palette>, own: Partial<Palette>) =>
    withSidebarFollowingThePage(withDerivedColors(withAccent(presetPalette(base, presetColours), settings.accent), own), { ...presetColours, ...own });
  return {
    light: paletteOf(lightColor, preset.light, settings.colors.light),
    dark: paletteOf(darkColor, preset.dark, settings.colors.dark),
    radius: cornerScales[settings.corners],
    density: settings.density,
    fontFamily: fonts[settings.font],
    textScale: settings.textSize / 16,
    headings: settings.headings,
    style: settings.style,
  };
};

export const readableContrast = 4.5;

export const contrastOf = (palette: Palette): Partial<Record<ColorToken, number>> => {
  const onBackground = contrast(palette.ink, palette.background);
  return {
    background: onBackground,
    ink: Math.min(onBackground, contrast(palette.ink, palette.sidebar)),
    sidebar: contrast(palette.ink, palette.sidebar),
    textSecondary: Math.min(contrast(palette.textSecondary, palette.background), contrast(palette.textSecondary, palette.sidebar)),
    primary: contrast(palette.primaryText, palette.primary),
    sidebarText: contrast(palette.sidebarText, palette.sidebar),
  };
};

export const darkFromLight = (light: Palette): Partial<Palette> => {
  const background = mix(light.sidebar, '#000000', 0.9);
  const ink = mix(light.background, '#ffffff', 0.5);
  return {
    background,
    sidebar: mix(light.sidebar, '#000000', 0.84),
    ink,
    textSecondary: mix(ink, background, 0.32),
    line: mix(ink, background, 0.84),
    primary: withAccentContrast(mix(solid(light.primary, light.background), '#ffffff', 0.35), { ...light, background, ink }).primary,
  };
};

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
