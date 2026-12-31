import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderField } from '../test/fieldsHarness';
import { makeField, makeSubField } from './fixtures';

const heading = makeSubField({ type: 'text', key: 'field_heading', name: 'heading', label: 'Heading' });
const photo = makeSubField({ type: 'image', key: 'field_photo', name: 'photo', label: 'Photo' });
const quote = makeSubField({ type: 'textarea', key: 'field_quote', name: 'quote', label: 'Quote' });

const sections = makeField({
  type: 'flexible_content',
  label: 'Sections',
  layouts: [
    { name: 'hero', label: 'Hero', subFields: [photo, heading] },
    { name: 'quote', label: 'Quote block', subFields: [quote] },
  ],
});

const button = (label: string) => screen.getByRole('button', { name: label });

describe('LayoutsControl', () => {
  it('shows each section by the name of its layout, with a preview that skips images', () => {
    renderField(sections, [{ acf_fc_layout: 'hero', field_photo: 4, field_heading: 'Welcome' }]);
    const row = screen.getByRole('button', { name: /^Hero/ });
    expect(row).toHaveTextContent('Welcome');
    expect(row).toHaveAttribute('aria-expanded', 'false');
  });

  it('shows a section of a layout that no longer exists by its stored name', () => {
    renderField(sections, [{ acf_fc_layout: 'gone' }]);
    expect(screen.getByRole('button', { name: /^gone/ })).toBeInTheDocument();
  });

  it('adds a section of the chosen layout, open to fill in', async () => {
    const { user, lastValue } = renderField(sections, null);
    await user.click(button('Add section'));
    await user.click(screen.getByRole('menuitem', { name: 'Quote block' }));
    expect(lastValue()).toEqual([{ acf_fc_layout: 'quote', field_quote: null }]);
    expect(screen.queryByRole('menu')).not.toBeInTheDocument();
    await user.type(screen.getByLabelText('Quote'), 'Hi');
    expect(lastValue()).toEqual([{ acf_fc_layout: 'quote', field_quote: 'Hi' }]);
  });

  it('opens and closes a section', async () => {
    const { user } = renderField(sections, [{ acf_fc_layout: 'quote', field_quote: 'Hello' }]);
    await user.click(screen.getByRole('button', { name: /^Quote block/ }));
    expect(screen.getByLabelText('Quote')).toHaveValue('Hello');
    await user.click(screen.getByRole('button', { name: /^Quote block/ }));
    expect(screen.queryByLabelText('Quote')).not.toBeInTheDocument();
  });

  it('moves and removes sections by name', async () => {
    const { user, lastValue } = renderField(sections, [
      { acf_fc_layout: 'hero', field_heading: 'A' },
      { acf_fc_layout: 'quote', field_quote: 'B' },
    ]);
    expect(button('Move Hero up')).toBeDisabled();
    await user.click(button('Move Quote block up'));
    expect(lastValue()).toEqual([
      { acf_fc_layout: 'quote', field_quote: 'B' },
      { acf_fc_layout: 'hero', field_heading: 'A' },
    ]);
    await user.click(button('Remove Hero'));
    expect(lastValue()).toEqual([{ acf_fc_layout: 'quote', field_quote: 'B' }]);
  });

  it('keeps to the least and most sections of the field', () => {
    renderField({ ...sections, min: 1, max: 1, buttonLabel: 'Add block' }, [{ acf_fc_layout: 'quote', field_quote: 'B' }]);
    expect(button('Add block')).toBeDisabled();
    expect(button('Remove Quote block')).toBeDisabled();
  });
});
