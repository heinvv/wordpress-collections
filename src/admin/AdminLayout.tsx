import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import CheckIcon from '@mui/icons-material/Check';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useLayoutEffect, useRef, useState, type ReactNode } from 'react';
import { adminConfig } from './adminApi';
import { HeaderSaveContext, useWarnBeforeLeaving, type HeaderSave } from './headerSave';
import { DashboardLogo } from './DashboardLogo';
import { BAR_HEIGHT, Eyebrow, HeaderActions, Logo, PageName, Screen, Section, SectionText, SectionTop, Separator, Status, Sticky, TitleBlock, UnsavedDot } from './AdminLayout.styles';

/** The name of the Collections page in wp-admin, shown in the bar after the logo. */
const pageName = () =>
  ({
    setup: __('Setup', 'collections-dashboard'),
    appearance: __('Appearance', 'collections-dashboard'),
    'sign-in': __('Sign-in page', 'collections-dashboard'),
    permissions: __('Permissions', 'collections-dashboard'),
  })[adminConfig.screen ?? 'setup'];

const statusText = (changes: HeaderSave['changes']) =>
  typeof changes === 'number' ? sprintf(/* translators: %d: number of unsaved parts */ _n('%d change not saved', '%d changes not saved', changes, 'collections-dashboard'), changes) : __('Changes not saved', 'collections-dashboard');

/**
 * The bar at the top of every Collections screen in wp-admin. It stays in view: the logo, the name
 * of the page, and, for a screen that saves, whether everything is saved, with Discard and Save.
 */
const AdminBar = ({ save }: { save: HeaderSave | null }) => {
  const isDirty = Boolean(save?.changes);
  const bar = useRef<HTMLElement>(null);
  // Whatever else sticks on the screen, such as Setup's tabs, sits under the bar: tell it how tall the bar is now.
  useLayoutEffect(() => {
    const element = bar.current;
    if (!element) {
      return;
    }
    const measure = () => document.documentElement.style.setProperty(BAR_HEIGHT, `${element.offsetHeight}px`);
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(element);
    return () => observer.disconnect();
  }, []);
  return (
    <Sticky ref={bar} isDirty={isDirty}>
      <Logo>
        <DashboardLogo label={__('Collections Dashboard', 'collections-dashboard')} />
      </Logo>
      <Separator aria-hidden>/</Separator>
      <PageName>{pageName()}</PageName>
      {save && (
        <HeaderActions>
          <Status role="status" isDirty={isDirty}>
            {isDirty ? (
              <>
                <UnsavedDot aria-hidden />
                {statusText(save.changes)}
              </>
            ) : (
              <>
                <CheckIcon fontSize="inherit" aria-hidden />
                {__('All changes saved', 'collections-dashboard')}
              </>
            )}
          </Status>
          {isDirty && save.discard && <Button onClick={save.discard}>{__('Discard', 'collections-dashboard')}</Button>}
          <Button variant="contained" color={isDirty ? 'warning' : 'primary'} disabled={!isDirty || save.isSaving} onClick={save.save}>
            {save.label ?? __('Save changes', 'collections-dashboard')}
          </Button>
        </HeaderActions>
      )}
    </Sticky>
  );
};

/** A settings screen in wp-admin: the bar, its title and a line about it, which scroll away, and its sections. */
export const AdminScreen = ({ title, intro, before, children }: { title: string; intro?: ReactNode; before?: ReactNode; children: ReactNode }) => {
  const [save, setSave] = useState<HeaderSave | null>(null);
  useWarnBeforeLeaving(Boolean(save?.changes));
  return (
    <HeaderSaveContext.Provider value={setSave}>
      <AdminBar save={save} />
      <Screen>
        <TitleBlock>
          {before}
          <Eyebrow>{__('Settings', 'collections-dashboard')}</Eyebrow>
          <Typography variant="h1">{title}</Typography>
          {intro && (
            <Typography color="textSecondary" component="div">
              {intro}
            </Typography>
          )}
        </TitleBlock>
        {children}
      </Screen>
    </HeaderSaveContext.Provider>
  );
};

/** A panel with a heading, a line about it, something beside the heading, and its content. */
export const AdminSection = ({ title, text, aside, children, labelId }: { title: string; text?: ReactNode; aside?: ReactNode; children?: ReactNode; labelId?: string }) => (
  <Section aria-labelledby={labelId}>
    <SectionTop>
      <SectionText>
        <Typography variant="h2" id={labelId}>
          {title}
        </Typography>
        {text && (
          <Typography variant="body2" color="textSecondary" component="div">
            {text}
          </Typography>
        )}
      </SectionText>
      {aside}
    </SectionTop>
    {children}
  </Section>
);
