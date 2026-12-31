import { afterEach, describe, expect, it } from 'vitest';
import { defaultThemeSettings, resolveTheme, type ThemeSettings } from './design/themes';
import { makeTheme, savedThemeSettings, themeVariables } from './theme';

const themeFor = (settings: Partial<ThemeSettings>) => makeTheme(resolveTheme({ ...defaultThemeSettings, ...settings }));

afterEach(() => {
  window.collectionsDashboardTheme = undefined;
});

describe('makeTheme', () => {
  it('makes controls smaller and text one step smaller when compact', () => {
    const comfortable = themeFor({});
    const compact = themeFor({ density: 'compact' });
    expect(compact.typography.fontSize).toBeLessThan(comfortable.typography.fontSize);
    expect(compact.components?.MuiButton?.styleOverrides?.root).toMatchObject({ minHeight: 32 });
    expect(comfortable.components?.MuiButton?.styleOverrides?.root).toMatchObject({ minHeight: 36 });
  });

  it('scales every size with the chosen text size, to the half pixel', () => {
    const small = themeFor({ textSize: 15 });
    const large = themeFor({ textSize: 18 });
    expect(large.typography.fontSize).toBeGreaterThan(small.typography.fontSize);
    expect((large.typography.fontSize * 2) % 1).toBe(0);
  });

  it('raises panels and capitalises buttons in the material style', () => {
    const material = themeFor({ style: 'material' });
    const flat = themeFor({});
    expect(material.typography.button.textTransform).toBe('uppercase');
    expect(flat.typography.button.textTransform).toBe('none');
    expect(material.components?.MuiPaper).toBeDefined();
    expect(flat.components?.MuiPaper).toBeUndefined();
  });

  it('makes headings heavier when bold', () => {
    expect(themeFor({ headings: 'bold' }).typography.h2.fontWeight).toBe(700);
    expect(themeFor({}).typography.h2.fontWeight).toBe(600);
  });
});

describe('themeVariables', () => {
  it('gives light colours on the root and dark ones in dark mode', () => {
    const variables = themeVariables(resolveTheme(defaultThemeSettings));
    expect(Object.keys(variables)).toEqual([':root', '[data-color-scheme="dark"]', ':root:root, [data-color-scheme][data-color-scheme]']);
    expect(variables[':root']).not.toEqual(variables['[data-color-scheme="dark"]']);
  });
});

describe('savedThemeSettings', () => {
  it('reads the theme the page was given, cleaned', () => {
    window.collectionsDashboardTheme = { density: 'compact', font: 'nonsense' };
    expect(savedThemeSettings()).toEqual({ ...defaultThemeSettings, density: 'compact' });
  });

  it('gives the default theme when there is none', () => {
    expect(savedThemeSettings()).toEqual(defaultThemeSettings);
  });
});
