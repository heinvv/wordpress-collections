import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import CheckIcon from '@mui/icons-material/Check';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useLayoutEffect, useRef, useState, type ReactNode } from 'react';
import { adminConfig } from './adminApi';
import { HeaderSaveContext, useWarnBeforeLeaving, type HeaderSave } from './headerSave';
import { DashboardLogo } from './DashboardLogo';
import { GuideResumeCard } from './GuideResumeCard';
import { BAR_HEIGHT, Eyebrow, HeaderActions, Logo, PageName, Screen, Section, SectionText, SectionTop, Separator, Status, Sticky, TitleBlock, UnsavedDot } from './AdminLayout.styles';

const pageName = () =>
  ({
    setup: __('Setup', 'collections-dashboard'),
    appearance: __('Appearance', 'collections-dashboard'),
    'sign-in': __('Sign-in page', 'collections-dashboard'),
    permissions: __('Permissions', 'collections-dashboard'),
    guide: __('Setup guide', 'collections-dashboard'),
  })[adminConfig.screen ?? 'setup'];

const statusText = (changes: HeaderSave['changes']) =>
  typeof changes === 'number' ? sprintf(/* translators: %d: number of unsaved parts */ _n('%d change not saved', '%d changes not saved', changes, 'collections-dashboard'), changes) : __('Changes not saved', 'collections-dashboard');

const AdminBar = ({ save }: { save: HeaderSave | null }) => {
  const isDirty = Boolean(save?.changes);
  const bar = useRef<HTMLElement>(null);
  useLayoutEffect(() => {
    const element = bar.current;
    if (!element) {
      return;
    }
    const publishBarHeight = () => document.documentElement.style.setProperty(BAR_HEIGHT, `${element.offsetHeight}px`);
    publishBarHeight();
    const observer = new ResizeObserver(publishBarHeight);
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

export const AdminScreen = ({ title, intro, before, children }: { title: string; intro?: ReactNode; before?: ReactNode; children: ReactNode }) => {
  const [save, setSave] = useState<HeaderSave | null>(null);
  useWarnBeforeLeaving(Boolean(save?.changes));
  return (
    <HeaderSaveContext.Provider value={setSave}>
      <AdminBar save={save} />
      <Screen>
        {adminConfig.screen !== 'guide' && <GuideResumeCard />}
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
