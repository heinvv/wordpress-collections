import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import IconButton from '@mui/material/IconButton';
import Link from '@mui/material/Link';
import TextField from '@mui/material/TextField';
import Tooltip from '@mui/material/Tooltip';
import Typography from '@mui/material/Typography';
import DeleteIcon from '@mui/icons-material/DeleteOutlined';
import DownloadIcon from '@mui/icons-material/FileDownloadOutlined';
import { __, _n, _x, sprintf } from '@wordpress/i18n';
import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { cleanThemeSettings, fonts as fontFamilies, textSizes, withoutAccent, type Mode, type ThemeSettings } from '../design/themes';
import type { SignInSettings } from '../sign-in/signInConfig';
import { lightColor } from '../design/tokens';
import { adminRequest, useAdminChange, useAppearance, type AppearanceState, type Brand, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Row } from './AdminLayout.styles';
import { BrandPicker } from './appearance/BrandPicker';
import { Options } from './appearance/Options';
import { SignInEditor } from './appearance/SignInEditor';
import { ColorEditor } from './appearance/ColorEditor';
import { TemplateGallery, ThemeSwatch } from './appearance/TemplateGallery';
import { Choices, Columns, CssEditor, FontName, Preview, SaveBar, SavedItem, SavedList, Variables } from './AppearanceScreen.styles';
import { downloadTemplate, readTemplateFile } from './templateFile';

/** Where developers and designers read how to change the app's look, in the plugin's repository. */
const themesDoc = 'https://github.com/heinvv/wordpress-collections/blob/main/docs/THEMES.md';

const corners = { square: __('Square', 'collections-dashboard'), default: _x('Default', 'corners', 'collections-dashboard'), round: __('Round', 'collections-dashboard') } as const;
const densities = { comfortable: __('Comfortable', 'collections-dashboard'), compact: __('Compact', 'collections-dashboard') } as const;
const headings = { regular: _x('Regular', 'headings', 'collections-dashboard'), bold: __('Bold', 'collections-dashboard') } as const;
const styles = { flat: __('Flat, with lines', 'collections-dashboard'), material: __('Material, raised', 'collections-dashboard') } as const;
const fontNames = {
  geist: 'Geist',
  system: __('System', 'collections-dashboard'),
  humanist: __('Humanist', 'collections-dashboard'),
  serif: __('Serif', 'collections-dashboard'),
  typewriter: __('Typewriter', 'collections-dashboard'),
  roboto: 'Roboto',
} as const;
const sizes = Object.fromEntries(textSizes.map((value) => [String(value), sprintf(/* translators: %d: a number of pixels */ __('%d px', 'collections-dashboard'), value)])) as Record<string, string>;

/** CSS variable names for the colours, as src/design/tokens.ts prints them. */
const colorVariableNames = Object.keys(lightColor).map((token) => `--wpc-${token.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}`);
const radiusVariableNames = ['tag', 'item', 'control', 'panel', 'dialog'].map((token) => `--wpc-radius-${token}`);

/** What the form starts from: the saved theme, with the older accent setting as colours. */
const startingTheme = (theme: unknown) => withoutAccent(cleanThemeSettings(theme));

/** Sends the theme and CSS being chosen to the app in the frame (src/design/AppTheme.tsx), which shows them without saving. */
const usePreview = (frame: React.RefObject<HTMLIFrameElement | null>, theme: ThemeSettings, css: string | null, mode: Mode | null, login: SignInSettings, loginImage: string | null) => {
  const send = useCallback(() => {
    frame.current?.contentWindow?.postMessage({ type: 'wpcollections-preview', theme, css, mode, login, loginImage }, window.location.origin);
  }, [frame, theme, css, mode, login, loginImage]);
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
  const [saved] = useState(() => startingTheme(state.theme));
  const [theme, setTheme] = useState(saved);
  const [css, setCss] = useState(state.css);
  const [brand, setBrand] = useState<Brand>(state.brand);
  const [images, setImages] = useState(state.brandImages);
  const [templateName, setTemplateName] = useState('');
  // The preview follows the colour tab once someone opens it; before that it shows their own mode.
  const [mode, setMode] = useState<Mode | null>(null);
  const [login, setLogin] = useState(state.login);
  const [loginImage, setLoginImage] = useState(state.loginImage);
  // The preview shows the app, or the sign-in page while its settings are being changed.
  const [previewOf, setPreviewOf] = useState<'app' | 'sign-in'>('app');
  const frame = useRef<HTMLIFrameElement>(null);
  const file = useRef<HTMLInputElement>(null);
  const send = usePreview(frame, theme, state.canEditCss ? css : null, mode, login, loginImage);
  const changes = [JSON.stringify(theme) !== JSON.stringify(saved), css !== state.css, JSON.stringify(brand) !== JSON.stringify(state.brand), JSON.stringify(login) !== JSON.stringify(state.login)].filter(Boolean).length;
  const save = useAdminChange(() => adminRequest<Told>('PUT', '/admin/appearance', state.canEditCss ? { theme, brand, login, css } : { theme, brand, login: { ...login, css: state.login.css } }));
  const saveTemplate = useAdminChange((name: string) => adminRequest<Told>('POST', '/admin/appearance/templates', { name, theme, css: state.canEditCss ? css : '' }));
  const deleteTemplate = useAdminChange((id: string) => adminRequest<Told>('DELETE', `/admin/appearance/templates/${id}`));
  const change = (next: Partial<ThemeSettings>) => setTheme((current) => ({ ...current, ...next }));
  const apply = (template: { theme: unknown; css: string }) => {
    setTheme(startingTheme(template.theme));
    if (state.canEditCss) {
      setCss(template.css);
    }
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();
    save.mutate(undefined, {
      onSuccess: (answer) => {
        tell(answer.message);
        // The sidebar's name and logo come with the app's start data: load the preview again to show them.
        frame.current?.contentWindow?.location.reload();
      },
      onError: tellProblem,
    });
  };

  const importFile = async (chosen: File | undefined) => {
    if (!chosen) {
      return;
    }
    const template = readTemplateFile(await chosen.text());
    if (!template) {
      tellProblem(new Error(__('This file is not a Collections template.', 'collections-dashboard')));
      return;
    }
    apply(template);
    setTemplateName(template.name);
    tell(__('Template loaded. Check the preview, then save.', 'collections-dashboard'));
  };

  return (
    <Columns>
      <form onSubmit={submit}>
        <AdminSection title={__('Template', 'collections-dashboard')} labelId="wpc-theme" text={__('Sets the colours, font and shape together. Change any of them below; the text size, logo and custom CSS stay.', 'collections-dashboard')}>
          <TemplateGallery presets={state.presets} theme={theme} onChoose={setTheme} />
        </AdminSection>

        <AdminSection title={__('Your templates', 'collections-dashboard')} labelId="wpc-templates" text={__('Keep the look you made under a name, or bring one from another site as a file.', 'collections-dashboard')}>
          {state.templates.length > 0 && (
            <SavedList>
              {state.templates.map((template) => (
                <SavedItem key={template.id}>
                  <Typography variant="body2" component="span" noWrap>
                    {template.name}
                  </Typography>
                  <ThemeSwatch theme={cleanThemeSettings(template.theme)} />
                  <Button size="small" onClick={() => apply(template)}>
                    {__('Use', 'collections-dashboard')}
                  </Button>
                  <Tooltip title={__('Download as a file', 'collections-dashboard')}>
                    <IconButton size="small" onClick={() => downloadTemplate({ name: template.name, theme: cleanThemeSettings(template.theme), css: template.css })} aria-label={sprintf(/* translators: %s: template name */ __('Download %s', 'collections-dashboard'), template.name)}>
                      <DownloadIcon fontSize="small" />
                    </IconButton>
                  </Tooltip>
                  <Tooltip title={__('Delete', 'collections-dashboard')}>
                    <IconButton
                      size="small"
                      onClick={() => deleteTemplate.mutate(template.id, { onSuccess: (answer) => tell(answer.message), onError: tellProblem })}
                      aria-label={sprintf(/* translators: %s: template name */ __('Delete %s', 'collections-dashboard'), template.name)}
                    >
                      <DeleteIcon fontSize="small" />
                    </IconButton>
                  </Tooltip>
                </SavedItem>
              ))}
            </SavedList>
          )}
          <Row>
            <TextField size="small" label={__('Template name', 'collections-dashboard')} value={templateName} onChange={(event) => setTemplateName(event.target.value)} />
            <Button
              disabled={templateName.trim() === '' || saveTemplate.isPending}
              onClick={() => saveTemplate.mutate(templateName.trim(), { onSuccess: (answer) => tell(answer.message), onError: tellProblem })}
            >
              {__('Save as template', 'collections-dashboard')}
            </Button>
          </Row>
          <Row>
            <Button size="small" variant="text" onClick={() => downloadTemplate({ name: templateName.trim() || __('Collections template', 'collections-dashboard'), theme, css: state.canEditCss ? css : '' })}>
              {__('Download this look as a file', 'collections-dashboard')}
            </Button>
            <Button size="small" variant="text" onClick={() => file.current?.click()}>
              {__('Load a template file', 'collections-dashboard')}
            </Button>
            <input ref={file} type="file" accept="application/json,.json" hidden onChange={(event) => (void importFile(event.target.files?.[0]), (event.target.value = ''))} />
          </Row>
        </AdminSection>

        <AdminSection title={__('Colours', 'collections-dashboard')} labelId="wpc-colours" text={__('Six colours set the look; the shades in between follow them. Light and dark mode each have their own.', 'collections-dashboard')}>
          <ColorEditor theme={theme} mode={mode ?? 'light'} onMode={setMode} onChange={(colors) => change({ colors })} />
        </AdminSection>

        <AdminSection title={__('Type and shape', 'collections-dashboard')} labelId="wpc-type">
          <Choices>
            <Options label={__('Font', 'collections-dashboard')} value={theme.font} options={fontNames} onChange={(font) => change({ font })} render={(font, label) => <FontName family={fontFamilies[font]}>{label}</FontName>} />
            <Typography variant="body2" color="textSecondary">
              {__('None of these is downloaded: Geist comes with Collections, the others are on people’s computers, or one like it is.', 'collections-dashboard')}
            </Typography>
            <Options label={__('Text size', 'collections-dashboard')} value={String(theme.textSize)} options={sizes} onChange={(value) => change({ textSize: Number(value) as ThemeSettings['textSize'] })} />
            <Options label={__('Headings', 'collections-dashboard')} value={theme.headings} options={headings} onChange={(value) => change({ headings: value })} />
            <Options label={__('Corners', 'collections-dashboard')} value={theme.corners} options={corners} onChange={(value) => change({ corners: value })} />
            <Options label={__('Density', 'collections-dashboard')} value={theme.density} options={densities} onChange={(value) => change({ density: value })} />
            <Options label={__('Style', 'collections-dashboard')} value={theme.style} options={styles} onChange={(value) => change({ style: value })} />
          </Choices>
        </AdminSection>

        <AdminSection title={__('Logo and name', 'collections-dashboard')} labelId="wpc-brand" text={__('At the top of the sidebar, linking to the website.', 'collections-dashboard')}>
          <BrandPicker brand={brand} images={images} site={state.site} onChange={(next, nextImages) => (setBrand(next), setImages(nextImages))} />
        </AdminSection>

        <AdminSection
          title={__('Sign-in page', 'collections-dashboard')}
          labelId="wpc-sign-in"
          text={__('Where people sign in to Collections, in the template’s colours, font and logo.', 'collections-dashboard')}
          aside={
            <Button size="small" variant="text" onClick={() => setPreviewOf(previewOf === 'app' ? 'sign-in' : 'app')}>
              {previewOf === 'app' ? __('Show it in the preview', 'collections-dashboard') : __('Show the app in the preview', 'collections-dashboard')}
            </Button>
          }
        >
          <SignInEditor login={login} image={loginImage} fontNames={fontNames} canEditCss={state.canEditCss} onChange={(next, image) => (setLogin(next), setLoginImage(image))} />
        </AdminSection>

        <AdminSection
          title={__('Custom CSS', 'collections-dashboard')}
          labelId="wpc-css"
          text={
            <>
              {__('Added after the app’s own styles. Every colour and corner is a CSS variable; set them under', 'collections-dashboard')} <code>[data-color-scheme="dark"]</code> {__('for dark mode.', 'collections-dashboard')}{' '}
              <Link href={themesDoc} target="_blank" rel="noreferrer">
                {__('How to change the look, with examples', 'collections-dashboard')}
              </Link>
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
            <Typography variant="body2">{__('Only people who may edit CSS on this site can change it.', 'collections-dashboard')}</Typography>
          )}
          <details>
            <Typography component="summary" variant="body2">
              {__('The variables', 'collections-dashboard')}
            </Typography>
            <Variables>
              {[...colorVariableNames, ...radiusVariableNames].map((name) => (
                <li key={name}>{name}</li>
              ))}
            </Variables>
          </details>
        </AdminSection>

        <SaveBar isDirty={changes > 0}>
          <Typography variant="body2" component="span" role="status">
            {changes > 0
              ? sprintf(/* translators: %d: number of changed parts: theme, CSS, logo and name */ _n('%d change not saved', '%d changes not saved', changes, 'collections-dashboard'), changes)
              : __('Everything is saved.', 'collections-dashboard')}
          </Typography>
          <Button onClick={() => setTheme(startingTheme(undefined))}>{__('Default look', 'collections-dashboard')}</Button>
          <Button type="submit" variant="contained" disabled={changes === 0 || save.isPending}>
            {__('Save appearance', 'collections-dashboard')}
          </Button>
        </SaveBar>
      </form>
      <Preview>
        <iframe
          ref={frame}
          src={previewOf === 'app' ? state.previewUrl : state.signInPreviewUrl}
          title={previewOf === 'app' ? __('Preview of Collections', 'collections-dashboard') : __('Preview of the sign-in page', 'collections-dashboard')}
          onLoad={send}
        />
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
    <AdminScreen title={__('Appearance', 'collections-dashboard')} intro={__('How Collections looks for everyone who signs in. The preview changes while you choose; others see it once you save.', 'collections-dashboard')}>
      {appearance.data.changedByCode && (
        <Alert severity="info">{__('Code on this site changes the theme with the wpcollections_theme filter, so the app may look different from what is chosen here.', 'collections-dashboard')}</Alert>
      )}
      <AppearanceForm state={appearance.data} />
    </AdminScreen>
  );
};
