import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderWithApp } from '../test/render';
import { FieldSample } from './FieldSample';

describe('FieldSample', () => {
  it.each([
    ['email', 'name@example.com'],
    ['date picker', '12 May'],
    ['select', 'Choose…'],
    ['image', 'Choose an image'],
    ['text', 'Some text'],
    ['link', 'Link text'],
  ])('draws a %s field as its control, with a sample value', (type, sample) => {
    renderWithApp(<FieldSample type={type} />);
    expect(screen.getByText(sample)).toBeInTheDocument();
    expect(screen.queryByText(type)).not.toBeInTheDocument();
  });

  it('draws a true or false field as a switch that says No', () => {
    renderWithApp(<FieldSample type="true false" />);
    expect(screen.getByText('No')).toBeInTheDocument();
  });

  it('draws a text editor with its toolbar', () => {
    renderWithApp(<FieldSample type="wysiwyg" />);
    expect(screen.getByText('H2')).toBeInTheDocument();
    expect(screen.getByText('Link')).toBeInTheDocument();
  });

  it('draws choices as boxes or circles to tick', () => {
    renderWithApp(<FieldSample type="checkbox" />);
    expect(screen.getByText('Option one')).toBeInTheDocument();
  });
});
