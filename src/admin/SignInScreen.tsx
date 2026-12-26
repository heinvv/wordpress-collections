import Alert from '@mui/material/Alert';
import { __ } from '@wordpress/i18n';
import { useRef, useState, type FormEvent } from 'react';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { cleanThemeSettings, withoutAccent } from '../design/themes';
import { adminConfig, adminRequest, useAdminChange, useAppearance, type AppearanceState, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { fontNames } from './appearance/fontNames';
import { SignInEditor } from './appearance/SignInEditor';
import { usePreview } from './appearance/usePreview';
import { Columns, Preview } from './AppearanceScreen.styles';
import { useHeaderSave } from './headerSave';

const SignInForm = ({ state }: { state: AppearanceState }) => {
  const { tell, tellProblem } = useMessages();
  const [login, setLogin] = useState(state.login);
  const [image, setImage] = useState(state.loginImage);
  const frame = useRef<HTMLIFrameElement>(null);
  // The page takes the saved template's colours, font and logo: those are chosen on Appearance.
  const send = usePreview(frame, withoutAccent(cleanThemeSettings(state.theme)), state.canEditCss ? state.css : null, null, login, image);
  const changes = JSON.stringify(login) !== JSON.stringify(state.login) ? 1 : 0;
  // The theme goes along as it is saved; the brand and the app's CSS are left out, so they stay.
  const save = useAdminChange(() => adminRequest<Told>('PUT', '/admin/appearance', { theme: state.theme, login: state.canEditCss ? login : { ...login, css: state.login.css } }));
  const discard = () => {
    setLogin(state.login);
    setImage(state.loginImage);
  };
  const store = () => save.mutate(undefined, { onSuccess: (answer) => tell(answer.message), onError: tellProblem });
  useHeaderSave({ changes, isSaving: save.isPending, save: store, discard, label: __('Save sign-in page', 'collections-dashboard') });
  const submit = (event: FormEvent) => {
    event.preventDefault();
    if (changes > 0) {
      store();
    }
  };

  return (
    <Columns>
      <form onSubmit={submit}>
        <AdminSection title={__('Sign-in page', 'collections-dashboard')} labelId="wpc-sign-in" text={__('Its picture, texts and layout. The page takes the colours, font and logo of the template chosen on Appearance.', 'collections-dashboard')}>
          <SignInEditor login={login} image={image} fontNames={fontNames} canEditCss={state.canEditCss} onChange={(next, nextImage) => (setLogin(next), setImage(nextImage))} />
        </AdminSection>
      </form>
      <Preview>
        <iframe ref={frame} src={state.signInPreviewUrl} title={__('Preview of the sign-in page', 'collections-dashboard')} onLoad={send} />
      </Preview>
    </Columns>
  );
};

/** Collections → Sign-in page in wp-admin: where people sign in, beside a preview of it. */
export const SignInScreen = () => {
  const appearance = useAppearance();
  if (appearance.isError) {
    return <Problem error={appearance.error} onRetry={() => void appearance.refetch()} />;
  }
  if (!appearance.data) {
    return <Loading />;
  }
  return (
    <AdminScreen
      title={__('Sign-in page', 'collections-dashboard')}
      intro={
        <>
          {__('Where people sign in to Collections. The preview changes while you choose; others see it once you save.', 'collections-dashboard')}{' '}
          {/* translators: followed by a link to the Appearance page */ __('Colours, font and logo are set in', 'collections-dashboard')} <a href={adminConfig.urls?.appearance}>{__('Appearance', 'collections-dashboard')}</a>.
        </>
      }
    >
      {appearance.data.changedByCode && (
        <Alert severity="info">{__('Code on this site changes the theme with the wpcollections_theme filter, so the page may look different from what is chosen here.', 'collections-dashboard')}</Alert>
      )}
      <SignInForm state={appearance.data} />
    </AdminScreen>
  );
};
