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
    ['file', 'Choose a file'],
    ['google map', 'Map'],
    ['gallery', 'Choose images'],
    ['radio', 'Option one'],
    ['button group', 'Option two'],
    ['date time picker', '12 May, 14:30'],
    ['time picker', '14:30'],
    ['color picker', '#2563eb'],
    ['icon picker', 'Choose an icon'],
    ['oembed', 'https://youtube.com/…'],
    ['url', 'https://'],
    ['password', '••••••••'],
    ['number', '12'],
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

  it('draws a range as a slider, without a text', () => {
    const { container } = renderWithApp(<FieldSample type="range" />);
    expect(container.textContent).toBe('');
    expect(container.firstElementChild).not.toBeEmptyDOMElement();
  });

  it('draws choices as boxes or circles to tick', () => {
    renderWithApp(<FieldSample type="checkbox" />);
    expect(screen.getByText('Option one')).toBeInTheDocument();
  });
});
