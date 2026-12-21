import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { makeField, makeSubField } from './fields/fixtures';
import { formatDetailed, formatMoment, formatValue, fromInputDate, toInputDate, toPlainText } from './format';
import type { References } from './types';

const references: References = {
  media: { '7': { id: 7, fileName: 'boat.png' } as References['media'][string] },
  posts: { '1': 'Hello world!' },
  terms: { '4': 'Sloops' },
  users: { '2': 'Ada' },
};

describe('dates for the date input', () => {
  it('turns ACF Ymd into an input date and back', () => {
    expect(toInputDate('20270401')).toBe('2027-04-01');
    expect(fromInputDate('2027-04-01')).toBe('20270401');
  });

  it('leaves other storage formats alone and clears empty input', () => {
    expect(toInputDate('2027-04-01', 'Y-m-d')).toBe('2027-04-01');
    expect(fromInputDate('', 'Ymd')).toBeNull();
  });
});

describe('formatValue', () => {
  it('says yes or no for true/false', () => {
    expect(formatValue(makeField({ type: 'true_false' }), true, references)).toBe('Yes');
    expect(formatValue(makeField({ type: 'true_false' }), null, references)).toBe('No');
  });

  it('shows nothing for an empty value', () => {
    expect(formatValue(makeField({ type: 'text' }), '', references)).toBe('');
    expect(formatValue(makeField({ type: 'checkbox' }), [], references)).toBe('');
  });

  it('adds the unit to numbers', () => {
    expect(formatValue(makeField({ type: 'number', append: 'kg' }), 7, references)).toBe('7 kg');
  });

  it('shows prices with the shop decimals and its currency symbol', () => {
    const price = makeField({ type: 'number', prepend: '$', isAffixAttached: true, decimals: 2 });
    expect(formatValue(price, '22', references)).toBe('$22.00');
    expect(formatValue(price, '9.95', references)).toBe('$9.95');
    expect(formatValue(price, '9.955', references)).toBe('$9.96');
    expect(formatValue(price, '12500', references)).toBe('$12,500.00');
    expect(formatValue(makeField({ type: 'number', append: '€', decimals: 2 }), '22', references)).toBe('22.00 €');
    expect(formatValue(makeField({ type: 'number', prepend: '¥', isAffixAttached: true, decimals: 0 }), '1500', references)).toBe('¥1500');
  });

  it('shows choice labels, not values', () => {
    const field = makeField({ type: 'checkbox', choices: [{ value: 'red', label: 'Red' }, { value: 'blue', label: 'Blue' }] });
    expect(formatValue(field, ['red', 'blue', 'own'], references)).toBe('Red, Blue, own');
  });

  it('names referenced posts, terms, users and files', () => {
    expect(formatValue(makeField({ type: 'post_object' }), 1, references)).toBe('Hello world!');
    expect(formatValue(makeField({ type: 'taxonomy' }), [4, 9], references)).toBe('Sloops, #9');
    expect(formatValue(makeField({ type: 'user' }), 2, references)).toBe('Ada');
    expect(formatValue(makeField({ type: 'image' }), 7, references)).toBe('boat.png');
  });

  it('counts photos and rows', () => {
    expect(formatValue(makeField({ type: 'gallery' }), [1], references)).toBe('1 photo');
    expect(formatValue(makeField({ type: 'repeater' }), [{}, {}], references)).toBe('2 rows');
  });

  it('joins the filled parts of a group', () => {
    const field = makeField({ type: 'group', subFields: [makeSubField({ type: 'text', name: 'make' }), makeSubField({ type: 'number', name: 'power', append: 'hp' })] });
    expect(formatValue(field, { field_make: 'Volvo', field_power: 150 }, references)).toBe('Volvo, 150 hp');
  });

  it('leaves tags out of a text field, and other signs in', () => {
    expect(formatValue(makeField({ type: 'text' }), 'Large or small,<br />come in', references)).toBe('Large or small, come in');
    expect(formatValue(makeField({ type: 'text' }), '1 < 2 & 3 > 2', references)).toBe('1 < 2 & 3 > 2');
  });

  it('shows rich text as plain text', () => {
    expect(formatValue(makeField({ type: 'wysiwyg' }), '<p>Some <b>rich</b></p><p>text</p>', references)).toBe('Some rich text');
  });
});

describe('formatDetailed', () => {
  it('writes one line per flexible content row, with its layout', () => {
    const field = makeField({
      type: 'flexible_content',
      layouts: [{ name: 'quote', label: 'Quote', subFields: [makeSubField({ type: 'text', name: 'quote' })] }],
    });
    expect(formatDetailed(field, [{ acf_fc_layout: 'quote', field_quote: 'Ahoy' }], references)).toBe('Quote: Ahoy');
  });
});

describe('formatMoment', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-19T15:00:00'));
  });
  afterEach(() => vi.useRealTimers());

  it('says how long ago, in plain words', () => {
    expect(formatMoment('2026-12-19T14:59:45')).toBe('Just now');
    expect(formatMoment('2026-12-19T14:52:00')).toBe('8 min ago');
    expect(formatMoment('2026-12-19T09:30:00')).toMatch(/^Today, /);
  });
});

describe('toPlainText', () => {
  it('keeps words apart where blocks end', () => {
    expect(toPlainText('<h2>Title</h2><p>One<br>two</p>')).toBe('Title One two');
  });
});
