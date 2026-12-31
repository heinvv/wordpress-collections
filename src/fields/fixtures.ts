import type { Field, SubField } from '../types';

export const makeSubField = (overrides: Partial<SubField> & Pick<SubField, 'type'>): SubField => ({
  key: `field_${overrides.name ?? overrides.type}`,
  name: overrides.type,
  label: 'Label',
  instructions: '',
  required: false,
  supported: true,
  multiple: false,
  conditions: [],
  ...overrides,
});

export const makeField = (overrides: Partial<Field> & Pick<Field, 'type'>): Field => ({
  ...makeSubField(overrides),
  id: `acf:${overrides.name ?? overrides.type}`,
  source: 'acf',
  group: 'Details',
  section: '',
  inForm: true,
  inList: false,
  listable: true,
  sortable: false,
  ...overrides,
});
