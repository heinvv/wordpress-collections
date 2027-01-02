import { describe, expect, it } from 'vitest';
import { cleanThemeSettings, contrast, darkFromLight, defaultThemeSettings, presets, resolveTheme, solid, withoutAccent, type Preset } from './themes';
import { lightColor, radiusDefaults } from './tokens';

describe('cleanThemeSettings', () => {
  it('falls back to the default for anything unknown', () => {
    expect(cleanThemeSettings({ preset: 'neon', corners: 'pointy', density: 1, font: 'Comic Sans', accent: 'red' })).toEqual(defaultThemeSettings);
    expect(cleanThemeSettings(undefined)).toEqual(defaultThemeSettings);
  });

  it('keeps known values and lowercases the accent', () => {
    expect(cleanThemeSettings({ preset: 'paper', corners: 'round', density: 'compact', font: 'system', accent: '#2563EB' })).toEqual({
      ...defaultThemeSettings,
      preset: 'paper',
      corners: 'round',
      density: 'compact',
      font: 'system',
      accent: '#2563eb',
    });
  });

  it('keeps the newer settings and only known colours as hex', () => {
    const cleaned = cleanThemeSettings({
      preset: 'typewriter',
      font: 'typewriter',
      textSize: '16',
      headings: 'bold',
      style: 'material',
      layout: 'top-bar',
      phoneMenu: 'tab-bar',
      menuIcons: 'hidden',
      menuGroups: 'collapsible',
      sidebarWidth: 'wide',
      header: 'tinted',
      sidebarColors: 'own',
      colors: { light: { primary: '#ABCDEF', ink: 'red', unknown: '#000000' }, dark: [], sepia: { ink: '#000000' } },
    });
    expect(cleaned).toMatchObject({ preset: 'typewriter', font: 'typewriter', textSize: 16, headings: 'bold', style: 'material', layout: 'top-bar', phoneMenu: 'tab-bar', menuIcons: 'hidden', menuGroups: 'collapsible', sidebarWidth: 'wide', header: 'tinted', sidebarColors: 'own' });
    expect(cleaned.colors).toEqual({ light: { primary: '#abcdef' }, dark: {} });
    expect(cleanThemeSettings({ textSize: 20 }).textSize).toBe(16);
    expect(cleanThemeSettings({ layout: 'bottom-bar' }).layout).toBe('sidebar-left');
  });
});

describe('colours someone sets', () => {
  it('gives the sidebar the text and selected colour of the page, unless it has its own', () => {
    const paper = resolveTheme({ ...defaultThemeSettings, preset: 'paper' }).light;
    expect([paper.sidebarText, paper.sidebarSelected]).toEqual([paper.ink, paper.selected]);
    const own = resolveTheme({ ...defaultThemeSettings, sidebarColors: 'own', colors: { light: { sidebar: '#16181d', sidebarText: '#f2f3f5' }, dark: {} } }).light;
    expect([own.sidebar, own.sidebarText, own.ink]).toEqual(['#16181d', '#f2f3f5', lightColor.ink]);
  });

  it('win over the template, and the shades around them follow', () => {
    const resolved = resolveTheme({ ...defaultThemeSettings, colors: { light: { background: '#fff8e7', primary: '#0055aa' }, dark: {} } });
    expect(resolved.light.background).toBe('#fff8e7');
    expect(resolved.light.hover).not.toBe(lightColor.hover);
    expect(resolved.light.primary).toBe('#0055aa');
    expect(resolved.light.primaryText).toBe('#ffffff');
    expect(resolved.dark).toEqual(resolveTheme(defaultThemeSettings).dark);
  });

  it('keep a shade someone set too', () => {
    const resolved = resolveTheme({ ...defaultThemeSettings, colors: { light: { background: '#fff8e7', hover: '#123456' }, dark: {} } });
    expect(resolved.light.hover).toBe('#123456');
  });

  it('turn the older accent setting into the same colours', () => {
    const old = { ...defaultThemeSettings, accent: '#facc15' };
    const now = withoutAccent(old);
    expect(now.accent).toBe('');
    expect(resolveTheme(now).light.primary).toBe(resolveTheme(old).light.primary);
    expect(resolveTheme(now).dark.primary).toBe(resolveTheme(old).dark.primary);
  });

  it('make a readable dark mode from the light colours', () => {
    for (const name of Object.keys(presets) as (keyof typeof presets)[]) {
      const light = resolveTheme({ ...defaultThemeSettings, preset: name }).light;
      const { dark } = resolveTheme({ ...defaultThemeSettings, preset: name, colors: { light: {}, dark: darkFromLight(light) } });
      expect(contrast(dark.ink, dark.background)).toBeGreaterThanOrEqual(7);
      expect(contrast(dark.textSecondary, dark.background)).toBeGreaterThanOrEqual(4.5);
      expect(contrast(dark.primary, dark.background)).toBeGreaterThanOrEqual(3);
    }
  });

  it('lay rgba lines over the background as hex', () => {
    expect(solid('rgba(0, 0, 0, 0.5)', '#ffffff')).toBe('#808080');
    expect(solid('#ABCDEF', '#ffffff')).toBe('#abcdef');
  });
});

describe('text and style', () => {
  it('scales the text and keeps the style', () => {
    const resolved = resolveTheme({ ...defaultThemeSettings, textSize: 18, style: 'material', headings: 'bold' });
    expect(resolved.textScale).toBeCloseTo(18 / 16);
    expect(resolved).toMatchObject({ style: 'material', headings: 'bold' });
  });
});

describe('resolveTheme', () => {
  it('is the design system as it was when nothing is chosen', () => {
    const resolved = resolveTheme(defaultThemeSettings);
    expect(resolved.light).toEqual(lightColor);
    expect(resolved.radius).toEqual(radiusDefaults);
  });

  it('gives every preset all colours in both modes', () => {
    for (const name of Object.keys(presets) as (keyof typeof presets)[]) {
      const resolved = resolveTheme({ ...defaultThemeSettings, preset: name });
      expect(Object.keys(resolved.light).sort()).toEqual(Object.keys(lightColor).sort());
      expect(Object.keys(resolved.dark).sort()).toEqual(Object.keys(lightColor).sort());
    }
  });

  it('keeps text readable in every preset', () => {
    for (const name of Object.keys(presets) as (keyof typeof presets)[]) {
      const { light, dark } = resolveTheme({ ...defaultThemeSettings, preset: name });
      const sidebarHasOwnColours = (presets[name] as Preset).sets?.sidebarColors === 'own';
      for (const palette of [light, dark]) {
        expect(contrast(palette.ink, palette.background), name).toBeGreaterThanOrEqual(7);
        expect(contrast(palette.textSecondary, palette.background), name).toBeGreaterThanOrEqual(4.5);
        if (sidebarHasOwnColours) {
          expect(contrast(palette.sidebarText, palette.sidebar), name).toBeGreaterThanOrEqual(7);
          expect(contrast(palette.sidebarText, palette.sidebarSelected), name).toBeGreaterThanOrEqual(4.5);
        } else {
          expect(contrast(palette.textSecondary, palette.sidebar), name).toBeGreaterThanOrEqual(4.5);
        }
      }
    }
  });

  it('keeps input borders at 3:1 in every preset', () => {
    for (const name of Object.keys(presets) as (keyof typeof presets)[]) {
      const { light, dark } = resolveTheme({ ...defaultThemeSettings, preset: name });
      const sidebarHasOwnColours = (presets[name] as Preset).sets?.sidebarColors === 'own';
      for (const palette of [light, dark]) {
        expect(contrast(palette.lineStrong, palette.background), name).toBeGreaterThanOrEqual(3);
        if (!sidebarHasOwnColours) {
          expect(contrast(palette.lineStrong, palette.sidebar), name).toBeGreaterThanOrEqual(3);
        }
      }
    }
  });

  it('keeps an accent visible on both backgrounds, with readable button text', () => {
    for (const accent of ['#2563eb', '#facc15', '#111827', '#f472b6']) {
      const { light, dark } = resolveTheme({ ...defaultThemeSettings, accent });
      for (const palette of [light, dark]) {
        expect(contrast(palette.primary, palette.background)).toBeGreaterThanOrEqual(3);
        expect(contrast(palette.primaryText, palette.primary)).toBeGreaterThanOrEqual(4.5);
      }
    }
  });
});
