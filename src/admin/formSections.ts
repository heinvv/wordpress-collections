import { __, sprintf } from '@wordpress/i18n';
import type { SetupField } from './adminApi';
import { arrange } from './fieldOrder';

export type HeadingOf = (field: SetupField) => string;

export const headingsFrom =
  (hasSeveralFieldGroups: boolean): HeadingOf =>
  (field) =>
    field.section || (hasSeveralFieldGroups ? field.group : '');

export interface FormSection {
  heading: string;
  fields: SetupField[];
}

export const sectionsOf = (fields: SetupField[], headingOf: HeadingOf): FormSection[] => {
  const sections: FormSection[] = [];
  fields.forEach((field) => {
    const heading = headingOf(field);
    const same = sections.find((section) => section.heading === heading);
    if (same) {
      same.fields.push(field);
    } else {
      sections.push({ heading, fields: [field] });
    }
  });
  return sections;
};

export const groupedBySection = (fields: SetupField[], headingOf: HeadingOf): SetupField[] => {
  const arranged = arrange(fields);
  const main = arranged.filter((field) => field.place === 'main');
  return [...sectionsOf(main, headingOf).flatMap((section) => section.fields), ...arranged.filter((field) => field.place !== 'main')];
};

export const underHeading = (fields: SetupField[], id: string, heading: string): SetupField[] => fields.map((field) => (field.id === id ? { ...field, section: heading } : field));

export const renameHeading = (fields: SetupField[], from: string, to: string, headingOf: HeadingOf): SetupField[] =>
  fields.map((field) => (field.place === 'main' && headingOf(field) === from ? { ...field, section: to } : field));

export const newHeadingName = (headings: string[]): string => {
  const first = __('New heading', 'collections-dashboard');
  let count = 1;
  let name: string = first;
  while (headings.includes(name)) {
    count += 1;
    /* translators: 1: "New heading", 2: a number that makes it different from the others */
    name = sprintf(__('%1$s %2$d', 'collections-dashboard'), first, count);
  }
  return name;
};
