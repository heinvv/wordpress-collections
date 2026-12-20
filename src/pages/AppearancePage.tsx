import Button from '@mui/material/Button';
import FormControlLabel from '@mui/material/FormControlLabel';
import OutlinedInput from '@mui/material/OutlinedInput';
import Stack from '@mui/material/Stack';
import Switch from '@mui/material/Switch';
import ToggleButton from '@mui/material/ToggleButton';
import ToggleButtonGroup from '@mui/material/ToggleButtonGroup';
import Typography from '@mui/material/Typography';
import { useEffect, useState, type CSSProperties } from 'react';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { PageBody } from '../components/Page.styles';
import { useAppearance } from '../design/AppTheme';
import {
  cleanThemeSettings,
  defaultThemeSettings,
  isHexColor,
  presets,
  resolveTheme,
  type Corners,
  type Density,
  type FontChoice,
  type PresetName,
  type ThemeSettings,
} from '../design/themes';
import { lightColor } from '../design/tokens';
import { useAppearanceSettings, useSaveAppearance } from '../queries';
import {
  AccentRow,
  CssInput,
  MiniBar,
  MiniMain,
  MiniSidebar,
  Miniature,
  OptionRows,
  PresetCard,
  PresetGrid,
  SaveBar,
  Swatch,
} from './AppearancePage.styles';

const customCssId = 'wpcollections-custom-css';

/** Shows CSS on the page while it is edited; the saved CSS comes from PHP on the next load. */
const showCss = (css: string) => {
  let element = document.getElementById(customCssId);
  if (!element) {
    element = document.createElement('style');
    element.id = customCssId;
    document.body.appendChild(element);
  }
  element.textContent = css;
};

const PresetPreview = ({ name }: { name: PresetName }) => {
  const palette = { ...lightColor, ...presets[name].light };
  return (
    <Miniature aria-hidden style={{ background: palette.background, borderColor: palette.lineFrame }}>
      <MiniSidebar style={{ background: palette.sidebar, borderColor: palette.line }}>
        <MiniBar style={{ background: palette.ink, width: '70%' }} />
        <MiniBar style={{ background: palette.selected, width: '100%' }} />
        <MiniBar style={{ background: palette.dot, width: '80%' }} />
      </MiniSidebar>
      <MiniMain>
        <MiniBar style={{ background: palette.ink, width: '45%', height: 7 }} />
        <MiniBar style={{ background: palette.lineSoft, width: '100%' }} />
        <MiniBar style={{ background: palette.lineSoft, width: '100%' }} />
        <MiniBar style={{ background: palette.waiting, width: 18 }} />
      </MiniMain>
    </Miniature>
  );
};

const Choice = <T extends string>({ label, value, options, onChange }: { label: string; value: T; options: [T, string][]; onChange: (value: T) => void }) => (
  <>
    <Typography variant="subtitle2" component="span" id={`appearance-${label}`}>
      {label}
    </Typography>
    <ToggleButtonGroup exclusive value={value} onChange={(_, next: T | null) => next && onChange(next)} aria-labelledby={`appearance-${label}`}>
      {options.map(([option, text]) => (
        <ToggleButton key={option} value={option}>
          {text}
        </ToggleButton>
      ))}
    </ToggleButtonGroup>
  </>
);

export const AppearancePage = () => {
  const settings = useAppearanceSettings();
  const save = useSaveAppearance();
  const { saved, setSaved, setPreview } = useAppearance();
  const { tell, tellProblem } = useMessages();
  const [draft, setDraft] = useState<ThemeSettings>(saved);
  const [css, setCss] = useState('');
  const [accentText, setAccentText] = useState(saved.accent);

  useEffect(() => {
    if (settings.data) {
      const theme = cleanThemeSettings(settings.data.theme);
      setDraft(theme);
      setAccentText(theme.accent);
      setCss(settings.data.css);
    }
  }, [settings.data]);

  // Everyone sees the saved theme; this page shows the draft across the whole app while it is open.
  useEffect(() => {
    setPreview(draft);
  }, [draft, setPreview]);
  useEffect(() => () => setPreview(null), [setPreview]);

  useEffect(() => {
    if (settings.data) {
      showCss(css);
    }
  }, [css, settings.data]);
  useEffect(() => () => showCss(settings.data?.css ?? ''), [settings.data?.css]);

  if (settings.isError) {
    return <Problem error={settings.error} onRetry={() => void settings.refetch()} />;
  }
  if (settings.isPending) {
    return <Loading />;
  }

  const savedTheme = cleanThemeSettings(settings.data.theme);
  const isChanged = JSON.stringify(draft) !== JSON.stringify(savedTheme) || css !== settings.data.css;
  const change = (part: Partial<ThemeSettings>) => setDraft((current) => ({ ...current, ...part }));
  const resolved = resolveTheme(draft);

  return (
    <PageBody>
      <Stack spacing={0.5}>
        <Typography variant="h1">Appearance</Typography>
        <Typography color="textSecondary">How the app looks for everyone who signs in. The app changes while you choose; others see it once you save.</Typography>
      </Stack>

      <Stack spacing={1.25} component="section" aria-labelledby="appearance-theme">
        <Typography variant="h2" id="appearance-theme">
          Theme
        </Typography>
        <PresetGrid role="radiogroup" aria-labelledby="appearance-theme">
          {(Object.keys(presets) as PresetName[]).map((name) => (
            <PresetCard key={name}>
              <input type="radio" name="preset" value={name} checked={draft.preset === name} onChange={() => change({ preset: name, ...presets[name].suggests })} />
              <PresetPreview name={name} />
              <Typography variant="subtitle2">{presets[name].label}</Typography>
              <Typography variant="body2" color="textSecondary">
                {presets[name].description}
              </Typography>
            </PresetCard>
          ))}
        </PresetGrid>
      </Stack>

      <Stack spacing={1.25} component="section" aria-labelledby="appearance-details">
        <Typography variant="h2" id="appearance-details">
          Details
        </Typography>
        <OptionRows>
          <Choice<Corners> label="Corners" value={draft.corners} options={[['square', 'Square'], ['default', 'Default'], ['round', 'Round']]} onChange={(corners) => change({ corners })} />
          <Choice<Density> label="Density" value={draft.density} options={[['comfortable', 'Comfortable'], ['compact', 'Compact']]} onChange={(density) => change({ density })} />
          <Choice<FontChoice> label="Font" value={draft.font} options={[['geist', 'Geist'], ['system', 'System font']]} onChange={(font) => change({ font })} />
          <Typography variant="subtitle2" component="span">
            Accent colour
          </Typography>
          <Stack spacing={0.75}>
            <AccentRow>
              <FormControlLabel
                label="Use an accent colour"
                control={
                  <Switch
                    checked={draft.accent !== ''}
                    onChange={(event) => {
                      const accent = event.target.checked ? accentText || '#2563eb' : '';
                      setAccentText(accent);
                      change({ accent });
                    }}
                  />
                }
              />
              {draft.accent !== '' && (
                <>
                  <input
                    type="color"
                    aria-label="Pick the accent colour"
                    value={draft.accent}
                    onChange={(event) => {
                      setAccentText(event.target.value);
                      change({ accent: event.target.value });
                    }}
                  />
                  <OutlinedInput
                    value={accentText}
                    sx={{ width: 120 }}
                    inputProps={{ 'aria-label': 'Accent colour as a hex code' }}
                    onChange={(event) => {
                      setAccentText(event.target.value);
                      if (isHexColor(event.target.value)) {
                        change({ accent: event.target.value.toLowerCase() });
                      }
                    }}
                  />
                </>
              )}
            </AccentRow>
            <Typography variant="body2" color="textSecondary">
              For the main button and selected choices. Amber stays for changes that are not on the website yet, and red for problems.
            </Typography>
            {draft.accent !== '' && (
              <Stack direction="row" spacing={2}>
                <Swatch style={{ '--swatch': resolved.light.primary } as CSSProperties}>Light mode {resolved.light.primary}</Swatch>
                <Swatch style={{ '--swatch': resolved.dark.primary } as CSSProperties}>Dark mode {resolved.dark.primary}</Swatch>
              </Stack>
            )}
          </Stack>
        </OptionRows>
      </Stack>

      <Stack spacing={1} component="section" aria-labelledby="appearance-css">
        <Typography variant="h2" id="appearance-css">
          Custom CSS
        </Typography>
        <Typography variant="body2" color="textSecondary">
          Added after the app's own styles. Colours and corners are CSS variables, such as <code>--wpc-background</code>, <code>--wpc-ink</code> and{' '}
          <code>--wpc-radius-control</code>; set them under <code>[data-color-scheme="dark"]</code> for dark mode.
        </Typography>
        {settings.data.canEditCss ? (
          <CssInput aria-label="Custom CSS" spellCheck={false} value={css} onChange={(event) => setCss(event.target.value)} placeholder=":root { --wpc-sidebar: #f4f1ec; }" />
        ) : (
          <Typography variant="body2">Only people who may edit CSS on this site can change it.</Typography>
        )}
      </Stack>

      <SaveBar>
        <Button
          variant="contained"
          disabled={!isChanged}
          loading={save.isPending}
          onClick={() =>
            save.mutate(
              { theme: draft, ...(settings.data.canEditCss ? { css } : {}) },
              {
                onSuccess: (result) => {
                  setSaved(cleanThemeSettings(result.theme));
                  tell('Appearance saved');
                },
                onError: tellProblem,
              },
            )
          }
        >
          Save appearance
        </Button>
        <Button
          variant="text"
          disabled={!isChanged}
          onClick={() => {
            setDraft(savedTheme);
            setAccentText(savedTheme.accent);
            setCss(settings.data.css);
          }}
        >
          Discard changes
        </Button>
        <Button
          variant="text"
          disabled={JSON.stringify(draft) === JSON.stringify(defaultThemeSettings)}
          onClick={() => {
            setDraft(defaultThemeSettings);
            setAccentText('');
          }}
        >
          Back to the default theme
        </Button>
      </SaveBar>
    </PageBody>
  );
};
