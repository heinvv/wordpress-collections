import { screen, waitFor, within } from '@testing-library/react';
import { createMemoryRouter, Link, Outlet, RouterProvider } from 'react-router';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { MessageProvider } from '../components/Messages';
import { on, registerCheck } from '../extensions';
import { makeField } from '../fields/fixtures';
import { renderWithApp } from '../test/render';
import type { ItemDetail, StartData } from '../types';
import { ItemEditor } from './ItemEditor';

const fields = [
  makeField({ type: 'text', id: 'core:post_title', key: 'core:post_title', name: 'post_title', label: 'Title', source: 'wordpress' }),
  makeField({ type: 'text', name: 'venue', label: 'Venue' }),
  makeField({
    type: 'text',
    name: 'room',
    label: 'Room',
    conditions: [[{ field: 'field_venue', operator: '==', value: 'Town hall' }]],
  }),
];

const makeDetail = (overrides: Partial<ItemDetail> = {}): ItemDetail => ({
  kind: 'entry',
  id: 5,
  collection: 'event',
  title: 'Concert',
  slug: 'concert',
  visible: true,
  state: 'unchanged',
  modified: null,
  link: 'https://example.test/concert/',
  fields,
  values: { 'core:post_title': 'Concert', 'acf:venue': 'Church', 'acf:room': '' },
  changed: [],
  references: { media: {}, posts: {}, terms: {}, users: {} },
  history: [],
  can: { read: true, edit: true, publish: true, remove: true },
  readOnly: null,
  ...overrides,
});

const start = {
  siteUrl: 'https://example.test/',
  canAdminister: false,
  collections: [{ name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 1, canPublish: true }],
} as unknown as StartData;

type Answer = [status: number, body: unknown];
const answers = new Map<string, Answer>();
const calls: { route: string; body: unknown }[] = [];

beforeEach(() => {
  answers.clear();
  calls.length = 0;
  vi.stubGlobal(
    'fetch',
    vi.fn((url: string, init: RequestInit) => {
      const route = `${init.method} ${url.replace('https://example.test/wp-json/collections-dashboard/v1', '')}`;
      calls.push({ route, body: init.body ? JSON.parse(String(init.body)) : undefined });
      const [status, body] = answers.get(route) ?? [500, { message: `No answer for ${route}` }];
      return Promise.resolve(new Response(JSON.stringify(body), { status }));
    }),
  );
});

const renderEditor = (detail: ItemDetail) => {
  const router = createMemoryRouter(
    [
      {
        element: (
          <MessageProvider>
            <Outlet context={start} />
            <Link to="/elsewhere">Elsewhere</Link>
          </MessageProvider>
        ),
        children: [
          { path: '/content/event/edit', element: <ItemEditor detail={detail} /> },
          { path: '*', element: <p>Another page</p> },
        ],
      },
    ],
    { initialEntries: ['/content/event/edit'] },
  );
  return { router, ...renderWithApp(<RouterProvider router={router} />) };
};

const button = (name: string) => screen.getByRole('button', { name });
const savingCalls = () => calls.filter(({ route }) => !route.endsWith('/editing'));
const chooseFromMore = async (user: ReturnType<typeof renderEditor>['user'], name: string) => {
  await user.click(button('More actions'));
  await user.click(await screen.findByRole('menuitem', { name }));
};
const retype = async (user: ReturnType<typeof renderEditor>['user'], label: string, text: string) => {
  await user.clear(screen.getByLabelText(label));
  await user.type(screen.getByLabelText(label), text);
};

describe('ItemEditor', () => {
  it('has nothing to save, publish or discard until something changes', async () => {
    const { user } = renderEditor(makeDetail());
    expect(screen.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument();
    expect(button('Publish')).toBeDisabled();
    expect(screen.getByRole('status')).toHaveTextContent('The same as on the website.');

    await retype(user, 'Venue', 'Barn');
    expect(button('Save')).toBeEnabled();
    expect(button('Publish')).toBeEnabled();
    expect(screen.getByRole('status')).toHaveTextContent('Changes not saved yet.');

    await retype(user, 'Venue', 'Church');
    expect(screen.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument();
  });

  it('saves only what changed', async () => {
    answers.set('PUT /items/entry/5', [200, makeDetail({ state: 'edited' })]);
    const { user } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'Barn');
    await user.click(button('Save'));

    expect(await screen.findByText('Saved. It is not on the website yet.')).toBeInTheDocument();
    expect(savingCalls()[0]).toEqual({ route: 'PUT /items/entry/5', body: { values: { 'acf:venue': 'Barn' } } });
    expect(screen.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument();
  });

  it('shows a field when the value it depends on is filled in', async () => {
    const { user } = renderEditor(makeDetail());
    expect(screen.queryByLabelText('Room')).not.toBeInTheDocument();
    await retype(user, 'Venue', 'Town hall');
    expect(screen.getByLabelText('Room')).toBeInTheDocument();
  });

  it('shows what is wrong next to the field, until it changes', async () => {
    window.HTMLElement.prototype.scrollIntoView = vi.fn();
    answers.set('PUT /items/entry/5', [422, { code: 'wpcollections_invalid', message: 'Some fields need your attention.', data: { fields: { 'acf:venue': 'Too short.' } } }]);
    const { user } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'B');
    await user.click(button('Save'));

    expect(await screen.findByText('Too short.')).toBeInTheDocument();
    expect(screen.getByText('Some fields need your attention.')).toBeInTheDocument();
    await user.type(screen.getByLabelText('Venue'), 'arn');
    expect(screen.queryByText('Too short.')).not.toBeInTheDocument();
  });

  it('stops saving when a check from an add-on finds a problem', async () => {
    window.HTMLElement.prototype.scrollIntoView = vi.fn();
    const stop = registerCheck((values) => (values['acf:venue'] === 'Barn' ? { 'acf:venue': 'We no longer play there.' } : undefined));
    const { user } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'Barn');
    await user.click(button('Save'));
    stop();

    expect(await screen.findByText('We no longer play there.')).toBeInTheDocument();
    expect(savingCalls()).toEqual([]);
  });

  it('tells add-ons what was saved', async () => {
    const saved = vi.fn();
    const stop = on('saved', saved);
    answers.set('PUT /items/entry/5', [200, makeDetail({ state: 'edited', values: { 'core:post_title': 'Concert', 'acf:venue': 'Barn', 'acf:room': '' } })]);
    const { user } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'Barn');
    await user.click(button('Save'));
    await screen.findByText('Saved. It is not on the website yet.');
    stop();

    expect(saved).toHaveBeenCalledWith({ kind: 'entry', id: '5', collection: 'event', values: { 'core:post_title': 'Concert', 'acf:venue': 'Barn', 'acf:room': '' } });
  });

  it('saves before it publishes', async () => {
    answers.set('PUT /items/entry/5', [200, makeDetail({ state: 'edited' })]);
    answers.set('POST /changes/publish', [200, [{ kind: 'entry', id: '5', status: 'published' }]]);
    const { user } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'Barn');
    await user.click(button('Publish'));

    expect(await screen.findByText('On the website now.')).toBeInTheDocument();
    expect(savingCalls().map(({ route }) => route).slice(0, 2)).toEqual(['PUT /items/entry/5', 'POST /changes/publish']);
  });

  it('asks before it replaces a change made in WordPress', async () => {
    answers.set('POST /changes/publish', [200, [{ kind: 'entry', id: '5', status: 'conflict', message: 'Changed in WordPress in the meantime: Venue.' }]]);
    const { user } = renderEditor(makeDetail({ state: 'edited' }));
    await user.click(button('Publish'));
    const dialog = await screen.findByRole('dialog', { name: 'Someone changed this in WordPress' });
    expect(within(dialog).getByText(/Changed in WordPress in the meantime: Venue\./)).toBeInTheDocument();

    answers.set('POST /changes/publish', [200, [{ kind: 'entry', id: '5', status: 'published' }]]);
    await user.click(within(dialog).getByRole('button', { name: 'Publish my version' }));
    expect(await screen.findByText('On the website now.')).toBeInTheDocument();
    expect(calls.filter(({ route }) => route === 'POST /changes/publish')[1].body).toMatchObject({ overwrite: true });
  });

  it('sends for review when the person may not publish', async () => {
    answers.set('POST /changes/publish', [200, [{ kind: 'entry', id: '5', status: 'sent' }]]);
    const { user } = renderEditor(makeDetail({ state: 'new', can: { read: true, edit: true, publish: false, remove: true } }));
    await user.click(button('Send for review'));
    expect(await screen.findByText('Sent for review. An editor can now publish it.')).toBeInTheDocument();
  });

  it('opens a new entry after creating it', async () => {
    answers.set('POST /collections/event/entries', [200, makeDetail({ id: 9, state: 'new' })]);
    const { user, router } = renderEditor(makeDetail({ id: 'new', state: 'new', can: undefined, link: null }));
    await user.click(button('Save'));
    await waitFor(() => expect(router.state.location.pathname).toBe('/content/event/9'));
    expect(calls[0].body).toMatchObject({ values: { 'acf:venue': 'Church' } });
  });

  describe('the page beside the form', () => {
    const preview = 'https://example.test/concert/?preview=true&wpc_preview=5&wpc_preview_nonce=abc';

    it('shows the page with the saved changes beside the form, and closes it', async () => {
      const { user } = renderEditor(makeDetail({ preview }));
      await user.click(button('Page beside the form'));

      expect(button('Page beside the form')).toHaveAttribute('aria-pressed', 'true');
      const page = screen.getByTitle('The page with your changes');
      expect(page.getAttribute('src')).toMatch(/^https:\/\/example\.test\/concert\/\?preview=true&wpc_preview=5&wpc_preview_nonce=abc&wpc_version=\d+$/);
      expect(screen.getByLabelText('Venue')).toBeInTheDocument();

      await user.click(button('Close the page'));
      expect(screen.queryByTitle('The page with your changes')).not.toBeInTheDocument();
    });

    it('offers no page without a preview address', () => {
      renderEditor(makeDetail({ preview: null }));
      expect(screen.queryByRole('button', { name: 'Page beside the form' })).not.toBeInTheDocument();
    });
  });

  describe('compared with the website', () => {
    const makeEdited = (overrides: Partial<ItemDetail> = {}) =>
      makeDetail({
        state: 'edited',
        values: { 'core:post_title': 'Concert', 'acf:venue': 'Town hall', 'acf:room': 'Balcony' },
        website: { 'acf:venue': 'Church', 'acf:room': '' },
        changed: ['acf:venue', 'acf:room'],
        ...overrides,
      });
    const onWebsite = (label: string) => screen.queryByRole('note', { name: `${label} on the website` });

    it('shows what is on the website under the changed fields only', () => {
      renderEditor(makeEdited());
      expect(onWebsite('Venue')).toHaveTextContent('On the website: Church');
      expect(onWebsite('Room')).toHaveTextContent('On the website: Empty');
      expect(onWebsite('Title')).not.toBeInTheDocument();
    });

    it('shows nothing extra without saved changes', async () => {
      const { user } = renderEditor(makeDetail());
      await retype(user, 'Venue', 'Barn');
      expect(onWebsite('Venue')).not.toBeInTheDocument();
      expect(screen.queryByRole('group', { name: 'Changes on this entry' })).not.toBeInTheDocument();
    });

    it('goes back to the website for one field, and saves that', async () => {
      answers.set('PUT /items/entry/5', [200, makeEdited()]);
      const { user } = renderEditor(makeEdited({ values: { 'core:post_title': 'Choir', 'acf:venue': 'Town hall', 'acf:room': '' }, website: { 'core:post_title': 'Concert', 'acf:venue': 'Barn' } }));
      await user.click(button('Use this for Title'));

      expect(screen.getByLabelText('Title')).toHaveValue('Concert');
      expect(onWebsite('Title')).not.toBeInTheDocument();
      expect(onWebsite('Venue')).toBeInTheDocument();
      await waitFor(() => expect(screen.getByLabelText('Title').closest('[data-field-id]')).toHaveFocus());
      await user.click(button('Save'));
      expect(savingCalls()[0].body).toEqual({ values: { 'core:post_title': 'Concert' } });
    });

    it('steps through the changes, around and around', async () => {
      const scrollIntoView = vi.fn();
      window.HTMLElement.prototype.scrollIntoView = scrollIntoView;
      const { user } = renderEditor(makeEdited());
      const stepper = screen.getByRole('group', { name: 'Changes on this entry' });
      expect(stepper).toHaveTextContent('2 changes');

      await user.click(button('Next change'));
      expect(stepper).toHaveTextContent('Change 1 of 2: Venue');
      expect(scrollIntoView.mock.contexts[0]).toHaveAttribute('data-field-id', 'acf:venue');
      await user.click(button('Next change'));
      expect(stepper).toHaveTextContent('Change 2 of 2: Room');
      await user.click(button('Next change'));
      expect(stepper).toHaveTextContent('Change 1 of 2: Venue');
      await user.click(button('Previous change'));
      expect(stepper).toHaveTextContent('Change 2 of 2: Room');
    });

    it('can show only the changed fields, and keeps them while typing', async () => {
      const { user } = renderEditor(makeEdited());
      await user.click(screen.getByLabelText('Show only the 2 changed fields'));
      expect(screen.queryByLabelText('Title')).not.toBeInTheDocument();

      await retype(user, 'Venue', 'Church');
      expect(screen.getByLabelText('Venue')).toHaveValue('Church');
      await user.click(screen.getByRole('checkbox'));
      expect(screen.getByLabelText('Title')).toBeInTheDocument();
    });

    it('offers no way back to someone who may only look', () => {
      renderEditor(makeEdited({ can: { read: true, edit: false, publish: false, remove: false } }));
      expect(onWebsite('Venue')).toBeInTheDocument();
      expect(screen.queryByRole('button', { name: 'Use this for Venue' })).not.toBeInTheDocument();
    });
  });

  it('forgets unsaved changes without asking the website', async () => {
    const { user } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'Barn');
    await chooseFromMore(user, 'Discard changes');
    await user.click(await screen.findByRole('button', { name: 'Discard changes' }));
    await waitFor(() => expect(screen.getByLabelText('Venue')).toHaveValue('Church'));
    expect(savingCalls()).toEqual([]);
  });

  it('discards saved changes and goes back to the collection', async () => {
    answers.set('DELETE /changes/entry/5', [200, { done: true }]);
    const { user, router } = renderEditor(makeDetail({ state: 'edited' }));
    await chooseFromMore(user, 'Discard changes');
    await user.click(await screen.findByRole('button', { name: 'Discard changes' }));
    await waitFor(() => expect(router.state.location.pathname).toBe('/content/event'));
  });

  it('removes an entry after asking', async () => {
    answers.set('DELETE /items/entry/5', [200, { done: true }]);
    const { user, router } = renderEditor(makeDetail());
    await chooseFromMore(user, 'Remove entry');
    await user.click(within(await screen.findByRole('dialog', { name: 'Remove Concert?' })).getByRole('button', { name: 'Remove entry' }));
    await waitFor(() => expect(router.state.location.pathname).toBe('/content/event'));
  });

  it('warns before leaving with unsaved changes', async () => {
    const { user, router } = renderEditor(makeDetail());
    await retype(user, 'Venue', 'Barn');
    await user.click(screen.getByRole('link', { name: 'Elsewhere' }));
    const dialog = await screen.findByRole('dialog', { name: 'Leave without saving?' });
    expect(router.state.location.pathname).toBe('/content/event/edit');
    await user.click(within(dialog).getByRole('button', { name: 'Leave' }));
    await waitFor(() => expect(router.state.location.pathname).toBe('/elsewhere'));
  });

  it('only shows the entry to someone who may not change it', () => {
    renderEditor(makeDetail({ can: { read: true, edit: false, publish: false, remove: false }, readOnly: 'An editor can change it.' }));
    expect(screen.getByText('An editor can change it.')).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'Save' })).not.toBeInTheDocument();
    expect(screen.getByLabelText('Venue')).toBeDisabled();
  });

  describe('the bar at the bottom', () => {
    it('saves by itself shortly after the last change, without a message', async () => {
      answers.set('PUT /items/entry/5', [200, makeDetail({ state: 'edited' })]);
      const { user } = renderEditor(makeDetail({ state: 'edited' }));
      await retype(user, 'Venue', 'Barn');

      await waitFor(() => expect(savingCalls()).toEqual([{ route: 'PUT /items/entry/5', body: { values: { 'acf:venue': 'Barn' } } }]), { timeout: 4000 });
      await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('Changes not on the website yet. Saved just now.'));
      expect(screen.queryByText('Saved. It is not on the website yet.')).not.toBeInTheDocument();
    });

    it('does not save a new entry by itself', async () => {
      const { user } = renderEditor(makeDetail({ id: 'new', state: 'new' }));
      await retype(user, 'Venue', 'Barn');
      await new Promise((resolve) => window.setTimeout(resolve, 2500));

      expect(savingCalls()).toEqual([]);
      expect(screen.getByRole('status')).toHaveTextContent('New entry. Not saved yet.');
    });

    it('lists what to fix, and goes to the field', async () => {
      window.HTMLElement.prototype.scrollIntoView = vi.fn();
      answers.set('PUT /items/entry/5', [422, { code: 'wpcollections_invalid', message: 'Some fields need your attention.', data: { fields: { 'acf:venue': 'Too short.' } } }]);
      const { user } = renderEditor(makeDetail());
      await retype(user, 'Venue', 'B');
      await user.click(button('Save'));
      await user.click(await screen.findByRole('button', { name: '1 to fix' }));
      await user.click(within(screen.getByRole('list', { name: 'Fields to fix' })).getByRole('button', { name: 'Venue Too short.' }));

      await waitFor(() => expect(screen.getByLabelText('Venue')).toHaveFocus());
    });
  });

  describe('someone else editing', () => {
    const editingCalls = () => calls.filter(({ route }) => route.endsWith('/editing'));

    it('says who else is editing, and lets you take over', async () => {
      answers.set('POST /items/entry/5/editing', [200, { editing: { id: 3, name: 'Rita' } }]);
      const { user } = renderEditor(makeDetail());
      expect(await screen.findByText('Rita is editing this entry. Your changes could overwrite theirs.')).toBeInTheDocument();

      answers.set('POST /items/entry/5/editing', [200, { editing: null }]);
      await user.click(button('Take over'));
      await waitFor(() => expect(screen.queryByText(/Rita is editing/)).not.toBeInTheDocument());
      expect(editingCalls().map(({ body }) => body)).toEqual([{ takeOver: false }, { takeOver: true }]);
    });

    it('holds nothing for someone who may only look, or for a new entry', async () => {
      renderEditor(makeDetail({ can: { read: true, edit: false, publish: false, remove: false } }));
      renderEditor(makeDetail({ id: 'new', state: 'new' }));
      await new Promise((resolve) => window.setTimeout(resolve, 50));
      expect(editingCalls()).toEqual([]);
    });
  });

  describe('tabs for long forms', () => {
    const inGroup = (group: string, names: string[]) => names.map((name) => makeField({ type: 'text', name, label: name.charAt(0).toUpperCase() + name.slice(1), group }));
    const longForm = [fields[0], ...inGroup('Event', ['venue', 'capacity', 'date', 'website', 'contact']), ...inGroup('Media', ['poster', 'video', 'gallery'])];

    it('puts each part of a long form in its own tab', async () => {
      const { user } = renderEditor(makeDetail({ fields: longForm }));
      const tabs = within(screen.getByRole('tablist', { name: 'Parts of the form' })).getAllByRole('tab');
      expect(tabs.map((tab) => tab.textContent)).toEqual(['Event', 'Media']);
      expect(screen.getByLabelText('Title')).toBeVisible();

      await user.click(screen.getByRole('tab', { name: 'Media' }));
      expect(screen.getByLabelText('Poster')).toBeVisible();
      expect(screen.queryByLabelText('Venue')).not.toBeVisible();
      expect(screen.getByLabelText('Title')).toBeVisible();
    });

    it('keeps a short form on one page', () => {
      renderEditor(makeDetail());
      expect(screen.queryByRole('tablist')).not.toBeInTheDocument();
    });
  });
});
