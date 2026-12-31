import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderField } from '../test/fieldsHarness';
import { makeField, makeSubField } from './fixtures';

const link = makeField({ type: 'link', label: 'Tickets' });

describe('LinkControl', () => {
  it('builds a link from its text and address', async () => {
    const { user, lastValue } = renderField(link, null);
    await user.type(screen.getByLabelText('Link text'), 'Buy');
    expect(lastValue()).toEqual({ title: 'Buy', url: '', target: '' });
    await user.type(screen.getByLabelText('Web address'), 'https://x.test');
    expect(lastValue()).toEqual({ title: 'Buy', url: 'https://x.test', target: '' });
  });

  it('opens in a new tab when ticked', async () => {
    const { user, lastValue } = renderField(link, { title: 'Buy', url: 'https://x.test', target: '_blank' });
    const newTab = screen.getByLabelText('Open in a new tab');
    expect(newTab).toBeChecked();
    await user.click(newTab);
    expect(lastValue()).toEqual({ title: 'Buy', url: 'https://x.test', target: '' });
  });

  it('gives nothing once text and address are both empty', async () => {
    const { user, lastValue } = renderField(link, { title: 'B', url: '', target: '' });
    await user.clear(screen.getByLabelText('Link text'));
    expect(lastValue()).toBeNull();
  });
});

describe('GroupControl', () => {
  const group = makeField({
    type: 'group',
    label: 'Address',
    subFields: [
      makeSubField({ type: 'text', key: 'field_street', name: 'street', label: 'Street' }),
      makeSubField({ type: 'text', key: 'field_flat', name: 'flat', label: 'Flat', conditions: [[{ field: 'field_street', operator: '!=empty', value: '' }]] }),
    ],
  });

  it('shows the fields inside it and changes one of them', async () => {
    const { user, lastValue } = renderField(group, null);
    expect(screen.getByRole('group', { name: 'Address' })).toBeInTheDocument();
    await user.type(screen.getByLabelText('Street'), 'M');
    expect(lastValue()).toEqual({ field_street: 'M' });
  });

  it('shows a field inside it once the value it depends on is filled in', async () => {
    const { user } = renderField(group, { field_street: null });
    expect(screen.queryByLabelText('Flat')).not.toBeInTheDocument();
    await user.type(screen.getByLabelText('Street'), 'Main');
    expect(screen.getByLabelText('Flat')).toBeInTheDocument();
  });
});
