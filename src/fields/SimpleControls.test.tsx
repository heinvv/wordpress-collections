import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderField } from '../test/fieldsHarness';
import { makeField } from './fixtures';

describe('TextControl', () => {
  it('gives the text, and nothing once it is emptied', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'text', label: 'Venue' }), 'Hall');
    await user.type(screen.getByLabelText('Venue'), 's');
    expect(lastValue()).toBe('Halls');
    await user.clear(screen.getByLabelText('Venue'));
    expect(lastValue()).toBeNull();
  });

  it('asks for an address, an email or a password with the right kind of input', () => {
    renderField(makeField({ type: 'email', label: 'Email' }), null);
    renderField(makeField({ type: 'url', label: 'Website' }), null);
    renderField(makeField({ type: 'password', label: 'Secret' }), null);
    expect(screen.getByLabelText('Email')).toHaveAttribute('type', 'email');
    expect(screen.getByLabelText('Website')).toHaveAttribute('type', 'url');
    expect(screen.getByLabelText('Secret')).toHaveAttribute('type', 'password');
  });

  it('gives a long text several lines', () => {
    renderField(makeField({ type: 'textarea', label: 'About' }), 'First line');
    expect(screen.getByLabelText('About').tagName).toBe('TEXTAREA');
  });

  it('shows what comes before and after the value, and the placeholder', () => {
    renderField(makeField({ type: 'text', label: 'Price', prepend: '€', append: 'per night', placeholder: 'Amount' }), null);
    expect(screen.getByText('€')).toBeInTheDocument();
    expect(screen.getByText('per night')).toBeInTheDocument();
    expect(screen.getByLabelText('Price')).toHaveAttribute('placeholder', 'Amount');
  });
});

describe('NumberControl', () => {
  it('keeps to the limits of the field and gives the typed number', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'number', label: 'Seats', min: 1, max: 99, step: 1 }), null);
    const input = screen.getByLabelText('Seats');
    expect(input).toHaveAttribute('min', '1');
    expect(input).toHaveAttribute('max', '99');
    expect(input).toHaveAttribute('step', '1');
    await user.type(input, '42');
    expect(lastValue()).toBe('42');
  });

  it('allows any step when the field sets none, and gives nothing once emptied', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'range', label: 'Score' }), '7');
    expect(screen.getByLabelText('Score')).toHaveAttribute('step', 'any');
    await user.clear(screen.getByLabelText('Score'));
    expect(lastValue()).toBeNull();
  });

  it('does not change the number when the page is scrolled over it', () => {
    renderField(makeField({ type: 'number', label: 'Seats' }), '3');
    const input = screen.getByLabelText('Seats');
    input.focus();
    fireEvent.wheel(input);
    expect(input).not.toHaveFocus();
  });
});

describe('SwitchControl', () => {
  it('switches on and off', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'true_false', label: 'Sold out' }), false);
    await user.click(screen.getByRole('switch', { name: 'Sold out' }));
    expect(lastValue()).toBe(true);
    await user.click(screen.getByRole('switch', { name: 'Sold out' }));
    expect(lastValue()).toBe(false);
  });
});

describe('DateControl', () => {
  it('shows a stored date in the date input and stores a picked one in the field format', () => {
    const { lastValue } = renderField(makeField({ type: 'date_picker', label: 'Day' }), '20261231');
    const input = screen.getByLabelText('Day');
    expect(input).toHaveValue('2026-12-31');
    fireEvent.change(input, { target: { value: '2027-01-02' } });
    expect(lastValue()).toBe('20270102');
  });

  it('uses the storage format the field asks for', () => {
    const { lastValue } = renderField(makeField({ type: 'date_picker', label: 'Day', storageFormat: 'Y-m-d' }), '2026-12-31');
    fireEvent.change(screen.getByLabelText('Day'), { target: { value: '2027-03-04' } });
    expect(lastValue()).toBe('2027-03-04');
  });

  it('stores a time with seconds, and nothing once it is emptied', () => {
    const { lastValue } = renderField(makeField({ type: 'time_picker', label: 'Doors' }), '19:30:00');
    const input = screen.getByLabelText('Doors');
    expect(input).toHaveValue('19:30');
    fireEvent.change(input, { target: { value: '20:15' } });
    expect(lastValue()).toBe('20:15:00');
    fireEvent.change(input, { target: { value: '' } });
    expect(lastValue()).toBeNull();
  });

  it('stores a date and time the way WordPress does', () => {
    const { lastValue } = renderField(makeField({ type: 'date_time_picker', label: 'Starts' }), '2026-12-31 20:00:00');
    const input = screen.getByLabelText('Starts');
    expect(input).toHaveValue('2026-12-31T20:00');
    fireEvent.change(input, { target: { value: '2027-01-01T09:45' } });
    expect(lastValue()).toBe('2027-01-01 09:45:00');
    fireEvent.change(input, { target: { value: '' } });
    expect(lastValue()).toBeNull();
  });
});

describe('ColorControl', () => {
  it('picks a colour with the swatch or by typing it', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'color_picker', label: 'Accent' }), '#112233');
    const swatch = screen.getByLabelText('Pick Accent');
    expect(swatch).toHaveValue('#112233');
    fireEvent.input(swatch, { target: { value: '#445566' } });
    expect(lastValue()).toBe('#445566');
    await user.clear(screen.getByLabelText('Accent'));
    expect(lastValue()).toBeNull();
    await user.type(screen.getByLabelText('Accent'), 'red');
    expect(lastValue()).toBe('red');
  });

  it('shows white on the swatch while the typed colour is not a full hex code', () => {
    renderField(makeField({ type: 'color_picker', label: 'Accent' }), 'teal');
    expect(screen.getByLabelText('Pick Accent')).toHaveValue('#ffffff');
  });
});
