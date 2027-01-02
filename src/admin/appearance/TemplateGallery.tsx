import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { defaultThemeSettings, presets, resolveTheme, solid, type Preset as Template, type ThemeSettings } from '../../design/themes';
import type { Preset } from '../adminApi';
import { Swatch, SwatchMode, TemplateCard, TemplateGrid, TemplateName } from '../AppearanceScreen.styles';

export const ThemeSwatch = ({ theme }: { theme: ThemeSettings }) => {
  const resolved = resolveTheme(theme);
  return (
    <Swatch aria-hidden>
      {(['light', 'dark'] as const).map((mode) => {
        const palette = resolved[mode];
        const background = solid(palette.background, '#ffffff');
        return (
          <SwatchMode key={mode} colors={{ background, sidebar: palette.sidebar, ink: palette.ink, primary: palette.primary, line: solid(palette.line, background) }}>
            <span />
            <span>
              <i />
              <b />
            </span>
          </SwatchMode>
        );
      })}
    </Swatch>
  );
};

export const presetTheme = (preset: Preset, current: ThemeSettings): ThemeSettings => ({
  ...defaultThemeSettings,
  preset: preset.name,
  corners: preset.corners,
  density: preset.density,
  font: preset.font,
  style: preset.style,
  headings: preset.headings,
  textSize: current.textSize,
  layout: current.layout,
  phoneMenu: current.phoneMenu,
  menuIcons: current.menuIcons,
  menuGroups: current.menuGroups,
  sidebarWidth: current.sidebarWidth,
  header: current.header,
  sidebarColors: current.sidebarColors,
  menuSearch: current.menuSearch,
  sidebarShape: current.sidebarShape,
  ...(presets[preset.name] as Template).sets,
});

export const TemplateGallery = ({ presets, theme, onChoose }: { presets: Preset[]; theme: ThemeSettings; onChoose: (theme: ThemeSettings) => void }) => (
  <TemplateGrid role="radiogroup" aria-labelledby="wpc-theme">
    {presets.map((preset) => {
      const chosen = theme.preset === preset.name;
      const changed = chosen && JSON.stringify(presetTheme(preset, theme)) !== JSON.stringify(theme);
      return (
        <TemplateCard key={preset.name} isChosen={chosen} title={preset.description}>
          <input type="radio" name="wpc-template" checked={chosen} onChange={() => onChoose(presetTheme(preset, theme))} value={preset.name} />
          <ThemeSwatch theme={presetTheme(preset, defaultThemeSettings)} />
          <TemplateName>
            <Typography variant="subtitle2" component="span">
              {preset.label}
            </Typography>
            {changed && (
              <Typography variant="caption" color="textSecondary" component="span">
                {__('changed', 'collections-dashboard')}
              </Typography>
            )}
          </TemplateName>
          <Typography variant="body2" color="textSecondary" component="span">
            {preset.description}
          </Typography>
        </TemplateCard>
      );
    })}
  </TemplateGrid>
);
