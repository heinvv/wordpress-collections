import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { registerFieldControl, type CustomControlProps } from '../extensions';
import { renderWithApp } from '../test/render';
import { EntryContext } from './EntryContext';
import { FieldControl } from './FieldControl';
import { makeField } from './fixtures';

const CountedText = ({ Default, collection, values, ...props }: CustomControlProps) => (
  <>
    <Default {...props} />
    <output>{`${String(props.value ?? '').length} letters in ${collection} with ${Object.keys(values).length} values`}</output>
  </>
);

describe('FieldControl with a control an add-on registered', () => {
  it('shows it with the default control, the collection and the values of the entry', () => {
    registerFieldControl({ match: { collection: 'event', name: 'tagline' }, render: CountedText });
    renderWithApp(
      <EntryContext.Provider value={{ collection: 'event', id: 5, values: { 'acf:tagline': 'Loud', 'acf:venue': 'Hall' } }}>
        <FieldControl field={makeField({ type: 'text', name: 'tagline', label: 'Tagline' })} value="Loud" onChange={() => {}} controlId="tagline" />
      </EntryContext.Provider>,
    );
    expect(screen.getByRole('textbox')).toHaveValue('Loud');
    expect(screen.getByText('4 letters in event with 2 values')).toBeInTheDocument();
  });

  it('leaves fields of other collections alone', () => {
    registerFieldControl({ match: { collection: 'news', name: 'subtitle' }, render: CountedText });
    renderWithApp(<FieldControl field={makeField({ type: 'text', name: 'subtitle', label: 'Subtitle' })} value="Hi" onChange={() => {}} controlId="subtitle" />);
    expect(screen.queryByRole('status')).not.toBeInTheDocument();
    expect(screen.queryByText(/letters in/)).not.toBeInTheDocument();
  });
});
