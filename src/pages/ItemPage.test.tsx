import { screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { makeField } from '../fields/fixtures';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { renderPage } from '../test/pagesFixtures';
import type { CollectionSchema, ItemDetail } from '../types';
import { ItemPage } from './ItemPage';

const title = makeField({ type: 'text', id: 'core:post_title', key: 'core:post_title', name: 'post_title', label: 'Title', source: 'wordpress' });
const venue = makeField({ type: 'text', name: 'venue', label: 'Venue', default_value: 'Town hall' });
const status = makeField({ type: 'select', id: 'core:post_status', key: 'core:post_status', name: 'post_status', label: 'Status', source: 'wordpress', choices: [{ value: 'publish', label: 'Published' }, { value: 'draft', label: 'Draft' }] });

const schema: CollectionSchema = { name: 'event', fields: [title, venue, status], columns: [], filters: [], hasImages: false };

const concert: ItemDetail = {
  kind: 'entry',
  id: 5,
  collection: 'event',
  title: 'Concert',
  slug: 'concert',
  visible: true,
  state: 'unchanged',
  modified: null,
  link: null,
  fields: [title, venue],
  values: { 'core:post_title': 'Concert', 'acf:venue': 'Church' },
  changed: [],
  references: { media: {}, posts: {}, terms: {}, users: {} },
  history: [],
  can: { read: true, edit: true, publish: true, remove: true },
};

let api: FakeApi;
beforeEach(() => {
  api = fakeApi();
});

const renderEntry = (id: string) => renderPage('/content/:collection/:id', <ItemPage kind="entry" />, { at: `/content/event/${id}` });

describe('ItemPage', () => {
  it('opens an entry from the website', async () => {
    api.answer('GET /items/entry/5', 200, concert);
    renderEntry('5');
    expect(await screen.findByLabelText('Venue')).toHaveValue('Church');
    expect(api.routes().filter((route) => !route.endsWith('/editing'))).toEqual(['GET /items/entry/5']);
  });

  it('starts a new entry with the default values of the fields', async () => {
    api.answer('GET /collections/event', 200, schema);
    renderEntry('new');
    expect(await screen.findByLabelText('Venue')).toHaveValue('Town hall');
    expect(screen.getAllByRole('heading', { name: 'New event' })[0]).toBeInTheDocument();
    expect(screen.getByLabelText('Title')).toHaveValue('');
  });

  it('says what went wrong when the entry does not load, and tries again', async () => {
    api.answer('GET /items/entry/5', 404, { message: 'No such entry.' });
    const { user } = renderEntry('5');
    expect(await screen.findByText('No such entry.')).toBeInTheDocument();

    api.answer('GET /items/entry/5', 200, concert);
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByLabelText('Venue')).toHaveValue('Church');
  });

  it('says what went wrong when the form of a new entry does not load', async () => {
    api.answer('GET /collections/event', 500, { message: 'Fields unavailable.' });
    const { user } = renderEntry('new');
    expect(await screen.findByText('Fields unavailable.')).toBeInTheDocument();

    api.answer('GET /collections/event', 200, schema);
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByLabelText('Venue')).toBeInTheDocument();
  });

  it('opens a page of settings by its name', async () => {
    api.answer('GET /items/single/footer', 200, { ...concert, kind: 'single', id: 'footer', title: 'Footer', collection: null });
    renderPage('/single/:id', <ItemPage kind="single" />, { at: '/single/footer' });
    expect(await screen.findByLabelText('Venue')).toBeInTheDocument();
  });
});
