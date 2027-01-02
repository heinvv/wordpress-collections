import { describe, expect, it } from 'vitest';
import { makeSetupField } from '../test/adminFixtures';
import { groupedBySection, headingsFrom, newHeadingName, renameHeading, sectionsOf } from './formSections';

describe('form sections', () => {
  const fields = [
    makeSetupField('a', 'A', { section: 'Details' }),
    makeSetupField('b', 'B', { group: 'Shop' }),
    makeSetupField('c', 'C', { section: 'Details' }),
    makeSetupField('d', 'D', { place: 'aside', section: 'Details' }),
  ];

  it('takes the section, or the field group when there are several', () => {
    expect(headingsFrom(true)(fields[1])).toBe('Shop');
    expect(headingsFrom(false)(fields[1])).toBe('');
    expect(headingsFrom(false)(fields[0])).toBe('Details');
  });

  it('puts the fields of one heading together, where the heading first comes', () => {
    const headingOf = headingsFrom(true);
    expect(sectionsOf(fields.slice(0, 3), headingOf).map((section) => [section.heading, section.fields.map((field) => field.id)])).toEqual([
      ['Details', ['a', 'c']],
      ['Shop', ['b']],
    ]);
    expect(groupedBySection(fields, headingOf).map((field) => field.id)).toEqual(['a', 'c', 'b', 'd']);
  });

  it('renames a heading in the form only', () => {
    const renamed = renameHeading(fields, 'Details', 'Sizes', headingsFrom(true));
    expect(renamed.map((field) => field.section)).toEqual(['Sizes', '', 'Sizes', 'Details']);
  });

  it('names a new heading so that it differs from the others', () => {
    expect(newHeadingName([])).toBe('New heading');
    expect(newHeadingName(['New heading', 'New heading 2'])).toBe('New heading 3');
  });
});
