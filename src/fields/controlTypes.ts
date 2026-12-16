import type { Field, SubField } from '../types';

export interface ControlProps {
  field: Field | SubField;
  value: unknown;
  onChange: (value: unknown) => void;
  controlId: string;
  hasProblem?: boolean;
}

const smallTypes = new Set(['number', 'range', 'select', 'date_picker', 'date_time_picker', 'time_picker', 'true_false', 'color_picker', 'email', 'text', 'password', 'url', 'post_object', 'user', 'taxonomy', 'terms', 'page_link']);

export const isSmallField = (field: Field | SubField): boolean => smallTypes.has(field.type) && field.name !== 'post_title' && field.supported;

const labelledByGroup = new Set(['checkbox', 'radio', 'button_group', 'gallery', 'image', 'file', 'repeater', 'flexible_content', 'group', 'link', 'true_false', 'wysiwyg']);

export const hasOwnInput = (field: Field | SubField): boolean => !labelledByGroup.has(field.type) && field.supported;
