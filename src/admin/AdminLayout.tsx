import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import CheckIcon from '@mui/icons-material/Check';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState, type ReactNode } from 'react';
import { adminConfig } from './adminApi';
import { HeaderSaveContext, useWarnBeforeLeaving, type HeaderSave } from './headerSave';
import { Bar, HeaderActions, Mark, Nav, NavLink, Screen, Section, SectionText, SectionTop, Status, Sticky, TitleRow, UnsavedDot } from './AdminLayout.styles';

/** The Collections pages in wp-admin, as tabs in every screen's header. */
const pages = () =>
  [
    { screen: 'setup', label: __('Setup', 'collections-dashboard'), url: adminConfig.urls?.setup },
    { screen: 'appearance', label: __('Appearance', 'collections-dashboard'), url: adminConfig.urls?.appearance },
    { screen: 'permissions', label: __('Permissions', 'collections-dashboard'), url: adminConfig.urls?.permissions },
  ] as const;

const statusText = (changes: HeaderSave['changes']) =>
  typeof changes === 'number' ? sprintf(/* translators: %d: number of unsaved parts */ _n('%d change not saved', '%d changes not saved', changes, 'collections-dashboard'), changes) : __('Changes not saved', 'collections-dashboard');

/**
 * The header of every Collections screen in wp-admin. It stays in view: the title, the pages
 * as tabs, and, for a screen that saves, whether everything is saved, with Discard and Save.
 */
const AdminHeader = ({ title, before, save }: { title: string; before?: ReactNode; save: HeaderSave | null }) => {
  const isDirty = Boolean(save?.changes);
  return (
    <Sticky isDirty={isDirty}>
      {before}
      <Bar>
        <Mark aria-hidden>C</Mark>
        <TitleRow>
          <Typography variant="h1">{title}</Typography>
          {isDirty && <UnsavedDot aria-hidden />}
        </TitleRow>
        {save && (
          <HeaderActions>
            <Status role="status" isDirty={isDirty}>
              {isDirty ? (
                statusText(save.changes)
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
      </Bar>
      <Nav aria-label={__('Collections settings', 'collections-dashboard')}>
        {pages().map((page) => (
          <NavLink key={page.screen} href={page.url} aria-current={adminConfig.screen === page.screen ? 'page' : undefined}>
            {page.label}
          </NavLink>
        ))}
      </Nav>
    </Sticky>
  );
};

/** A settings screen in wp-admin: its header, a line about it, and its sections. */
export const AdminScreen = ({ title, intro, before, children }: { title: string; intro?: ReactNode; before?: ReactNode; children: ReactNode }) => {
  const [save, setSave] = useState<HeaderSave | null>(null);
  useWarnBeforeLeaving(Boolean(save?.changes));
  return (
    <HeaderSaveContext.Provider value={setSave}>
      <AdminHeader title={title} before={before} save={save} />
      <Screen>
        {intro && (
          <Typography color="textSecondary" component="div">
            {intro}
          </Typography>
        )}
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
