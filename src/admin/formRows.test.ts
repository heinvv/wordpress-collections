import { describe, expect, it } from 'vitest';
import { makeSetupField } from '../test/adminFixtures';
import { rowsOf, widthOf, withWidth } from './formRows';

const text = (id: string, width: '' | 'full' | 'half' | 'third' = '') => makeSetupField(id, id, { width });

describe('form rows', () => {
  it('starts small fields at a third and other fields at a whole row', () => {
    expect(widthOf(text('name'))).toBe('third');
    expect(widthOf(makeSetupField('notes', 'Notes', { type: 'textarea' }))).toBe('full');
    expect(widthOf(makeSetupField('date', 'Date', { type: 'date picker' }))).toBe('third');
    expect(widthOf(makeSetupField('locked', 'Locked', { readOnly: true }))).toBe('full');
  });

  it('keeps the title, a wysiwyg and fields with fields inside on a whole row', () => {
    expect(widthOf(makeSetupField('core:post_title', 'Title', { fixed: true, width: 'half' }))).toBe('full');
    ['wysiwyg', 'group', 'repeater', 'flexible content'].forEach((type) => expect(widthOf(makeSetupField(type, type, { type, width: 'half' }))).toBe('full'));
    expect(withWidth([makeSetupField('story', 'Story', { type: 'wysiwyg' })], 'story', 'half')[0].width).toBe('');
  });

  it('puts fields of the same width next to each other, as many as fit', () => {
    const rows = rowsOf([text('a', 'half'), text('b', 'half'), text('c', 'half'), text('d', 'full'), text('e'), text('f')]);
    expect(rows.map((row) => [row.columns, row.fields.map((field) => field.id)])).toEqual([
      [2, ['a', 'b']],
      [2, ['c']],
      [1, ['d']],
      [3, ['e', 'f']],
    ]);
  });
});
