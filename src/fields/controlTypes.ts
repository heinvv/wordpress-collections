import { isSmallType, typeTakesAWholeRow } from '../fieldTypes';
import type { Field, SubField } from '../types';

export interface ControlProps {
  field: Field | SubField;
  value: unknown;
  onChange: (value: unknown) => void;
  controlId: string;
  hasProblem?: boolean;
}

export const takesAWholeRow = (field: Field | SubField): boolean => typeTakesAWholeRow(field.type);

export const isSmallField = (field: Field | SubField): boolean => isSmallType(field.type) && field.name !== 'post_title' && field.supported;

const labelledByGroup = new Set(['checkbox', 'radio', 'button_group', 'gallery', 'image', 'file', 'repeater', 'flexible_content', 'group', 'link', 'true_false', 'wysiwyg']);

export const hasOwnInput = (field: Field | SubField): boolean => !labelledByGroup.has(field.type) && field.supported;
