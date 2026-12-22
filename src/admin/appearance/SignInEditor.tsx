import Button from '@mui/material/Button';
import FormControlLabel from '@mui/material/FormControlLabel';
import Switch from '@mui/material/Switch';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, _x, sprintf } from '@wordpress/i18n';
import type { FontChoice } from '../../design/themes';
import { headingSizes, type SignInSettings } from '../../sign-in/signInConfig';
import { Row } from '../AdminLayout.styles';
import { Choices, ColourInput, CssEditor, Logo } from '../AppearanceScreen.styles';
import { chooseImage } from './BrandPicker';
import { Options } from './Options';

/**
 * The sign-in page's settings: on or off, its layout and background, its words and type, and
 * its own CSS. It takes the template's colours, font and logo unless these change them.
 */
export const SignInEditor = ({
  login,
  image,
  fontNames,
  canEditCss,
  onChange,
}: {
  login: SignInSettings;
  image: string | null;
  fontNames: Record<FontChoice, string>;
  canEditCss: boolean;
  onChange: (login: SignInSettings, image: string | null) => void;
}) => {
  const set = (changes: Partial<SignInSettings>) => onChange({ ...login, ...changes }, image);
  const sizes = Object.fromEntries(headingSizes.map((size) => [String(size), sprintf(/* translators: %d: a number of pixels */ __('%d px', 'collections-dashboard'), size)])) as Record<string, string>;
  return (
    <Choices>
      <FormControlLabel control={<Switch checked={login.enabled} onChange={(event) => set({ enabled: event.target.checked })} />} label={__('Use the sign-in page of Collections', 'collections-dashboard')} />
      {!login.enabled && (
        <Typography variant="body2" color="textSecondary">
          {__('Off: people sign in on the WordPress login screen, and come back to Collections after.', 'collections-dashboard')}
        </Typography>
      )}
      {login.enabled && (
        <>
          <Options
            label={__('Layout', 'collections-dashboard')}
            value={login.layout}
            options={{ centred: __('Centred', 'collections-dashboard'), split: __('Split, with a picture', 'collections-dashboard') }}
            onChange={(layout) => set({ layout })}
          />
          <Options
            label={__('Background', 'collections-dashboard')}
            value={login.background}
            options={{ theme: __('Sidebar colour', 'collections-dashboard'), color: __('Another colour', 'collections-dashboard'), image: __('A picture', 'collections-dashboard') }}
            onChange={(background) => set({ background, backgroundColor: background === 'color' && !login.backgroundColor ? '#e4e4e7' : login.backgroundColor })}
          />
          {login.background === 'color' && (
            <Row>
              <ColourInput type="color" value={login.backgroundColor || '#e4e4e7'} onChange={(event) => set({ backgroundColor: event.target.value })} aria-label={__('Background colour', 'collections-dashboard')} />
              <Typography variant="code">{login.backgroundColor || '#e4e4e7'}</Typography>
            </Row>
          )}
          {login.background === 'image' && (
            <Row>
              <Logo>{image ? <img src={image} alt="" /> : '–'}</Logo>
              <Button
                size="small"
                disabled={!window.wp?.media}
                onClick={() => chooseImage(__('Background picture', 'collections-dashboard'), (id, url) => onChange({ ...login, image: id }, url), 'large')}
              >
                {image ? __('Change', 'collections-dashboard') : __('Choose a picture', 'collections-dashboard')}
              </Button>
            </Row>
          )}
          <TextField label={__('Heading', 'collections-dashboard')} value={login.heading} placeholder={__('Welcome back', 'collections-dashboard')} onChange={(event) => set({ heading: event.target.value })} slotProps={{ htmlInput: { maxLength: 80 } }} fullWidth />
          <TextField
            label={__('Line under it', 'collections-dashboard')}
            value={login.text}
            placeholder={__('Sign in to edit the website’s content.', 'collections-dashboard')}
            onChange={(event) => set({ text: event.target.value })}
            slotProps={{ htmlInput: { maxLength: 200 } }}
            fullWidth
          />
          <Options label={__('Heading size', 'collections-dashboard')} value={String(login.headingSize)} options={sizes} onChange={(size) => set({ headingSize: Number(size) as SignInSettings['headingSize'] })} />
          <Options
            label={__('Font', 'collections-dashboard')}
            value={login.font || 'theme'}
            options={{ theme: _x('Template’s', 'font', 'collections-dashboard'), ...fontNames }}
            onChange={(font) => set({ font: font === 'theme' ? '' : (font as FontChoice) })}
          />
          {canEditCss && (
            <CssEditor>
              <TextField
                multiline
                minRows={4}
                label={__('CSS for the sign-in page', 'collections-dashboard')}
                value={login.css}
                onChange={(event) => set({ css: event.target.value })}
                placeholder="main h1 { letter-spacing: 0; }"
                slotProps={{ htmlInput: { spellCheck: false } }}
                fullWidth
              />
            </CssEditor>
          )}
          <Typography variant="body2" color="textSecondary">
            {__('The form still signs people in through WordPress, so two-factor and security plugins keep working. Forgotten passwords use WordPress’s own screens.', 'collections-dashboard')}
          </Typography>
        </>
      )}
    </Choices>
  );
};
