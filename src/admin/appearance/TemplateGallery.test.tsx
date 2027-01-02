import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { defaultThemeSettings, type ThemeSettings } from '../../design/themes';
import { makePreset } from '../../test/adminFixtures';
import { renderWithApp } from '../../test/render';
import { presetTheme, TemplateGallery } from './TemplateGallery';

const paper = makePreset({ name: 'paper', label: 'Paper', description: 'Warm greys.', corners: 'round', font: 'serif', headings: 'bold' });
const presets = [makePreset(), paper];

describe('presetTheme', () => {
  it('takes the template’s colours, type and shape, and keeps the text size', () => {
    const current: ThemeSettings = { ...defaultThemeSettings, textSize: 18, density: 'compact', colors: { light: { ink: '#000000' }, dark: {} } };
    expect(presetTheme(paper, current)).toEqual({
      ...defaultThemeSettings,
      preset: 'paper',
      corners: 'round',
      font: 'serif',
      headings: 'bold',
      density: 'comfortable',
      textSize: 18,
    });
  });

  it('keeps the menu settings, unless the template sets them', () => {
    const current: ThemeSettings = { ...defaultThemeSettings, layout: 'top-bar', header: 'tinted', sidebarColors: 'own' };
    expect(presetTheme(paper, current)).toMatchObject({ layout: 'top-bar', header: 'tinted', sidebarColors: 'own' });
    const ledger = makePreset({ name: 'ledger', label: 'Ledger', corners: 'square', density: 'compact', font: 'system' });
    expect(presetTheme(ledger, current)).toMatchObject({ layout: 'icon-rail', header: 'tinted', sidebarColors: 'page', menuGroups: 'collapsible', density: 'compact' });
  });
});

describe('TemplateGallery', () => {
  it('shows the templates as choices, with the chosen one checked', () => {
    renderWithApp(<TemplateGallery presets={presets} theme={defaultThemeSettings} onChoose={() => undefined} />);
    expect(screen.getByRole('radio', { name: /Repository/ })).toBeChecked();
    expect(screen.getByRole('radio', { name: /Paper/ })).not.toBeChecked();
    expect(screen.getByText('Warm greys.')).toBeInTheDocument();
    expect(screen.queryByText('changed')).not.toBeInTheDocument();
  });

  it('chooses a template', async () => {
    const onChoose = vi.fn();
    const { user } = renderWithApp(<TemplateGallery presets={presets} theme={{ ...defaultThemeSettings, textSize: 17 }} onChoose={onChoose} />);
    await user.click(screen.getByText('Paper'));
    expect(onChoose).toHaveBeenCalledWith(presetTheme(paper, { ...defaultThemeSettings, textSize: 17 }));
  });

  it('says when the chosen template was changed', () => {
    renderWithApp(<TemplateGallery presets={presets} theme={{ ...defaultThemeSettings, corners: 'square' }} onChoose={() => undefined} />);
    expect(screen.getByText('changed')).toBeInTheDocument();
  });
});
