import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { makeField } from '../fields/fixtures';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { renderPage } from '../test/pagesFixtures';
import type { WaitingItem } from '../types';
import { ReviewPage } from './ReviewPage';

const venue = makeField({ type: 'text', name: 'venue', label: 'Venue' });
const room = makeField({ type: 'text', name: 'room', label: 'Room' });
const noReferences = { media: {}, posts: {}, terms: {}, users: {} };

const makeWaiting = (overrides: Partial<WaitingItem> = {}): WaitingItem => ({
  kind: 'entry',
  id: '5',
  collection: 'event',
  title: 'Concert',
  state: 'edited',
  person: 'Nora',
  time: new Date().toISOString(),
  fields: [venue, room],
  before: { 'acf:venue': 'Church', 'acf:room': '' },
  after: { 'acf:venue': 'Barn', 'acf:room': '' },
  references: noReferences,
  ...overrides,
});

const concert = makeWaiting();
const festival = makeWaiting({ id: '6', title: 'Festival', state: 'new', before: {}, after: { 'acf:venue': 'Park', 'acf:room': '' } });

let api: FakeApi;
beforeEach(() => {
  api = fakeApi();
});

const renderReview = () => renderPage('/review', <ReviewPage />);

describe('ReviewPage', () => {
  it('says everything is on the website when nothing waits', async () => {
    api.answer('GET /changes', 200, []);
    renderReview();
    expect(await screen.findByText('Everything is on the website')).toBeInTheDocument();
  });

  it('shows a problem and tries again', async () => {
    api.answer('GET /changes', 500, { message: 'Server down.' });
    const { user } = renderReview();
    expect(await screen.findByText('Server down.')).toBeInTheDocument();

    api.answer('GET /changes', 200, []);
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByText('Everything is on the website')).toBeInTheDocument();
  });

  it('shows each change with the value before and after', async () => {
    api.answer('GET /changes', 200, [concert, festival]);
    renderReview();
    expect(await screen.findByRole('link', { name: 'Concert' })).toHaveAttribute('href', '/content/event/5');
    expect(screen.getAllByLabelText('Before')[0]).toHaveTextContent('Church');
    expect(screen.getByText('Barn')).toBeInTheDocument();
    expect(screen.getAllByText(/^Event, Nora, Just now$/)).toHaveLength(2);
    expect(screen.queryByText('Room')).toBeInTheDocument();
  });

  it('leaves the empty fields of a new entry out, with nothing before', async () => {
    api.answer('GET /changes', 200, [festival]);
    renderReview();
    await screen.findByText('Park');
    expect(screen.queryByText('Room')).not.toBeInTheDocument();
    expect(screen.queryByLabelText('Before')).not.toBeInTheDocument();
  });

  it('says a field changed when only its details did', async () => {
    api.answer('GET /changes', 200, [makeWaiting({ before: { 'acf:venue': 'Barn', 'acf:room': '' }, after: { 'acf:venue': 'Barn', 'acf:room': '' } })]);
    renderReview();
    expect(await screen.findByText('Barn (details changed)')).toBeInTheDocument();
    expect(screen.getByText('Changed')).toBeInTheDocument();
  });

  it('says a value was emptied', async () => {
    api.answer('GET /changes', 200, [makeWaiting({ after: { 'acf:venue': '', 'acf:room': '' } })]);
    renderReview();
    expect(await screen.findByText('Empty')).toBeInTheDocument();
  });

  it('links a page of settings to its own address', async () => {
    api.answer('GET /changes', 200, [makeWaiting({ kind: 'single', id: 'footer', collection: null, title: 'Footer' })]);
    renderReview();
    expect(await screen.findByRole('link', { name: 'Footer' })).toHaveAttribute('href', '/single/footer');
  });

  it('publishes one change', async () => {
    api.answer('GET /changes', 200, [concert]);
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'published' }]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('On the website now.')).toBeInTheDocument();
    expect(api.sent('POST /changes/publish')).toEqual([{ items: [{ kind: 'entry', id: '5' }], overwrite: false }]);
  });

  it('publishes all changes at once and counts them', async () => {
    api.answer('GET /changes', 200, [concert, festival]);
    api.answer('POST /changes/publish', 200, [
      { kind: 'entry', id: '5', status: 'published' },
      { kind: 'entry', id: '6', status: 'published' },
    ]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish 2 changes' }));
    expect(await screen.findByText('2 changes are on the website now.')).toBeInTheDocument();
    expect(api.sent('POST /changes/publish')[0]).toMatchObject({ items: [{ id: '5' }, { id: '6' }] });
  });

  it('says a change was sent for review when the person may not publish', async () => {
    api.answer('GET /changes', 200, [festival]);
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '6', status: 'sent' }]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('Sent for review. An editor can now publish it.')).toBeInTheDocument();
  });

  it('tells why publishing failed', async () => {
    api.answer('GET /changes', 200, [concert]);
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'failed', message: 'The field plugin is off.' }]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('The field plugin is off.')).toBeInTheDocument();
  });

  it('tells when the website does not answer', async () => {
    api.answer('GET /changes', 200, [concert]);
    api.answer('POST /changes/publish', 500, { message: 'Could not publish.' });
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish' }));
    expect(await screen.findByText('Could not publish.')).toBeInTheDocument();
  });

  it('asks before replacing a change made in WordPress, then publishes anyway', async () => {
    api.answer('GET /changes', 200, [concert]);
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'conflict', message: 'Changed in WordPress by Ann.' }]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish' }));
    const dialog = await screen.findByRole('dialog', { name: 'Someone changed this in WordPress' });
    expect(dialog).toHaveTextContent('Concert: Changed in WordPress by Ann. Publishing replaces that with the version from here.');

    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'published' }]);
    await user.click(within(dialog).getByRole('button', { name: 'Publish anyway' }));
    expect(await screen.findByText('On the website now.')).toBeInTheDocument();
    expect(api.sent('POST /changes/publish')[1]).toEqual({ items: [{ kind: 'entry', id: '5' }], overwrite: true });
  });

  it('can leave a conflict as it is', async () => {
    api.answer('GET /changes', 200, [concert]);
    api.answer('POST /changes/publish', 200, [{ kind: 'entry', id: '5', status: 'conflict', message: 'Changed.' }]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Publish' }));
    const dialog = await screen.findByRole('dialog', { name: 'Someone changed this in WordPress' });
    await user.click(within(dialog).getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    expect(api.sent('POST /changes/publish')).toHaveLength(1);
  });

  it('discards the changes to an entry after asking', async () => {
    api.answer('GET /changes', 200, [concert]);
    api.answer('DELETE /changes/entry/5', 200, { done: true });
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Discard' }));
    const dialog = await screen.findByRole('dialog', { name: 'Discard the changes to Concert?' });
    expect(dialog).toHaveTextContent('The entry goes back to what is on the website now.');
    await user.click(within(dialog).getByRole('button', { name: 'Discard changes' }));
    await waitFor(() => expect(api.routes()).toContain('DELETE /changes/entry/5'));
  });

  it('removes a new entry after asking, and tells when that fails', async () => {
    api.answer('GET /changes', 200, [festival]);
    api.answer('DELETE /changes/entry/6', 403, { message: 'You may not remove it.' });
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Remove' }));
    const dialog = await screen.findByRole('dialog', { name: 'Remove Festival?' });
    await user.click(within(dialog).getByRole('button', { name: 'Remove entry' }));
    expect(await screen.findByText('You may not remove it.')).toBeInTheDocument();
  });

  it('keeps everything when discarding is cancelled', async () => {
    api.answer('GET /changes', 200, [concert]);
    const { user } = renderReview();
    await user.click(await screen.findByRole('button', { name: 'Discard' }));
    await user.click(within(await screen.findByRole('dialog')).getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    expect(api.routes()).not.toContain('DELETE /changes/entry/5');
    expect(screen.getByRole('link', { name: 'Concert' })).toBeInTheDocument();
  });
});
