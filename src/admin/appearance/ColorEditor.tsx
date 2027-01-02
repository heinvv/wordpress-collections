import Button from '@mui/material/Button';
import FormControlLabel from '@mui/material/FormControlLabel';
import Switch from '@mui/material/Switch';
import Tab from '@mui/material/Tab';
import Tabs from '@mui/material/Tabs';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { contrastOf, darkFromLight, keyColors, readableContrast, resolveTheme, solid, type Mode, type ThemeSettings } from '../../design/themes';
import type { ColorToken } from '../../design/tokens';
import { Row } from '../AdminLayout.styles';
import { ColorRow, ColorRows, ColourInput, Ratio } from '../AppearanceScreen.styles';

const colorNames: Record<ColorToken, string> = {
  background: __('Background', 'collections-dashboard'),
  sidebar: __('Sidebar', 'collections-dashboard'),
  sidebarText: __('Text in the sidebar', 'collections-dashboard'),
  sidebarSelected: __('Selected in the sidebar', 'collections-dashboard'),
  ink: __('Text', 'collections-dashboard'),
  textSecondary: __('Secondary text', 'collections-dashboard'),
  line: __('Lines', 'collections-dashboard'),
  primary: __('Accent: the main button and selected choices', 'collections-dashboard'),
  primaryHover: __('Accent under the pointer', 'collections-dashboard'),
  primaryText: __('Text on the accent', 'collections-dashboard'),
  inkHover: __('Text under the pointer', 'collections-dashboard'),
  inkSoft: __('Softer text', 'collections-dashboard'),
  dot: __('Dots and placeholders', 'collections-dashboard'),
  dashed: __('Dashed lines', 'collections-dashboard'),
  lineHover: __('Lines under the pointer', 'collections-dashboard'),
  lineStrong: __('Field borders', 'collections-dashboard'),
  hover: __('Rows under the pointer', 'collections-dashboard'),
  selected: __('Selected rows', 'collections-dashboard'),
  subtle: __('Table headers and quiet panels', 'collections-dashboard'),
  error: __('Problems', 'collections-dashboard'),
  waiting: __('Changes not on the website yet', 'collections-dashboard'),
  waitingText: __('Text of changes not on the website yet', 'collections-dashboard'),
  waitingBackground: __('Background of changes not on the website yet', 'collections-dashboard'),
};

const allColors = Object.keys(colorNames) as ColorToken[];

interface ColorEditorProps {
  theme: ThemeSettings;
  mode: Mode;
  onMode: (mode: Mode) => void;
  onChange: (colors: ThemeSettings['colors']) => void;
  only?: readonly ColorToken[];
}

const sidebarOnlyTokens: readonly ColorToken[] = ['sidebarText', 'sidebarSelected'];

export const ColorEditor = ({ theme, mode, onMode, onChange, only }: ColorEditorProps) => {
  const [showsAll, setShowsAll] = useState(false);
  const resolved = resolveTheme(theme);
  const palette = resolved[mode];
  const own = theme.colors[mode];
  const ratios = contrastOf(palette);
  const set = (changes: Partial<Record<ColorToken, string | undefined>>) => {
    const next = { ...own, ...changes };
    for (const token of Object.keys(changes) as ColorToken[]) {
      if (changes[token] === undefined) {
        delete next[token];
      }
    }
    onChange({ ...theme.colors, [mode]: next });
  };
  const pageColours = allColors.filter((token) => !sidebarOnlyTokens.includes(token));
  const everyPageColour = [...keyColors, ...pageColours.filter((token) => !(keyColors as readonly string[]).includes(token))];
  const tokens = only ?? (showsAll ? everyPageColour : keyColors);

  return (
    <>
      <Tabs value={mode} onChange={(_event, next: Mode) => onMode(next)} aria-label={__('Mode', 'collections-dashboard')}>
        <Tab value="light" label={__('Light mode', 'collections-dashboard')} />
        <Tab value="dark" label={__('Dark mode', 'collections-dashboard')} />
      </Tabs>
      <ColorRows>
        {tokens.map((token) => {
          const value = solid(palette[token], solid(palette.background, '#ffffff'));
          const ratio = ratios[token];
          return (
            <ColorRow key={token}>
              <ColourInput type="color" value={value} onChange={(event) => set({ [token]: event.target.value })} aria-label={colorNames[token]} />
              <span>
                <Typography variant="body2" component="div">
                  {colorNames[token]}
                </Typography>
                <Typography variant="code" color="textSecondary">
                  {value}
                </Typography>
              </span>
              {ratio === undefined ? (
                <span />
              ) : (
                <Ratio isLow={ratio < readableContrast} title={ratio < readableContrast ? __('Text may be hard to read: 4.5:1 is the least for text.', 'collections-dashboard') : __('Contrast of the text with this colour.', 'collections-dashboard')}>
                  {sprintf(/* translators: %s: a contrast ratio such as 7.2 */ __('%s:1', 'collections-dashboard'), ratio.toFixed(1))}
                </Ratio>
              )}
              {own[token] ? (
                <Button size="small" variant="text" onClick={() => set({ [token]: undefined })}>
                  {__('Template’s', 'collections-dashboard')}
                </Button>
              ) : (
                <span />
              )}
            </ColorRow>
          );
        })}
      </ColorRows>
      {!only && (
        <Row>
          <FormControlLabel control={<Switch checked={showsAll} onChange={(event) => setShowsAll(event.target.checked)} />} label={__('All 21 colours', 'collections-dashboard')} />
          {mode === 'dark' && (
            <Button size="small" onClick={() => set(darkFromLight(resolved.light))}>
              {__('Make dark mode from light', 'collections-dashboard')}
            </Button>
          )}
          {Object.keys(own).length > 0 && (
            <Button size="small" variant="text" onClick={() => onChange({ ...theme.colors, [mode]: {} })}>
              {mode === 'light' ? __('Template’s light colours', 'collections-dashboard') : __('Template’s dark colours', 'collections-dashboard')}
            </Button>
          )}
        </Row>
      )}
    </>
  );
};
