import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { renderField } from '../test/fieldsHarness';
import { makeField } from './fixtures';

const speakers = [
  { id: 4, label: 'Ann', hint: 'Speaker since 2020' },
  { id: 5, label: 'Bo', hint: '' },
  { id: 6, label: 'Cy', hint: '' },
];

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
  api.answer('GET /choices?field=field_speaker&search=', 200, speakers);
  api.answer('GET /choices?field=field_speaker&search=an', 200, [speakers[0]]);
});

const speaker = makeField({ type: 'post_object', key: 'field_speaker', name: 'speaker', label: 'Speaker' });
const options = () => within(screen.getByRole('listbox')).getAllByRole('option');

describe('ReferenceControl for one item', () => {
  it('asks the website for choices only once it opens', async () => {
    const { user } = renderField(speaker, null);
    expect(api.calls).toEqual([]);
    await user.click(screen.getByLabelText('Speaker'));
    await waitFor(() => expect(options()).toHaveLength(3));
    expect(options()[0]).toHaveTextContent('Speaker since 2020');
  });

  it('searches as the person types', async () => {
    const { user } = renderField(speaker, null);
    await user.type(screen.getByLabelText('Speaker'), 'an');
    await waitFor(() => expect(options()).toHaveLength(1));
    expect(api.routes()).toContain('GET /choices?field=field_speaker&search=an');
  });

  it('picks a choice and shows it by name', async () => {
    const { user, lastValue } = renderField(speaker, null);
    await user.click(screen.getByLabelText('Speaker'));
    await user.click(await screen.findByRole('option', { name: /Bo/ }));
    expect(lastValue()).toBe(5);
    expect(screen.getByLabelText('Speaker')).toHaveValue('Bo');
  });

  it('shows a stored item by its known name, or else by its number', () => {
    renderField(speaker, 4, { references: { posts: { 4: 'Ann' } } });
    renderField({ ...speaker, label: 'Host' }, 9);
    expect(screen.getByLabelText('Speaker')).toHaveValue('Ann');
    expect(screen.getByLabelText('Host')).toHaveValue('#9');
  });

  it('leaves out the items the field excludes', async () => {
    const { user } = renderField({ ...speaker, excluded: [5] }, null);
    await user.click(screen.getByLabelText('Speaker'));
    await waitFor(() => expect(options().map((option) => option.textContent)).toEqual(['AnnSpeaker since 2020', 'Cy']));
  });

  it('says when nothing is found', async () => {
    api.answer('GET /choices?field=field_speaker&search=', 200, []);
    const { user } = renderField(speaker, null);
    await user.click(screen.getByLabelText('Speaker'));
    expect(await screen.findByText('Nothing found')).toBeInTheDocument();
  });

  it('empties the field', async () => {
    const { user, lastValue } = renderField(speaker, 4, { references: { posts: { 4: 'Ann' } } });
    await user.click(screen.getByLabelText('Speaker'));
    await user.click(screen.getByRole('button', { name: 'Clear' }));
    expect(lastValue()).toBeNull();
  });
});

describe('ReferenceControl for several items', () => {
  const panel = { ...speaker, type: 'relationship', label: 'Panel', multiple: true, max: 2 };

  it('adds picks to the list and keeps their names', async () => {
    const { user, lastValue } = renderField(panel, [4], { references: { posts: { 4: 'Ann' } } });
    expect(screen.getByRole('button', { name: 'Ann' })).toBeInTheDocument();
    await user.click(screen.getByLabelText('Panel'));
    await user.click(await screen.findByRole('option', { name: /Bo/ }));
    expect(lastValue()).toEqual([4, 5]);
    expect(screen.getByRole('button', { name: 'Bo' })).toBeInTheDocument();
  });

  it('offers no more choices once the list is full, but lets the picked ones go', async () => {
    const { user } = renderField(panel, [4, 5], { references: { posts: { 4: 'Ann', 5: 'Bo' } } });
    await user.click(screen.getByLabelText('Panel'));
    await waitFor(() => expect(options()).toHaveLength(3));
    expect(screen.getByRole('option', { name: /Cy/ })).toHaveAttribute('aria-disabled', 'true');
    expect(screen.getByRole('option', { name: /Bo/ })).not.toHaveAttribute('aria-disabled', 'true');
  });

  it('gives nothing once the last pick is removed', async () => {
    const { user, lastValue } = renderField(panel, [4], { references: { posts: { 4: 'Ann' } } });
    expect(screen.getByLabelText('Panel')).not.toHaveAttribute('placeholder');
    await user.click(screen.getByLabelText('Panel'));
    await user.keyboard('{Backspace}');
    expect(lastValue()).toBeNull();
    expect(screen.getByRole('combobox', { name: 'Panel' })).toHaveAttribute('placeholder', 'Search');
  });

  it('looks up people and terms among their own kind', () => {
    renderField({ ...speaker, type: 'user', label: 'Author' }, 2, { references: { users: { 2: 'Dee' } } });
    renderField({ ...speaker, type: 'taxonomy', label: 'Genre', multiple: true }, [8, 'jazz'], { references: { terms: { 8: 'Folk' } } });
    expect(screen.getByLabelText('Author')).toHaveValue('Dee');
    expect(screen.getByRole('button', { name: 'Folk' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'jazz' })).toBeInTheDocument();
  });
});
