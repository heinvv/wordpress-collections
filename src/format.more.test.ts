import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { registerFieldType } from './extensions';
import { makeField } from './fields/fixtures';
import { formatDate, formatDetailed, formatMoment, formatMonth, formatValue } from './format';
import type { References } from './types';

const noReferences: References = { media: {}, posts: {}, terms: {}, users: {} };
const show = (type: string, value: unknown, overrides = {}) => formatValue(makeField({ type, ...overrides }), value, noReferences);

describe('formatValue, more kinds of field', () => {
  it('shows dates and times the way people read them', () => {
    expect(show('date_picker', '20261219')).toMatch(/Dec.*2026/);
    expect(show('date_time_picker', '2026-12-19 14:30:00')).toMatch(/Dec.*2026, 14:30$/);
    expect(show('time_picker', '09:15:00')).toBe('09:15');
  });

  it('shows the link title, or the address without one', () => {
    expect(show('link', { title: 'Tickets', url: 'https://example.test/tickets' })).toBe('Tickets');
    expect(show('link', { title: '', url: 'https://example.test/tickets' })).toBe('https://example.test/tickets');
  });

  it('shows ids when the referenced item is unknown', () => {
    expect(show('taxonomy', [4, 5])).toBe('#4, #5');
    expect(show('user', 2)).toBe('#2');
    expect(show('post_object', 9)).toBe('9');
    expect(show('image', 7)).toBe('#7');
  });

  it('groups thousands in large numbers, keeps small ones as typed, and attaches units on request', () => {
    expect(show('number', '12500')).toMatch(/^12.500$/);
    expect(show('number', '950')).toBe('950');
    expect(show('number', 'many')).toBe('many');
    expect(show('number', '5', { append: '%', isAffixAttached: true })).toBe('5%');
  });

  it('shows the value itself for a type it does not know', () => {
    expect(show('color_picker', '#ff0000')).toBe('#ff0000');
  });

  it('uses the format of a field type an add-on registered', () => {
    registerFieldType('stars', { format: (value) => '★'.repeat(Number(value)) });
    expect(show('stars', 3)).toBe('★★★');
  });

  it('shows a single choice by its label', () => {
    expect(show('radio', 'b', { choices: [{ value: 'b', label: 'Blue' }] })).toBe('Blue');
  });
});

describe('formatDetailed', () => {
  it('writes one line per repeater row, leaving out switches that are off', () => {
    const repeater = makeField({
      type: 'repeater',
      subFields: [makeField({ type: 'text', key: 'field_song', name: 'song' }), makeField({ type: 'true_false', key: 'field_encore', name: 'encore' })],
    });
    const rows = [
      { field_song: 'Intro', field_encore: false },
      { field_song: 'Finale', field_encore: true },
    ];
    expect(formatDetailed(repeater, rows, noReferences)).toBe('Intro\nFinale, Yes');
  });

  it('formats other fields as their value', () => {
    expect(formatDetailed(makeField({ type: 'text' }), 'Plain', noReferences)).toBe('Plain');
  });
});

describe('formatDate and formatMonth', () => {
  it('leave a value they cannot read as it is', () => {
    expect(formatDate('someday')).toBe('someday');
    expect(formatMonth('later')).toBe('later');
  });

  it('name the month', () => {
    expect(formatMonth('2026-12')).toBe('December 2026');
  });
});

describe('formatMoment, longer ago', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-19T15:00:00'));
  });
  afterEach(() => vi.useRealTimers());

  it('gives the day this year, and the year before that', () => {
    expect(formatMoment('2026-03-02T10:00:00')).not.toMatch(/2026/);
    expect(formatMoment('2025-03-02T10:00:00')).toMatch(/2025/);
  });
});
