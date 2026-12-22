import { __ } from '@wordpress/i18n';
import type { Field } from '../types';

export interface FieldSection {
  title: string;
  fields: Field[];
}

/** Whether a field goes in the column beside the form. */
export const isAsideField = (field: Field): boolean =>
  field.placement ? field.placement === 'aside' : field.id === 'core:post_status' || field.id === 'core:featured_image' || field.source === 'taxonomy';

/** The form's sections, in the order in which their first field comes. */
export const groupIntoSections = (fields: Field[]): FieldSection[] => {
  const sections: FieldSection[] = [];
  const hasSeveralGroups = new Set(fields.filter((field) => field.source === 'acf').map((field) => field.group)).size > 1;
  fields.forEach((field) => {
    const title = field.section || (field.source === 'acf' && hasSeveralGroups ? field.group : field.source === 'meta' ? __('Other fields', 'collections-dashboard') : '');
    const last = sections.find((section) => section.title === title);
    if (last) {
      last.fields.push(field);
    } else {
      sections.push({ title, fields: [field] });
    }
  });
  return sections;
};
