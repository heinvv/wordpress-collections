import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import Link from '@mui/material/Link';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import type { FormEvent } from 'react';
import { fonts } from '../design/themes';
import { color } from '../design/tokens';
import type { SignInPageData } from './signInConfig';
import { Between, Brand, Form, Heading, Page, Panel, Picture, Titles, type Fill } from './SignInPage.styles';

/** The colour or picture behind the form. */
const fillOf = ({ settings, image }: Pick<SignInPageData, 'settings' | 'image'>): Fill => {
  if (settings.background === 'image' && image) {
    return { backgroundColor: color.sidebar, backgroundImage: `url("${encodeURI(image)}")` };
  }
  return { backgroundColor: settings.background === 'color' && settings.backgroundColor ? settings.backgroundColor : color.sidebar };
};

/**
 * The sign-in page (includes/SignInPage.php): a plain form that posts to wp-login.php, in the
 * app's theme. `fontFamily` is the theme's font, for when the page has none of its own.
 */
export const SignInPage = ({ page, fontFamily }: { page: SignInPageData; fontFamily: string }) => {
  const { settings, site } = page;
  const split = settings.layout === 'split';
  const fill = fillOf(page);
  const preview = (event: FormEvent) => page.preview && event.preventDefault();

  return (
    <Page fill={fill} isSplit={split} family={settings.font ? fonts[settings.font] : fontFamily}>
      {split && <Picture fill={fill} aria-hidden />}
      <Panel isSplit={split}>
        <Brand href={site.url}>
          {site.icon ? (
            <>
              <img src={site.icon} alt="" data-mode="light" />
              <img src={site.iconDark ?? site.icon} alt="" data-mode="dark" />
            </>
          ) : (
            <span aria-hidden>{site.name.charAt(0).toUpperCase()}</span>
          )}
          <span>{site.name}</span>
        </Brand>
        <Titles>
          <Heading size={settings.headingSize}>{settings.heading || __('Welcome back', 'collections-dashboard')}</Heading>
          <Typography color="textSecondary">
            {settings.text || __('Sign in to edit the website’s content.', 'collections-dashboard')}
          </Typography>
        </Titles>
        {page.failed && (
          <Alert severity="error" role="alert">
            {__('That username or password is not right. Try again, or ask for a new password.', 'collections-dashboard')}
          </Alert>
        )}
        <Form method="post" action={page.action} onSubmit={preview}>
          <input type="hidden" name="redirect_to" value={page.redirectTo} />
          <input type="hidden" name={page.field} value="1" />
          <TextField
            name="log"
            label={__('Email or username', 'collections-dashboard')}
            defaultValue={page.login}
            autoComplete="username"
            required
            autoFocus={!page.preview && !page.login}
            fullWidth
            slotProps={{ htmlInput: { autoCapitalize: 'none', spellCheck: false } }}
          />
          <TextField name="pwd" type="password" label={__('Password', 'collections-dashboard')} autoComplete="current-password" required autoFocus={!page.preview && page.login !== ''} fullWidth />
          <Between>
            <FormControlLabel control={<Checkbox name="rememberme" value="forever" />} label={__('Keep me signed in', 'collections-dashboard')} />
            <Link href={page.lostPasswordUrl}>{__('Forgot your password?', 'collections-dashboard')}</Link>
          </Between>
          <Button type="submit" variant="contained" size="large" fullWidth>
            {__('Sign in', 'collections-dashboard')}
          </Button>
        </Form>
      </Panel>
    </Page>
  );
};
