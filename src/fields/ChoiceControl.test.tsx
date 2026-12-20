import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { renderWithApp } from '../test/render';
import { ChoiceControl } from './ChoiceControl';
import { makeField } from './fixtures';

const choices = [
  { value: 'red', label: 'Red' },
  { value: 'blue', label: 'Blue' },
];

const renderChoice = (overrides: Parameters<typeof makeField>[0], value: unknown) => {
  const onChange = vi.fn();
  const view = renderWithApp(<ChoiceControl field={makeField({ choices, ...overrides })} value={value} onChange={onChange} controlId="colour" />);
  return { onChange, ...view };
};

describe('ChoiceControl', () => {
  it('ticks and unticks checkboxes, in the order of the choices', async () => {
    const { user, onChange } = renderChoice({ type: 'checkbox' }, ['blue']);
    await user.click(screen.getByLabelText('Red'));
    expect(onChange).toHaveBeenLastCalledWith(['red', 'blue']);
  });

  it('clears the value when the last box is unticked', async () => {
    const { user, onChange } = renderChoice({ type: 'checkbox' }, ['red']);
    await user.click(screen.getByLabelText('Red'));
    expect(onChange).toHaveBeenLastCalledWith(null);
  });

  it('keeps a stored value that is no longer a choice, so it is not lost on save', () => {
    renderChoice({ type: 'checkbox' }, ['green']);
    expect(screen.getByLabelText('green')).toBeChecked();
  });

  it('adds an own choice with Enter when the field allows it', async () => {
    const { user, onChange } = renderChoice({ type: 'checkbox', allowCustom: true }, ['red']);
    await user.type(screen.getByRole('textbox', { name: 'Other' }), 'Teal{Enter}');
    expect(onChange).toHaveBeenLastCalledWith(['red', 'Teal']);
  });

  it('picks one radio choice', async () => {
    const { user, onChange } = renderChoice({ type: 'radio' }, 'red');
    await user.click(screen.getByLabelText('Blue'));
    expect(onChange).toHaveBeenLastCalledWith('blue');
  });

  it('does not let a button group become empty unless the field allows it', async () => {
    const { user, onChange } = renderChoice({ type: 'button_group' }, 'red');
    await user.click(screen.getByRole('button', { name: 'Red' }));
    expect(onChange).not.toHaveBeenCalled();
  });
});
