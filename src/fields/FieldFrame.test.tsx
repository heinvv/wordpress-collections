import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { renderField } from '../test/fieldsHarness';
import { makeField, makeSubField } from './fixtures';

const photo = (id: number) => ({ id, title: `Photo ${id}`, fileName: `photo-${id}.jpg`, alt: '', isImage: true, url: `/p${id}.jpg`, thumbnail: `/p${id}-small.jpg`, large: null, width: 10, height: 10, size: '' });

describe('FieldFrame', () => {
  it('labels the input, marks a required field and shows the instructions', () => {
    renderField(makeField({ type: 'text', label: 'Venue', required: true, instructions: 'Where it takes place.' }), null);
    expect(screen.getByLabelText('Venue *')).toBeInTheDocument();
    expect(screen.getByText('Where it takes place.')).toBeInTheDocument();
  });

  it('names a group of inputs after the field', () => {
    renderField(makeField({ type: 'link', label: 'Tickets' }), null);
    expect(screen.getByRole('group', { name: 'Tickets' })).toBeInTheDocument();
  });

  it('shows the field name to people who asked to see keys', () => {
    renderField(makeField({ type: 'text', label: 'Venue', name: 'venue_name' }), null, { showsKeys: true });
    expect(screen.getByText('venue_name')).toBeInTheDocument();
  });

  it('copies the field key with one click', async () => {
    renderField(makeField({ type: 'text', label: 'Venue', name: 'venue_name' }), null, { showsKeys: true });
    const writeText = vi.spyOn(navigator.clipboard, 'writeText').mockResolvedValue(undefined);

    fireEvent.click(screen.getByRole('button', { name: 'Copy venue_name' }));

    expect(writeText).toHaveBeenCalledWith('venue_name');
    expect(await screen.findByRole('button', { name: 'Copied venue_name' })).toBeInTheDocument();
    writeText.mockRestore();
  });

  it('shows what is wrong with the value', () => {
    renderField(makeField({ type: 'text', label: 'Venue' }), null, { problem: 'Too short.' });
    expect(screen.getByRole('alert')).toHaveTextContent('Too short.');
    expect(screen.getByLabelText('Venue').closest('.Mui-error')).not.toBeNull();
  });

  it('says what a field it cannot change holds', () => {
    renderField({ ...makeField({ type: 'text', label: 'Venue' }), supported: false }, null);
    expect(screen.getByText('This field can only be changed in WordPress.')).toBeInTheDocument();
    renderField({ ...makeField({ type: 'text', label: 'Code' }), supported: false, notice: 'Set by the theme.' }, null);
    expect(screen.getByText('Set by the theme.')).toBeInTheDocument();
  });

  it('marks a field with a waiting change and shows the website value under it', () => {
    renderField(makeField({ type: 'text', label: 'Venue' }), 'Barn', { website: { value: 'Church' } });
    expect(screen.getByRole('img', { name: 'Changed' })).toBeInTheDocument();
    expect(screen.getByRole('note', { name: 'Venue on the website' })).toHaveTextContent('On the website: Church');
  });

  it('marks a sub-field it shows by its key only, not as a field of the entry', () => {
    const { container } = renderField(makeSubField({ type: 'text', label: 'Street' }), null);
    expect(container.querySelector('[data-field-id]')).toBeNull();
    expect(container.querySelector('[data-field="text"]')).not.toBeNull();
  });
});

describe('WebsiteValue', () => {
  it('says the website has nothing yet', () => {
    renderField(makeField({ type: 'text', label: 'Venue' }), 'Barn', { website: { value: null } });
    expect(screen.getByRole('note', { name: 'Venue on the website' })).toHaveTextContent('On the website: Empty');
  });

  it('says when only details differ that the text does not show', () => {
    renderField(makeField({ type: 'link', label: 'Tickets' }), { title: 'Buy', url: 'https://x.test', target: '_blank' }, { website: { value: { title: 'Buy', url: 'https://x.test', target: '' } } });
    expect(screen.getByRole('note', { name: 'Tickets on the website' })).toHaveTextContent('(other details)');
  });

  it('shows the website photos rather than their names', () => {
    renderField(makeField({ type: 'gallery', label: 'Photos' }), [3], { website: { value: [1, 2] }, references: { media: { 1: photo(1), 2: photo(2), 3: photo(3) } } });
    const note = screen.getByRole('note', { name: 'Photos on the website' });
    expect(note.querySelectorAll('img')).toHaveLength(2);
    expect(note).toHaveTextContent('On the website');
    expect(note).not.toHaveTextContent('On the website:');
  });

  it('puts the website value back for someone who may change it', async () => {
    const onUse = vi.fn();
    const { user } = renderField(makeField({ type: 'text', label: 'Venue' }), 'Barn', { website: { value: 'Church', onUse } });
    await user.click(screen.getByRole('button', { name: 'Use this for Venue' }));
    expect(onUse).toHaveBeenCalledOnce();
  });
});
