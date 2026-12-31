import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderField } from '../test/fieldsHarness';
import { makeField } from './fixtures';

const choices = [
  { value: 'red', label: 'Red' },
  { value: 'blue', label: 'Blue' },
];

describe('ChoiceControl as a select', () => {
  it('asks to choose while nothing is chosen, and picks one', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'select', label: 'Colour', choices }), null);
    const select = screen.getByRole('combobox', { name: 'Colour' });
    expect(select).toHaveTextContent('Choose');
    await user.click(select);
    await user.click(within(screen.getByRole('listbox')).getByRole('option', { name: 'Blue' }));
    expect(lastValue()).toBe('blue');
    expect(screen.getByRole('combobox', { name: 'Colour' })).toHaveTextContent('Blue');
  });

  it('offers to choose nothing only when the field allows it', async () => {
    const strict = renderField(makeField({ type: 'select', label: 'Colour', choices }), 'red');
    await strict.user.click(screen.getByRole('combobox', { name: 'Colour' }));
    expect(screen.queryByRole('option', { name: 'Nothing' })).not.toBeInTheDocument();
    await strict.user.keyboard('{Escape}');
    strict.unmount();

    const { user, lastValue } = renderField(makeField({ type: 'select', label: 'Colour', choices, allowNothing: true }), 'red');
    await user.click(screen.getByRole('combobox', { name: 'Colour' }));
    await user.click(screen.getByRole('option', { name: 'Nothing' }));
    expect(lastValue()).toBeNull();
  });
});

describe('ChoiceControl for several choices', () => {
  it('adds choices by their label and gives their values', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'select', label: 'Colours', choices, multiple: true }), ['red']);
    expect(screen.getByRole('button', { name: 'Red' })).toBeInTheDocument();
    await user.click(screen.getByRole('combobox', { name: 'Colours' }));
    await user.click(screen.getByRole('option', { name: 'Blue' }));
    expect(lastValue()).toEqual(['red', 'blue']);
  });

  it('takes a typed choice of its own, trimmed, where the field allows it', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'select', label: 'Colours', choices, multiple: true, allowCustom: true }), null);
    await user.type(screen.getByRole('combobox', { name: 'Colours' }), ' Teal {Enter}');
    expect(lastValue()).toEqual(['Teal']);
  });

  it('gives nothing once the last choice is removed', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'select', label: 'Colours', choices, multiple: true }), ['red']);
    await user.click(screen.getByRole('combobox', { name: 'Colours' }));
    await user.keyboard('{Backspace}');
    expect(lastValue()).toBeNull();
  });
});

describe('ChoiceControl as radio buttons with a choice of its own', () => {
  it('shows a stored value that is not a choice in the Other box, and changes it there', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'radio', label: 'Colour', choices, allowCustom: true }), 'teal');
    const other = screen.getByRole('textbox', { name: 'Other' });
    expect(other).toHaveValue('teal');
    expect(screen.getByLabelText('Red')).not.toBeChecked();
    await user.clear(other);
    expect(lastValue()).toBeNull();
    await user.type(other, 'X');
    expect(lastValue()).toBe('X');
  });
});

describe('ChoiceControl as a long button group', () => {
  it('becomes a select with more than five choices', () => {
    const many = ['a', 'b', 'c', 'd', 'e', 'f'].map((value) => ({ value, label: value.toUpperCase() }));
    renderField(makeField({ type: 'button_group', label: 'Letter', choices: many }), 'c');
    expect(screen.getByRole('combobox', { name: 'Letter' })).toHaveTextContent('C');
  });
});
