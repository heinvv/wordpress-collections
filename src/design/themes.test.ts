import { describe, expect, it } from 'vitest';
import { cleanThemeSettings, contrast, defaultThemeSettings, presets, resolveTheme } from './themes';
import { lightColor, radiusDefaults } from './tokens';

describe('cleanThemeSettings', () => {
  it('falls back to the default for anything unknown', () => {
    expect(cleanThemeSettings({ preset: 'neon', corners: 'pointy', density: 1, font: 'Comic Sans', accent: 'red' })).toEqual(defaultThemeSettings);
    expect(cleanThemeSettings(undefined)).toEqual(defaultThemeSettings);
  });

  it('keeps known values and lowercases the accent', () => {
    expect(cleanThemeSettings({ preset: 'paper', corners: 'round', density: 'compact', font: 'system', accent: '#2563EB' })).toEqual({
      preset: 'paper',
      corners: 'round',
      density: 'compact',
      font: 'system',
      accent: '#2563eb',
    });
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
      for (const palette of [light, dark]) {
        expect(contrast(palette.ink, palette.background)).toBeGreaterThanOrEqual(7);
        expect(contrast(palette.textSecondary, palette.background)).toBeGreaterThanOrEqual(4.5);
        expect(contrast(palette.textSecondary, palette.sidebar)).toBeGreaterThanOrEqual(4.5);
      }
    }
  });

  it('keeps input borders at 3:1 in every preset', () => {
    for (const name of Object.keys(presets) as (keyof typeof presets)[]) {
      const { light, dark } = resolveTheme({ ...defaultThemeSettings, preset: name });
      for (const palette of [light, dark]) {
        expect(contrast(palette.lineStrong, palette.background)).toBeGreaterThanOrEqual(3);
        expect(contrast(palette.lineStrong, palette.sidebar)).toBeGreaterThanOrEqual(3);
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
