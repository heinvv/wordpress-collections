import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import IconButton from '@mui/material/IconButton';
import Link from '@mui/material/Link';
import Tab from '@mui/material/Tab';
import Tabs from '@mui/material/Tabs';
import TextField from '@mui/material/TextField';
import Tooltip from '@mui/material/Tooltip';
import Typography from '@mui/material/Typography';
import DeleteIcon from '@mui/icons-material/DeleteOutlined';
import DownloadIcon from '@mui/icons-material/FileDownloadOutlined';
import { __, _x, sprintf } from '@wordpress/i18n';
import { useRef, useState, type FormEvent } from 'react';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { cleanThemeSettings, fonts as fontFamilies, textSizes, withoutAccent, type Mode, type ThemeSettings } from '../design/themes';
import { lightColor } from '../design/tokens';
import { adminConfig, adminRequest, useAdminChange, useAppearance, type AppearanceState, type Brand, type SlotContent, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Row } from './AdminLayout.styles';
import { BrandPicker } from './appearance/BrandPicker';
import { PlacesEditor } from './appearance/SlotContentEditor';
import { Options } from './appearance/Options';
import { useHeaderSave } from './headerSave';
import { fontNames } from './appearance/fontNames';
import { usePreview } from './appearance/usePreview';
import { ColorEditor } from './appearance/ColorEditor';
import { TemplateGallery, ThemeSwatch } from './appearance/TemplateGallery';
import { AppearanceTabs, Choices, Columns, CssEditor, FontName, Preview, SavedItem, SavedList, Variables } from './AppearanceScreen.styles';
import { downloadTemplate, readTemplateFile } from './templateFile';

const themesDoc = 'https://github.com/heinvv/wordpress-collections/blob/main/docs/THEMES.md';

const corners = { square: __('Square', 'collections-dashboard'), default: _x('Default', 'corners', 'collections-dashboard'), round: __('Round', 'collections-dashboard') } as const;
const densities = { comfortable: __('Comfortable', 'collections-dashboard'), compact: __('Compact', 'collections-dashboard') } as const;
const headings = { regular: _x('Regular', 'headings', 'collections-dashboard'), bold: __('Bold', 'collections-dashboard') } as const;
const menuIconNames = { shown: __('Show', 'collections-dashboard'), hidden: __('Hide', 'collections-dashboard') } as const;
const menuGroupNames = { open: __('Always open', 'collections-dashboard'), collapsible: __('Open and close', 'collections-dashboard') } as const;
const sidebarWidthNames = { narrow: __('Narrow', 'collections-dashboard'), default: _x('Default', 'sidebar width', 'collections-dashboard'), wide: __('Wide', 'collections-dashboard') } as const;
const headerNames = { plain: __('Plain', 'collections-dashboard'), tinted: __('Tinted', 'collections-dashboard'), line: __('With a line', 'collections-dashboard') } as const;
const sidebarColourNames = { page: __('Like the page', 'collections-dashboard'), own: __('Own colours', 'collections-dashboard') } as const;
const sidebarColourTokens = ['sidebar', 'sidebarText', 'sidebarSelected'] as const;
const phoneMenuNames = { 'menu-button': __('Menu button', 'collections-dashboard'), 'tab-bar': __('Tab bar at the bottom', 'collections-dashboard') } as const;
const layoutNames = { 'sidebar-left': __('Left', 'collections-dashboard'), 'sidebar-right': __('Right', 'collections-dashboard'), 'top-bar': __('Top bar', 'collections-dashboard'), 'icon-rail': __('Icon rail', 'collections-dashboard') } as const;
const styles = { flat: __('Flat, with lines', 'collections-dashboard'), material: __('Material, raised', 'collections-dashboard') } as const;
const sizes = Object.fromEntries(textSizes.map((value) => [String(value), sprintf(/* translators: %d: a number of pixels */ __('%d px', 'collections-dashboard'), value)])) as Record<string, string>;

const colorVariableNames = Object.keys(lightColor).map((token) => `--wpc-${token.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}`);
const radiusVariableNames = ['tag', 'item', 'control', 'panel', 'dialog'].map((token) => `--wpc-radius-${token}`);

const themeWithAccentAsColours = (theme: unknown) => withoutAccent(cleanThemeSettings(theme));

const appearanceTabs = { look: __('Look', 'collections-dashboard'), places: __('Places in the app', 'collections-dashboard'), css: __('Custom CSS', 'collections-dashboard') } as const;
type AppearanceTab = keyof typeof appearanceTabs;

const isAppearanceTab = (name: string): name is AppearanceTab => Object.hasOwn(appearanceTabs, name);

const tabInAddress = (): AppearanceTab => {
  const name = window.location.hash.slice(1);
  return isAppearanceTab(name) ? name : 'look';
};

const showTabInAddress = (tab: AppearanceTab) => window.history.replaceState(null, '', tab === 'look' ? window.location.pathname + window.location.search : `#${tab}`);

const AppearanceForm = ({ state }: { state: AppearanceState }) => {
  const { tell, tellProblem } = useMessages();
  const [saved] = useState(() => themeWithAccentAsColours(state.theme));
  const [theme, setTheme] = useState(saved);
  const [css, setCss] = useState(state.css);
  const [brand, setBrand] = useState<Brand>(state.brand);
  const [images, setImages] = useState(state.brandImages);
  const [slotContent, setSlotContent] = useState<SlotContent>(state.slotContent);
  const [slotContentLogo, setSlotContentLogo] = useState(state.slotContentLogo);
  const [templateName, setTemplateName] = useState('');
  const [previewMode, setPreviewMode] = useState<Mode | null>(null);
  const [tab, setTab] = useState<AppearanceTab>(tabInAddress);
  const frame = useRef<HTMLIFrameElement>(null);
  const file = useRef<HTMLInputElement>(null);
  const send = usePreview(frame, theme, state.canEditCss ? css : null, previewMode, state.login, state.loginImage);
  const changes = [JSON.stringify(theme) !== JSON.stringify(saved), css !== state.css, JSON.stringify(brand) !== JSON.stringify(state.brand), JSON.stringify(slotContent) !== JSON.stringify(state.slotContent)].filter(Boolean).length;
  const appearanceToSave = state.canEditCss ? { theme, brand, slotContent, css } : { theme, brand, slotContent };
  const save = useAdminChange(() => adminRequest<Told>('PUT', '/admin/appearance', appearanceToSave));
  const saveTemplate = useAdminChange((name: string) => adminRequest<Told>('POST', '/admin/appearance/templates', { name, theme, css: state.canEditCss ? css : '' }));
  const deleteTemplate = useAdminChange((id: string) => adminRequest<Told>('DELETE', `/admin/appearance/templates/${id}`));
  const change = (next: Partial<ThemeSettings>) => setTheme((current) => ({ ...current, ...next }));
  const apply = (template: { theme: unknown; css: string }) => {
    setTheme(themeWithAccentAsColours(template.theme));
    if (state.canEditCss) {
      setCss(template.css);
    }
  };

  const discard = () => {
    setTheme(saved);
    setCss(state.css);
    setBrand(state.brand);
    setImages(state.brandImages);
    setSlotContent(state.slotContent);
    setSlotContentLogo(state.slotContentLogo);
  };
  const reloadPreview = () => frame.current?.contentWindow?.location.reload();
  const store = () =>
    save.mutate(undefined, {
      onSuccess: (answer) => {
        tell(answer.message);
        reloadPreview();
      },
      onError: tellProblem,
    });
  useHeaderSave({ changes, isSaving: save.isPending, save: store, discard, label: __('Save appearance', 'collections-dashboard') });

  const submit = (event: FormEvent) => {
    event.preventDefault();
    if (changes > 0) {
      store();
    }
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

  const chooseTab = (next: AppearanceTab) => {
    setTab(next);
    showTabInAddress(next);
  };

  return (
    <>
      <AppearanceTabs>
        <Tabs value={tab} onChange={(_event, next: AppearanceTab) => chooseTab(next)} variant="scrollable" aria-label={__('Parts of the appearance', 'collections-dashboard')}>
          {Object.entries(appearanceTabs).map(([name, label]) => (
            <Tab key={name} value={name} label={label} id={`wpc-appearance-tab-${name}`} aria-controls="wpc-appearance-panel" />
          ))}
        </Tabs>
      </AppearanceTabs>
      <Columns>
        <form onSubmit={submit} id="wpc-appearance-panel" role="tabpanel" aria-labelledby={`wpc-appearance-tab-${tab}`}>
          {tab === 'look' && (
            <>
              <AdminSection
                title={__('Template', 'collections-dashboard')}
                labelId="wpc-theme"
                text={__('Sets the colours, font and shape together. Change any of them below; the text size, logo and custom CSS stay.', 'collections-dashboard')}
                aside={
                  <Button size="small" variant="text" onClick={() => setTheme(themeWithAccentAsColours(undefined))}>
                    {__('Default look', 'collections-dashboard')}
                  </Button>
                }
              >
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
                <ColorEditor theme={theme} mode={previewMode ?? 'light'} onMode={setPreviewMode} onChange={(colors) => change({ colors })} />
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

              <AdminSection title={__('Layout', 'collections-dashboard')} labelId="wpc-layout">
                <Choices>
                  <Options label={__('Menu', 'collections-dashboard')} value={theme.layout} options={layoutNames} onChange={(layout) => change({ layout })} />
                  <Options label={__('Menu on a phone', 'collections-dashboard')} value={theme.phoneMenu} options={phoneMenuNames} onChange={(phoneMenu) => change({ phoneMenu })} />
                  <Options label={__('Sidebar width', 'collections-dashboard')} value={theme.sidebarWidth} options={sidebarWidthNames} onChange={(sidebarWidth) => change({ sidebarWidth })} />
                  <Options label={__('Header', 'collections-dashboard')} value={theme.header} options={headerNames} onChange={(header) => change({ header })} />
                </Choices>
              </AdminSection>

              <AdminSection title={__('Menu', 'collections-dashboard')} labelId="wpc-menu">
                <Choices>
                  <Options label={__('Icons in the menu', 'collections-dashboard')} value={theme.menuIcons} options={menuIconNames} onChange={(menuIcons) => change({ menuIcons })} />
                  <Options label={__('Groups in the menu', 'collections-dashboard')} value={theme.menuGroups} options={menuGroupNames} onChange={(menuGroups) => change({ menuGroups })} />
                </Choices>
              </AdminSection>

              <AdminSection title={__('Sidebar colours', 'collections-dashboard')} labelId="wpc-sidebar-colours">
                <Choices>
                  <Options label={__('Sidebar', 'collections-dashboard')} value={theme.sidebarColors} options={sidebarColourNames} onChange={(sidebarColors) => change({ sidebarColors })} />
                </Choices>
                {theme.sidebarColors === 'own' && <ColorEditor theme={theme} mode={previewMode ?? 'light'} onMode={setPreviewMode} onChange={(colors) => change({ colors })} only={sidebarColourTokens} />}
              </AdminSection>

              <AdminSection title={__('Logo and name', 'collections-dashboard')} labelId="wpc-brand" text={__('At the top of the sidebar, linking to the website.', 'collections-dashboard')}>
                <BrandPicker brand={brand} images={images} site={state.site} onChange={(next, nextImages) => (setBrand(next), setImages(nextImages))} />
              </AdminSection>

              <AdminSection
                title={__('Sign-in page', 'collections-dashboard')}
                labelId="wpc-sign-in"
                text={__('Where people sign in to Collections takes the template’s colours, font and logo. Its picture, texts and layout have a page of their own.', 'collections-dashboard')}
                aside={
                  <Button size="small" variant="outlined" href={adminConfig.urls?.signIn}>
                    {__('Edit the sign-in page', 'collections-dashboard')}
                  </Button>
                }
              />
            </>
          )}
          {tab === 'places' && (
            <AdminSection title={__('Places in the app', 'collections-dashboard')} labelId="wpc-places" text={__('Put a short text, a link or a picture in a place in the app, such as a support line at the bottom of every screen. No code needed. The preview shows it once you save.', 'collections-dashboard')}>
              <PlacesEditor content={slotContent} logo={slotContentLogo} onChange={(next, logo) => (setSlotContent(next), setSlotContentLogo(logo))} />
            </AdminSection>
          )}
          {tab === 'css' && (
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
          )}
        </form>
        <Preview>
          <iframe
            ref={frame}
            src={state.previewUrl}
            title={__('Preview of Collections', 'collections-dashboard')}
            onLoad={send}
          />
        </Preview>
      </Columns>
    </>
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
