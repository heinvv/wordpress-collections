import { screen, waitFor, within } from '@testing-library/react';
import { Link } from 'react-router';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { makeField } from '../fields/fixtures';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { renderPage } from '../test/pagesFixtures';
import type { ItemDetail } from '../types';
import { ItemEditor } from './ItemEditor';

const title = makeField({ type: 'text', id: 'core:post_title', key: 'core:post_title', name: 'post_title', label: 'Title', source: 'wordpress' });
const venue = makeField({ type: 'text', name: 'venue', label: 'Venue' });
const seoTitle = makeField({
  type: 'text',
  id: 'seo:title',
  key: 'seo:title',
  name: 'seo_title',
  label: 'SEO title',
  source: 'seo',
  tab: 'seo',
  preview: { descriptionField: 'seo:description', titleTemplate: '%%title%%', descriptionTemplate: '', words: {}, url: 'https://example.test/concert/' },
});
const seoDescription = makeField({ type: 'textarea', id: 'seo:description', key: 'seo:description', name: 'seo_description', label: 'Meta description', source: 'seo', tab: 'seo' });
const extra = makeField({ type: 'text', name: 'notes', label: 'Notes', tab: 'extra' });

const chooseFromMore = async (user: { click: (element: Element) => Promise<void> }, name: string) => {
  await user.click(screen.getByRole('button', { name: 'More actions' }));
  await user.click(await screen.findByRole('menuitem', { name }));
};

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
  fields: [title, venue, seoTitle, seoDescription, extra],
  values: { 'core:post_title': 'Concert', 'acf:venue': 'Church', 'seo:title': '', 'seo:description': '', 'acf:notes': '' },
  changed: [],
  references: { media: {}, posts: {}, terms: {}, users: {} },
  history: [],
  can: { read: true, edit: true, publish: true, remove: true },
  readOnly: null,
  ...overrides,
});

let api: FakeApi;
beforeEach(() => {
  api = fakeApi();
  window.HTMLElement.prototype.scrollIntoView = vi.fn();
});

const renderEditor = (detail: ItemDetail) =>
  renderPage(
    '/content/event/edit',
    <>
      <ItemEditor detail={detail} />
      <Link to="/elsewhere">Elsewhere</Link>
    </>,
  );

const address = () => screen.getByRole('status', { name: 'Address', hidden: true });
const tab = (name: string | RegExp) => screen.getByRole('tab', { name });

describe('ItemEditor tabs', () => {
  it('puts fields with a tab of their own on that tab', async () => {
    const { user } = renderEditor(makeDetail());
    expect(screen.getByRole('tablist', { name: 'Parts of the form' })).toBeInTheDocument();
    expect(tab('Content')).toHaveAttribute('aria-selected', 'true');
    expect(screen.getByLabelText('Venue')).toBeVisible();

    await user.click(tab('Extra'));
    expect(screen.getByLabelText('Notes')).toBeVisible();
    expect(screen.getByRole('tabpanel', { name: 'Extra' })).toBeVisible();
  });

  it('shows the search result on the SEO tab while typing', async () => {
    const { user } = renderEditor(makeDetail());
    await user.click(tab('SEO'));
    const preview = screen.getByRole('region', { name: 'In search results' });
    expect(preview).toHaveTextContent('Concert');
    await user.type(screen.getByLabelText('SEO title'), 'Spring concert');
    expect(preview).toHaveTextContent('Spring concert');
  });

  it('opens the tab with a problem after saving, and marks it', async () => {
    api.answer('PUT /items/entry/5', 422, { code: 'invalid', message: 'Some fields need your attention.', data: { fields: { 'acf:notes': 'Too long.' } } });
    const { user } = renderEditor(makeDetail());
    await user.clear(screen.getByLabelText('Venue'));
    await user.type(screen.getByLabelText('Venue'), 'Barn');
    await user.click(screen.getByRole('button', { name: 'Save' }));
    expect(await screen.findByText('Too long.')).toBeVisible();
    expect(tab('Extra')).toHaveAttribute('aria-selected', 'true');

    await user.click(tab('Content'));
    expect(tab('Extra (needs attention)')).toBeInTheDocument();
  });

  it('opens the tab of a change when stepping to it', async () => {
    const { user } = renderEditor(
      makeDetail({
        state: 'edited',
        values: { 'core:post_title': 'Concert', 'acf:venue': 'Church', 'seo:title': '', 'seo:description': '', 'acf:notes': 'Bring chairs' },
        website: { 'acf:notes': '' },
        changed: ['acf:notes'],
      }),
    );
    await user.click(screen.getByRole('button', { name: 'Next change' }));
    expect(tab('Extra')).toHaveAttribute('aria-selected', 'true');
  });
});

describe('ItemEditor actions', () => {
  const edited = () => makeDetail({ state: 'edited' });

  it('tells why publishing failed', async () => {
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'failed', message: 'The field plugin is off.' }]);
    const { user } = renderEditor(edited());
    await user.click(screen.getByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('The field plugin is off.')).toBeInTheDocument();
  });

  it('tells when publishing gets no answer', async () => {
    api.answer('POST /changes/publish', 500, { message: 'Publishing is down.' });
    const { user } = renderEditor(edited());
    await user.click(screen.getByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('Publishing is down.')).toBeInTheDocument();
  });

  it('says a published draft stays hidden', async () => {
    const status = makeField({ type: 'select', id: 'core:post_status', key: 'core:post_status', name: 'post_status', label: 'Status', source: 'wordpress', choices: [{ value: 'publish', label: 'Published' }, { value: 'draft', label: 'Draft' }] });
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'published' }]);
    const { user } = renderEditor(makeDetail({ state: 'edited', fields: [title, status], values: { 'core:post_title': 'Concert', 'core:post_status': 'draft' } }));
    await user.click(screen.getByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('Published. This entry is hidden on the website.')).toBeInTheDocument();
  });

  it('tells when saving gets no answer', async () => {
    api.answer('PUT /items/entry/5', 500, { message: 'Saving is down.' });
    const { user } = renderEditor(makeDetail());
    await user.type(screen.getByLabelText('Venue'), '!');
    await user.click(screen.getByRole('button', { name: 'Save' }));
    expect(await screen.findByText('Saving is down.')).toBeInTheDocument();
  });

  it('tells when discarding fails and stays', async () => {
    api.answer('DELETE /changes/entry/5', 500, { message: 'Discarding is down.' });
    const { user } = renderEditor(edited());
    await chooseFromMore(user, 'Discard changes');
    await user.click(await screen.findByRole('button', { name: 'Discard changes' }));
    expect(await screen.findByText('Discarding is down.')).toBeInTheDocument();
    expect(address()).toHaveTextContent('/content/event/edit');
  });

  it('goes home after discarding the changes to a page of settings', async () => {
    api.answer('DELETE /changes/single/footer', 200, { done: true });
    const { user } = renderEditor(makeDetail({ kind: 'single', id: 'footer', collection: null, state: 'edited', fields: [venue], values: { 'acf:venue': 'Church' } }));
    await chooseFromMore(user, 'Discard changes');
    await user.click(await screen.findByRole('button', { name: 'Discard changes' }));
    await waitFor(() => expect(address()).toHaveTextContent(/^\/$/));
    expect(await screen.findByText('Changes discarded.')).toBeInTheDocument();
  });

  it('removes a new entry that was saved but never published', async () => {
    api.answer('DELETE /changes/entry/5', 200, { done: true });
    const { user } = renderEditor(makeDetail({ state: 'new' }));
    await chooseFromMore(user, 'Remove this new entry');
    await user.click(within(await screen.findByRole('dialog', { name: 'Remove this new entry?' })).getByRole('button', { name: 'Remove entry' }));
    await waitFor(() => expect(address()).toHaveTextContent('/content/event'));
    expect(await screen.findByText('Entry removed.')).toBeInTheDocument();
  });

  it('tells when removing fails', async () => {
    api.answer('DELETE /items/entry/5', 403, { message: 'You may not remove it.' });
    const { user } = renderEditor(makeDetail());
    await chooseFromMore(user, 'Remove entry');
    await user.click(within(await screen.findByRole('dialog', { name: 'Remove Concert?' })).getByRole('button', { name: 'Remove entry' }));
    expect(await screen.findByText('You may not remove it.')).toBeInTheDocument();
  });

  it('keeps editing when the person chooses to stay', async () => {
    const { user } = renderEditor(makeDetail());
    await user.type(screen.getByLabelText('Venue'), '!');
    await user.click(screen.getByRole('link', { name: 'Elsewhere' }));
    await user.click(within(await screen.findByRole('dialog', { name: 'Leave without saving?' })).getByRole('button', { name: 'Keep editing' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    expect(address()).toHaveTextContent('/content/event/edit');
    expect(screen.getByLabelText('Venue')).toHaveValue('Church!');
  });
});
