import { configure, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { makeSetupField, renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import type { SetupCollection, SetupOverview } from './adminApi';
import { SetupScreen } from './SetupScreen';

const slowFirstRenderTimeout = 5000;
configure({ asyncUtilTimeout: slowFirstRenderTimeout });

let api: FakeApi;

const overview: SetupOverview = {
  path: 'data',
  url: 'https://example.test/data',
  home: 'https://example.test/',
  items: [
    { name: 'event', label: 'Events', enabled: true, single: false },
    { name: 'settings', label: 'Settings', enabled: false, single: true },
  ],
};

const makeCollection = (overrides: Partial<SetupCollection> = {}): SetupCollection => ({
  name: 'event',
  label: 'Events',
  enabled: true,
  single: false,
  seo: false,
  seoPlugin: 'Yoast SEO',
  fields: [
    makeSetupField('core:post_title', 'Title', { fixed: true, listable: false }),
    makeSetupField('acf:venue', 'Venue', { inList: true }),
    makeSetupField('acf:poster', 'Poster', { place: 'aside', type: 'image' }),
    makeSetupField('yoast:title', 'SEO title', { place: 'seo' }),
  ],
  entries: [
    { id: 1, title: 'Concert' },
    { id: 2, title: 'Lecture' },
  ],
  ...overrides,
});

beforeEach(() => {
  api = fakeApi();
  window.history.replaceState(null, '', '/wp-admin/admin.php?page=collections-setup');
  api.answer('GET /admin/setup', 200, overview);
  api.answer('GET /admin/setup/event', 200, makeCollection());
  api.answer('GET /admin/setup/settings', 200, makeCollection({ name: 'settings', label: 'Settings', single: true, seo: null, enabled: false, entries: [], fields: [makeSetupField('acf:phone', 'Phone')] }));
});

const openSetup = async () => {
  const rendered = renderAdmin(<SetupScreen />);
  await screen.findByRole('region', { name: 'Events' });
  return rendered;
};
const saveButton = () => screen.getByRole('button', { name: 'Save setup' });

describe('SetupScreen', () => {
  withAdminConfig('setup');

  it('opens the first collection', async () => {
    await openSetup();
    expect(screen.getByRole('tab', { name: 'Events', selected: true })).toBeInTheDocument();
    expect(screen.getByRole('tab', { name: 'Settings (off)' })).toBeInTheDocument();
  });

  it('opens the collection in the address', async () => {
    window.history.replaceState(null, '', '/wp-admin/admin.php?page=collections-setup&collection=settings');
    renderAdmin(<SetupScreen />);
    expect(await screen.findByRole('region', { name: 'Settings' })).toBeInTheDocument();
    expect(screen.queryByRole('switch', { name: /SEO tab/ })).not.toBeInTheDocument();
  });

  it('keeps the chosen collection in the address', async () => {
    const { user } = await openSetup();
    await user.click(screen.getByRole('tab', { name: 'Settings (off)' }));
    expect(await screen.findByRole('region', { name: 'Settings' })).toBeInTheDocument();
    expect(new URLSearchParams(window.location.search).get('collection')).toBe('settings');
  });

  it('says when there is nothing to set up', async () => {
    api.answer('GET /admin/setup', 200, { ...overview, items: [] });
    renderAdmin(<SetupScreen />);
    expect(await screen.findByText('There is no content to set up yet.')).toBeInTheDocument();
  });

  it('says when the setup did not load', async () => {
    api.answer('GET /admin/setup', 500, { code: 'error', message: 'Setup broke.' });
    renderAdmin(<SetupScreen />);
    expect(await screen.findByText('Setup broke.')).toBeInTheDocument();
  });

  it('says when a collection did not load', async () => {
    api.answer('GET /admin/setup/event', 500, { code: 'error', message: 'Events broke.' });
    renderAdmin(<SetupScreen />);
    expect(await screen.findByText('Events broke.')).toBeInTheDocument();
  });

  describe('address', () => {
    it('changes the address of Collections', async () => {
      api.answer('PUT /admin/setup/address', 200, { message: 'The address is now /content.', kind: 'success', path: 'content' });
      const { user } = await openSetup();
      const address = screen.getByRole('textbox', { name: 'Address of Collections' });
      expect(screen.getByRole('button', { name: 'Change address' })).toBeDisabled();
      expect(screen.queryByText('Links people saved to the old address stop working.')).not.toBeInTheDocument();
      await user.clear(address);
      await user.type(address, 'content');
      expect(screen.getByText('Links people saved to the old address stop working.')).toBeInTheDocument();
      await user.click(screen.getByRole('button', { name: 'Change address' }));

      expect(await screen.findByText('The address is now /content.')).toBeInTheDocument();
      expect(api.sent('PUT /admin/setup/address')).toEqual([{ path: 'content' }]);
    });
  });

  describe('a collection', () => {
    it('saves whether it is shown, its SEO tab, and its fields in order', async () => {
      api.answer('PUT /admin/setup/event', 200, { message: 'Setup saved.', kind: 'success' });
      const { user } = await openSetup();
      expect(saveButton()).toBeDisabled();
      await user.click(screen.getByRole('switch', { name: 'Show Events in Collections' }));
      await user.click(screen.getByRole('switch', { name: 'SEO tab with the fields of Yoast SEO' }));
      await user.click(screen.getByRole('button', { name: 'Hide Venue from the form' }));
      await user.click(saveButton());

      expect(await screen.findByText('Setup saved.')).toBeInTheDocument();
      expect(api.sent('PUT /admin/setup/event')).toEqual([
        {
          enabled: false,
          seo: true,
          fields: [
            { id: 'core:post_title', form: true, list: false, label: '', place: 'main' },
            { id: 'acf:venue', form: false, list: true, label: '', place: 'main' },
            { id: 'acf:poster', form: true, list: false, label: '', place: 'aside' },
            { id: 'yoast:title', form: true, list: false, label: '', place: 'seo' },
          ],
          widths: { 'core:post_title': '', 'acf:venue': '', 'acf:poster': '', 'yoast:title': '' },
          sections: { 'core:post_title': '', 'acf:venue': '', 'acf:poster': '', 'yoast:title': '' },
        },
      ]);
      expect(saveButton()).toBeDisabled();
    });

    it('saves the icon chosen for the menu, or the one from WordPress again', async () => {
      api.answer('GET /admin/setup/event', 200, makeCollection({ icon: '', wordpressIcon: 'dashicons-admin-post', iconChoices: ['dashicons-calendar-alt', 'dashicons-cart'] }));
      api.answer('PUT /admin/setup/event', 200, { message: 'Setup saved.', kind: 'success' });
      const { user } = await openSetup();
      await user.click(screen.getByRole('button', { name: 'Icon in the menu' }));
      await user.click(await screen.findByRole('button', { name: 'calendar alt' }));
      await user.click(saveButton());
      await screen.findByText('Setup saved.');
      expect(api.sent('PUT /admin/setup/event')[0]).toMatchObject({ icon: 'dashicons-calendar-alt' });
    });

    it('offers no icon for a single entry', async () => {
      api.answer('GET /admin/setup/event', 200, makeCollection({ icon: null }));
      await openSetup();
      expect(screen.queryByRole('button', { name: 'Icon in the menu' })).toBeNull();
    });

    it('sends no SEO setting when SEO cannot be offered', async () => {
      api.answer('GET /admin/setup/event', 200, makeCollection({ seo: null }));
      api.answer('PUT /admin/setup/event', 200, { message: 'Setup saved.', kind: 'success' });
      const { user } = await openSetup();
      await user.click(screen.getByRole('switch', { name: 'Show Events in Collections' }));
      await user.click(saveButton());
      await screen.findByText('Setup saved.');
      expect(api.sent('PUT /admin/setup/event')[0]).not.toHaveProperty('seo');
    });

    it('tells what went wrong when saving fails', async () => {
      api.answer('PUT /admin/setup/event', 400, { code: 'invalid', message: 'Could not save.' });
      const { user } = await openSetup();
      await user.click(screen.getByRole('switch', { name: 'Show Events in Collections' }));
      await user.click(saveButton());
      expect(await screen.findByText('Could not save.')).toBeInTheDocument();
    });

    it('puts everything back on Discard', async () => {
      const { user } = await openSetup();
      await user.click(screen.getByRole('switch', { name: 'Show Events in Collections' }));
      await user.click(screen.getByRole('button', { name: 'Hide Venue from the form' }));
      await user.click(screen.getByRole('button', { name: 'Discard' }));

      expect(screen.getByRole('switch', { name: 'Show Events in Collections' })).toBeChecked();
      expect(screen.getByRole('button', { name: 'Rename Venue' })).toBeInTheDocument();
      expect(saveButton()).toBeDisabled();
    });

    it('saves when the form is sent, only when something changed', async () => {
      api.answer('PUT /admin/setup/event', 200, { message: 'Setup saved.', kind: 'success' });
      const { user } = await openSetup();
      const form = screen.getByRole('region', { name: 'Events' }).closest('form') as HTMLFormElement;
      fireEvent.submit(form);
      expect(api.routes()).not.toContain('PUT /admin/setup/event');

      await user.click(screen.getByRole('switch', { name: 'Show Events in Collections' }));
      fireEvent.submit(form);
      expect(await screen.findByText('Setup saved.')).toBeInTheDocument();
    });

    it('finds one entry and shows its form with only the fields it gets', async () => {
      api.answer('GET /admin/setup/event/entries/2', 200, { id: 2, fields: ['core:post_title', 'acf:poster'] });
      api.answer('GET /admin/setup/event/entries?search=Lec', 200, [{ id: 2, title: 'Lecture' }]);
      const { user } = await openSetup();
      await user.click(screen.getByRole('button', { name: 'One entry' }));
      await user.type(screen.getByRole('combobox', { name: 'Entry to see the form of' }), 'Lec');
      await user.click(await screen.findByRole('option', { name: 'Lecture' }));

      await waitFor(() => expect(screen.queryByRole('button', { name: 'Rename Venue' })).not.toBeInTheDocument());
      expect(screen.getByRole('button', { name: 'Rename Poster' })).toBeInTheDocument();
    });

    it('asks before leaving a collection with unsaved changes', async () => {
      const { user } = await openSetup();
      await user.click(screen.getByRole('switch', { name: 'Show Events in Collections' }));
      await user.click(screen.getByRole('tab', { name: 'Settings (off)' }));
      const dialog = screen.getByRole('dialog', { name: 'Leave without saving?' });

      await user.click(within(dialog).getByRole('button', { name: 'Stay' }));
      expect(await screen.findByRole('region', { name: 'Events' })).toBeInTheDocument();
      expect(screen.getByRole('tab', { name: 'Events', selected: true })).toBeInTheDocument();

      await user.click(screen.getByRole('tab', { name: 'Settings (off)' }));
      await user.click(within(screen.getByRole('dialog', { name: 'Leave without saving?' })).getByRole('button', { name: 'Leave' }));
      expect(await screen.findByRole('region', { name: 'Settings' })).toBeInTheDocument();
    });
  });
});
