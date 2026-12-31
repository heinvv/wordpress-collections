import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderField } from '../test/fieldsHarness';
import { makeField, makeSubField } from './fixtures';

const name = makeSubField({ type: 'text', key: 'field_name', name: 'name', label: 'Name' });
const role = makeSubField({ type: 'text', key: 'field_role', name: 'role', label: 'Role' });
const bio = makeSubField({ type: 'textarea', key: 'field_bio', name: 'bio', label: 'Bio' });

const button = (label: string) => screen.getByRole('button', { name: label });

describe('RepeaterControl with a few small fields', () => {
  const team = makeField({ type: 'repeater', label: 'Team', subFields: [name, role] });

  it('shows each row on one line, with the labels as placeholders', () => {
    renderField(team, [{ field_name: 'Ann', field_role: 'Host' }]);
    expect(screen.getByPlaceholderText('Name')).toHaveValue('Ann');
    expect(screen.getByPlaceholderText('Role')).toHaveValue('Host');
  });

  it('changes a value in one row', async () => {
    const { user, lastValue } = renderField(team, [{ field_name: 'Ann', field_role: 'Host' }, { field_name: 'Bo', field_role: null }]);
    await user.type(screen.getAllByPlaceholderText('Role')[1], 'Chef');
    expect(lastValue()).toEqual([{ field_name: 'Ann', field_role: 'Host' }, { field_name: 'Bo', field_role: 'Chef' }]);
  });

  it('adds an empty row, with the default of each field', async () => {
    const withDefault = makeField({ type: 'repeater', label: 'Team', subFields: [name, { ...role, default_value: 'Guest' }] });
    const { user, lastValue } = renderField(withDefault, null);
    await user.click(button('Add row'));
    expect(lastValue()).toEqual([{ field_name: null, field_role: 'Guest' }]);
    expect(screen.getByPlaceholderText('Role')).toHaveValue('Guest');
  });

  it('moves rows up and down, and not past either end', async () => {
    const { user, lastValue } = renderField(team, [{ field_name: 'Ann', field_role: null }, { field_name: 'Bo', field_role: null }]);
    expect(button('Move row 1 up')).toBeDisabled();
    expect(button('Move row 2 down')).toBeDisabled();
    await user.click(button('Move row 1 down'));
    expect(lastValue()).toEqual([{ field_name: 'Bo', field_role: null }, { field_name: 'Ann', field_role: null }]);
    expect(screen.getAllByPlaceholderText('Name').map((input) => (input as HTMLInputElement).value)).toEqual(['Bo', 'Ann']);
  });

  it('removes a row, and gives nothing once the last one is gone', async () => {
    const { user, lastValue } = renderField(team, [{ field_name: 'Ann', field_role: null }]);
    await user.click(button('Remove row 1'));
    expect(lastValue()).toBeNull();
    expect(screen.queryByPlaceholderText('Name')).not.toBeInTheDocument();
  });

  it('keeps at least the rows the field needs, and adds no more than it allows', () => {
    renderField(makeField({ type: 'repeater', label: 'Team', subFields: [name], min: 1, max: 2, buttonLabel: 'Add a person' }), [{ field_name: 'Ann' }, { field_name: 'Bo' }]);
    expect(button('Add a person')).toBeDisabled();
    renderField(makeField({ type: 'repeater', label: 'Crew', subFields: [name], min: 1 }), [{ field_name: 'Cy' }]);
    expect(within(screen.getByRole('group', { name: 'Crew' })).getByRole('button', { name: 'Remove row 1' })).toBeDisabled();
  });

  it('offers no moving when the order is not kept', () => {
    renderField(makeField({ type: 'repeater', label: 'Tags', subFields: [name], isOrdered: false }), [{ field_name: 'Ann' }, { field_name: 'Bo' }]);
    expect(screen.queryByRole('button', { name: 'Move row 1 down' })).not.toBeInTheDocument();
    expect(button('Remove row 1')).toBeEnabled();
  });
});

describe('RepeaterControl with larger fields', () => {
  const people = makeField({ type: 'repeater', label: 'People', subFields: [name, bio] });

  it('shows each row folded, with its number and a preview of its first value', () => {
    renderField(people, [{ field_name: 'Ann', field_bio: 'Sings' }]);
    const row = screen.getByRole('button', { name: /^1/ });
    expect(row).toHaveAttribute('aria-expanded', 'false');
    expect(row).toHaveTextContent('Ann');
    expect(screen.queryByLabelText('Bio')).not.toBeInTheDocument();
  });

  it('unfolds a row to change it, and folds it again', async () => {
    const { user, lastValue } = renderField(people, [{ field_name: 'Ann', field_bio: '' }]);
    await user.click(screen.getByRole('button', { name: /^1/ }));
    await user.type(screen.getByLabelText('Bio'), 'Plays');
    expect(lastValue()).toEqual([{ field_name: 'Ann', field_bio: 'Plays' }]);
    await user.click(screen.getByRole('button', { name: /^1/ }));
    expect(screen.queryByLabelText('Bio')).not.toBeInTheDocument();
  });

  it('opens a new row right away', async () => {
    const { user } = renderField(people, null);
    await user.click(button('Add row'));
    expect(screen.getByRole('button', { name: /^1/ })).toHaveAttribute('aria-expanded', 'true');
    expect(screen.getByLabelText('Bio')).toBeInTheDocument();
  });

  it('folds rows whose fields depend on others, too', () => {
    const conditional = makeSubField({ type: 'text', key: 'field_stage', name: 'stage', label: 'Stage', conditions: [[{ field: 'field_name', operator: '!=empty', value: '' }]] });
    renderField(makeField({ type: 'repeater', label: 'People', subFields: [name, conditional] }), [{ field_name: 'Ann', field_stage: 'Main' }]);
    expect(screen.getByRole('button', { name: /^1/ })).toHaveAttribute('aria-expanded', 'false');
  });
});
