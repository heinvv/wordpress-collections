import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { makeField } from '../fields/fixtures';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { makeStart, renderPage } from '../test/pagesFixtures';
import type { CollectionSchema, EntryList, EntrySummary } from '../types';
import { CollectionPage } from './CollectionPage';

const venue = makeField({ type: 'text', name: 'venue', label: 'Venue', sortable: true });
const seats = makeField({ type: 'number', name: 'seats', label: 'Seats' });

const schema: CollectionSchema = {
  name: 'event',
  fields: [venue, seats],
  columns: [venue, seats],
  filters: [{ id: 'acf:venue', label: 'Venue', choices: [{ value: 'church', label: 'Church' }, { value: 'barn', label: 'Barn' }] }],
  hasImages: true,
};

const makeEntry = (overrides: Partial<EntrySummary> = {}): EntrySummary => ({
  id: 5,
  collection: 'event',
  title: 'Concert',
  slug: 'concert',
  visible: true,
  state: 'unchanged',
  modified: new Date().toISOString(),
  link: null,
  image: 'https://example.test/concert.jpg',
  values: { 'acf:venue': 'Church', 'acf:seats': '120' },
  ...overrides,
});

const makeList = (entries: EntrySummary[], overrides: Partial<EntryList> = {}): EntryList => ({
  entries,
  references: { media: {}, posts: {}, terms: {}, users: {} },
  total: entries.length,
  page: 1,
  pages: 1,
  perPage: 20,
  ...overrides,
});

const entriesRoute = (query = '') => `GET /collections/event/entries${query ? `?${query}` : ''}`;

let api: FakeApi;
beforeEach(() => {
  api = fakeApi();
  api.answer('GET /collections/event', 200, schema);
});

const renderCollection = (at = '/content/event', start = makeStart()) => renderPage('/content/:collection', <CollectionPage />, { at, start });
const address = () => screen.getByRole('status', { name: 'Address', hidden: true });

describe('CollectionPage', () => {
  it('lists the entries with their columns', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry(), makeEntry({ id: 6, title: 'Festival', values: { 'acf:venue': 'Park' } })]));
    renderCollection();
    expect(await screen.findByRole('link', { name: 'Concert' })).toHaveAttribute('href', '/content/event/5');
    const concertRow = screen.getByRole('row', { name: /Concert/ });
    expect(within(concertRow).getByText('Church')).toBeInTheDocument();
    expect(within(concertRow).getByText('120')).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Events' })).toBeInTheDocument();
    expect(screen.getByText('1–2 of 2')).toBeInTheDocument();
  });

  it('shows several values as chips, with the rest as a count', async () => {
    const tags = makeField({ type: 'checkbox', name: 'tags', label: 'Tags', choices: [{ value: 'a', label: 'Jazz' }, { value: 'b', label: 'Folk' }, { value: 'c', label: 'Choir' }, { value: 'd', label: 'Brass' }] });
    api.answer('GET /collections/event', 200, { ...schema, fields: [tags], columns: [tags] });
    api.answer(entriesRoute(), 200, makeList([makeEntry({ values: { 'acf:tags': ['a', 'b', 'c', 'd'] } }), makeEntry({ id: 6, title: 'Festival', values: { 'acf:tags': ['a'] } })]));
    renderCollection();
    const concertRow = await screen.findByRole('row', { name: /Concert/ });

    expect(within(concertRow).getByText('Jazz')).toBeInTheDocument();
    expect(within(concertRow).getByText('Folk')).toBeInTheDocument();
    expect(within(concertRow).queryByText('Choir')).not.toBeInTheDocument();
    expect(within(concertRow).getByLabelText('and 2 more')).toHaveTextContent('+2');
    expect(within(concertRow).getByTitle('Jazz, Folk, Choir, Brass')).toBeInTheDocument();
    expect(within(screen.getByRole('row', { name: /Festival/ })).getByText('Jazz')).toBeInTheDocument();
  });

  it('has a menu on each row to open the entry or see it on the website', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry({ link: 'https://example.test/concert/' })]));
    const { user } = renderCollection();
    await user.click(await screen.findByRole('button', { name: 'More for Concert' }));

    expect(screen.getByRole('menuitem', { name: 'View on the website' })).toHaveAttribute('href', 'https://example.test/concert/');
    await user.click(screen.getByRole('menuitem', { name: 'Open' }));
    await waitFor(() => expect(address()).toHaveTextContent('/content/event/5'));
  });

  it('shows the shape of the list while the entries load', async () => {
    const pending = new Promise<Response>(() => undefined);
    vi.mocked(fetch).mockImplementation(async (url) => (String(url).includes('/entries') ? pending : new Response(JSON.stringify(schema), { status: 200 })));
    renderCollection();

    expect(await screen.findByRole('table', { name: 'Loading entries' })).toHaveAttribute('aria-busy', 'true');
    expect(screen.getByRole('heading', { name: 'Events' })).toBeInTheDocument();
  });

  it('opens an entry by clicking anywhere on its row', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    const { user } = renderCollection();
    await user.click(await screen.findByText('Church'));
    expect(address()).toHaveTextContent('/content/event/5');
  });

  it('sorts by a column, and turns the order around on a second click', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    api.answer(entriesRoute('sort=acf%3Avenue&direction=asc'), 200, makeList([makeEntry()]));
    api.answer(entriesRoute('sort=acf%3Avenue&direction=desc'), 200, makeList([makeEntry()]));
    const { user } = renderCollection();
    await user.click(await screen.findByRole('button', { name: 'Venue' }));
    expect(address()).toHaveTextContent('/content/event?sort=acf%3Avenue&direction=asc');
    await user.click(await screen.findByRole('button', { name: 'Venue' }));
    expect(address()).toHaveTextContent('/content/event?sort=acf%3Avenue&direction=desc');
    expect(screen.queryByRole('button', { name: 'Seats' })).not.toBeInTheDocument();
  });

  it('sorts by last edited, newest first, as it starts', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    api.answer(entriesRoute('sort=modified&direction=asc'), 200, makeList([makeEntry()]));
    const { user } = renderCollection();
    await user.click(await screen.findByRole('button', { name: 'Last edited' }));
    expect(address()).toHaveTextContent('direction=asc');
    expect(screen.getByRole('columnheader', { name: 'Last edited' })).toHaveAttribute('aria-sort', 'ascending');
  });

  it('pages through many entries', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry()], { total: 45, pages: 3 }));
    api.answer(entriesRoute('page=2'), 200, makeList([makeEntry({ title: 'Second page' })], { total: 45, page: 2, pages: 3 }));
    const { user } = renderCollection();
    expect(await screen.findByText('1–20 of 45')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Previous' })).toBeDisabled();
    await user.click(screen.getByRole('button', { name: 'Next' }));
    expect(await screen.findByText('21–40 of 45')).toBeInTheDocument();
    expect(address()).toHaveTextContent('/content/event?page=2');
  });

  it('searches, and starts again at the first page', async () => {
    api.answer(entriesRoute('page=2'), 200, makeList([makeEntry()], { total: 45, page: 2, pages: 3 }));
    api.answer(entriesRoute('search=barn'), 200, makeList([]));
    const { user } = renderCollection('/content/event?page=2');
    await user.type(await screen.findByRole('searchbox', { name: 'Search events' }), 'barn');
    expect(await screen.findByText('Nothing found')).toBeInTheDocument();
    expect(address()).toHaveTextContent('/content/event?search=barn');
  });

  it('shows everything again from an empty search', async () => {
    api.answer(entriesRoute('search=barn'), 200, makeList([]));
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    const { user } = renderCollection('/content/event?search=barn');
    await user.click(await screen.findByRole('button', { name: 'Show everything' }));
    expect(await screen.findByRole('link', { name: 'Concert' })).toBeInTheDocument();
  });

  it('offers to add the first entry to an empty collection', async () => {
    api.answer(entriesRoute(), 200, makeList([]));
    renderCollection();
    expect(await screen.findByText('No events yet')).toBeInTheDocument();
    expect(screen.getAllByRole('link', { name: 'Add event' })[0]).toHaveAttribute('href', '/content/event/new');
  });

  it('offers no Add to someone who may not create entries', async () => {
    api.answer(entriesRoute(), 200, makeList([]));
    renderCollection('/content/event', makeStart({ collections: [{ name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 0, canCreate: false }] }));
    await screen.findByText('No events yet');
    expect(screen.queryByRole('link', { name: 'Add event' })).not.toBeInTheDocument();
  });

  it('filters, counts the filters in use and clears them', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    api.answer(entriesRoute('filter%5Bacf%3Avenue%5D=barn'), 200, makeList([]));
    const { user } = renderCollection();
    await user.click(await screen.findByRole('button', { name: 'Filter' }));
    const filters = screen.getByRole('dialog', { name: 'Filter' });
    expect(within(filters).getByRole('button', { name: 'Clear filters' })).toBeDisabled();
    await user.selectOptions(within(filters).getByLabelText('Venue'), 'barn');
    expect(address()).toHaveTextContent('/content/event?filter%5Bacf%3Avenue%5D=barn');
    expect(await screen.findByText('Nothing found')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Filter (1)', hidden: true })).toBeInTheDocument();

    await user.click(within(screen.getByRole('dialog', { name: 'Filter' })).getByRole('button', { name: 'Clear filters' }));
    await waitFor(() => expect(address()).toHaveTextContent(/^\/content\/event$/));
  });

  it('filters by what is on the website', async () => {
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    api.answer(entriesRoute('state=changed'), 200, makeList([makeEntry({ state: 'edited' })]));
    const { user } = renderCollection();
    await user.click(await screen.findByRole('button', { name: 'Filter' }));
    await user.selectOptions(screen.getByLabelText('On the website'), 'Not published yet');
    expect(address()).toHaveTextContent('state=changed');
  });

  it('shows a problem and tries again', async () => {
    api.answer(entriesRoute(), 500, { message: 'Entries unavailable.' });
    const { user } = renderCollection();
    expect(await screen.findByText('Entries unavailable.')).toBeInTheDocument();
    api.answer(entriesRoute(), 200, makeList([makeEntry()]));
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByRole('link', { name: 'Concert' })).toBeInTheDocument();
  });

  it('keeps loading for a collection the person does not have', async () => {
    api.answer('GET /collections/secret', 200, schema);
    api.answer('GET /collections/secret/entries', 200, makeList([]));
    renderCollection('/content/secret');
    await waitFor(() => expect(api.routes()).toContain('GET /collections/secret/entries'));
    expect(screen.getByLabelText('Loading')).toBeInTheDocument();
  });

  describe('on a phone', () => {
    beforeEach(() => {
      vi.stubGlobal('matchMedia', (query: string) => ({ matches: true, media: query, addEventListener: () => undefined, removeEventListener: () => undefined, addListener: () => undefined, removeListener: () => undefined }));
    });

    it('lists each entry as one link with a few of its values', async () => {
      api.answer(entriesRoute(), 200, makeList([makeEntry()]));
      renderCollection();
      const link = await screen.findByRole('link', { name: /Concert/ });
      expect(link).toHaveAttribute('href', '/content/event/5');
      expect(link).toHaveTextContent('Church, 120');
      expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });

    it('shows when an entry was edited when it has no values to show', async () => {
      api.answer(entriesRoute(), 200, makeList([makeEntry({ values: {} })]));
      renderCollection();
      expect(await screen.findByRole('link', { name: /Concert/ })).toHaveTextContent('Just now');
    });
  });
});
