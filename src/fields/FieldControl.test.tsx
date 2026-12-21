import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { registerFieldType } from '../extensions';
import { formatValue } from '../format';
import { renderWithApp } from '../test/render';
import type { ControlProps } from './controlTypes';
import { FieldControl } from './FieldControl';
import { makeField } from './fixtures';

const noReferences = { media: {}, posts: {}, terms: {}, users: {} };

const Stars = ({ value, controlId }: ControlProps) => <output id={controlId}>{`${value} stars`}</output>;

const show = (overrides: Parameters<typeof makeField>[0], value: unknown) =>
  renderWithApp(<FieldControl field={makeField(overrides)} value={value} onChange={() => {}} controlId="field" />);

describe('FieldControl', () => {
  it('shows the built-in control of a type', () => {
    show({ type: 'true_false' }, true);
    expect(screen.getByRole('switch')).toBeChecked();
  });

  it('shows a type nobody registered as text', () => {
    show({ type: 'unknown_type' }, 'Hello');
    expect(screen.getByRole('textbox')).toHaveValue('Hello');
  });

  it('shows the control an add-on registered for its own type, and for fields that ask for that look', () => {
    registerFieldType('stars', { control: Stars, format: (value) => '★'.repeat(Number(value)) });
    show({ type: 'stars' }, 3);
    expect(screen.getByText('3 stars')).toBeInTheDocument();
    show({ type: 'number', control: 'stars' }, 4);
    expect(screen.getByText('4 stars')).toBeInTheDocument();
    expect(formatValue(makeField({ type: 'stars' }), 2, noReferences)).toBe('★★');
  });

  it('only borrows the look of a built-in type that takes the same kind of value', () => {
    show({ type: 'text', control: 'gallery' }, 'Hello');
    expect(screen.getByRole('textbox')).toHaveValue('Hello');
  });
});
