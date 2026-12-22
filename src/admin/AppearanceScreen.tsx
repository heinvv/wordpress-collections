import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import FormControlLabel from '@mui/material/FormControlLabel';
import Radio from '@mui/material/Radio';
import Switch from '@mui/material/Switch';
import TextField from '@mui/material/TextField';
import ToggleButton from '@mui/material/ToggleButton';
import ToggleButtonGroup from '@mui/material/ToggleButtonGroup';
import Typography from '@mui/material/Typography';
import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import type { ThemeSettings } from '../design/themes';
import { adminRequest, useAdminChange, useAppearance, type AppearanceState, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Actions, Row } from './AdminLayout.styles';
import { Choice, ColourInput, Columns, CssEditor, PresetCard, PresetList, PresetText, Preview, Choices } from './AppearanceScreen.styles';

const corners = { square: 'Square', default: 'Default', round: 'Round' } as const;
const densities = { comfortable: 'Comfortable', compact: 'Compact' } as const;
const fonts = { geist: 'Geist', system: 'System font' } as const;

/** A row of toggle buttons for one setting. */
const Options = <Value extends string>({ label, value, options, onChange }: { label: string; value: Value; options: Record<Value, string>; onChange: (value: Value) => void }) => (
  <Choice>
    <Typography variant="h3" component="span" id={`wpc-${label}`}>
      {label}
    </Typography>
    <ToggleButtonGroup exclusive size="small" value={value} onChange={(_event, next: Value | null) => next && onChange(next)} aria-labelledby={`wpc-${label}`}>
      {(Object.keys(options) as Value[]).map((option) => (
        <ToggleButton key={option} value={option}>
          {options[option]}
        </ToggleButton>
      ))}
    </ToggleButtonGroup>
  </Choice>
);

/** Sends the theme and CSS being chosen to the app in the frame (src/design/AppTheme.tsx), which shows them without saving. */
const usePreview = (frame: React.RefObject<HTMLIFrameElement | null>, theme: ThemeSettings, css: string | null) => {
  const send = useCallback(() => {
    frame.current?.contentWindow?.postMessage({ type: 'wpcollections-preview', theme, css }, window.location.origin);
  }, [frame, theme, css]);
  useEffect(send, [send]);
  useEffect(() => {
    const ready = (event: MessageEvent) => {
      if (event.origin === window.location.origin && (event.data as { type?: string } | null)?.type === 'wpcollections-preview-ready') {
        send();
      }
    };
    window.addEventListener('message', ready);
    return () => window.removeEventListener('message', ready);
  }, [send]);
  return send;
};

const AppearanceForm = ({ state }: { state: AppearanceState }) => {
  const { tell, tellProblem } = useMessages();
  const [theme, setTheme] = useState(state.theme);
  const [css, setCss] = useState(state.css);
  const [lastAccent, setLastAccent] = useState(state.theme.accent || '#2563eb');
  const frame = useRef<HTMLIFrameElement>(null);
  const send = usePreview(frame, theme, state.canEditCss ? css : null);
  const isDirty = JSON.stringify(theme) !== JSON.stringify(state.theme) || css !== state.css;
  const save = useAdminChange(() => adminRequest<Told>('PUT', '/admin/appearance', state.canEditCss ? { theme, css } : { theme }));
  const change = (changes: Partial<ThemeSettings>) => setTheme((current) => ({ ...current, ...changes }));

  const submit = (event: FormEvent) => {
    event.preventDefault();
    save.mutate(undefined, { onSuccess: (answer) => tell(answer.message), onError: tellProblem });
  };

  return (
    <Columns>
      <form onSubmit={submit}>
        <AdminSection title="Theme" labelId="wpc-theme">
          <PresetList role="radiogroup" aria-labelledby="wpc-theme">
            {state.presets.map((preset) => (
              <PresetCard key={preset.name} isChosen={theme.preset === preset.name}>
                <Radio checked={theme.preset === preset.name} onChange={() => change({ preset: preset.name, corners: preset.corners, density: preset.density })} value={preset.name} />
                <PresetText>
                  <Typography variant="subtitle2" component="span">
                    {preset.label}
                  </Typography>
                  <Typography variant="body2" color="textSecondary" component="span">
                    {preset.description}
                  </Typography>
                </PresetText>
              </PresetCard>
            ))}
          </PresetList>
        </AdminSection>
        <AdminSection title="Details" labelId="wpc-details">
          <Choices>
            <Options label="Corners" value={theme.corners} options={corners} onChange={(value) => change({ corners: value })} />
            <Options label="Density" value={theme.density} options={densities} onChange={(value) => change({ density: value })} />
            <Options label="Font" value={theme.font} options={fonts} onChange={(value) => change({ font: value })} />
            <Choice>
              <FormControlLabel
                control={<Switch checked={theme.accent !== ''} onChange={(event) => change({ accent: event.target.checked ? lastAccent : '' })} />}
                label="Use an accent colour"
              />
              {theme.accent !== '' && (
                <Row>
                  <ColourInput type="color" value={theme.accent} onChange={(event) => (setLastAccent(event.target.value), change({ accent: event.target.value }))} aria-label="Accent colour" />
                  <Typography variant="code">{theme.accent}</Typography>
                </Row>
              )}
              <Typography variant="body2" color="textSecondary">
                For the main button and selected choices. Amber stays for changes that are not on the website yet, and red for problems.
              </Typography>
            </Choice>
          </Choices>
        </AdminSection>
        <AdminSection
          title="Custom CSS"
          labelId="wpc-css"
          text={
            <>
              Added after the app’s own styles. Colours and corners are CSS variables, such as <code>--wpc-background</code>, <code>--wpc-ink</code> and{' '}
              <code>--wpc-radius-control</code>; set them under <code>[data-color-scheme="dark"]</code> for dark mode.
            </>
          }
        >
          {state.canEditCss ? (
            <CssEditor>
              <TextField
                multiline
                minRows={8}
                value={css}
                onChange={(event) => setCss(event.target.value)}
                placeholder=":root { --wpc-sidebar: #f4f1ec; }"
                slotProps={{ htmlInput: { spellCheck: false, 'aria-labelledby': 'wpc-css' } }}
                fullWidth
              />
            </CssEditor>
          ) : (
            <Typography variant="body2">Only people who may edit CSS on this site can change it.</Typography>
          )}
        </AdminSection>
        <Actions>
          <Button type="submit" variant="contained" disabled={!isDirty || save.isPending}>
            Save appearance
          </Button>
          <Button onClick={() => setTheme(state.defaults)}>Back to the default theme</Button>
        </Actions>
        <Typography variant="body2" color="textSecondary">
          Back to the default theme changes the choices above and keeps the custom CSS. Save to apply it.
        </Typography>
      </form>
      <Preview>
        <iframe ref={frame} src={state.previewUrl} title="Preview of Collections" onLoad={send} />
      </Preview>
    </Columns>
  );
};

export const AppearanceScreen = () => {
  const appearance = useAppearance();
  if (appearance.isError) {
    return <Problem error={appearance.error} onRetry={() => void appearance.refetch()} />;
  }
  if (!appearance.data) {
    return <Loading />;
  }
  return (
    <AdminScreen title="Appearance" intro="How Collections looks for everyone who signs in. The preview changes while you choose; others see it once you save.">
      {appearance.data.changedByCode && (
        <Alert severity="info">Code on this site changes the theme with the wpcollections_theme filter, so the app may look different from what is chosen here.</Alert>
      )}
      <AppearanceForm state={appearance.data} />
    </AdminScreen>
  );
};
