import type { Field, SubField } from '../types';

/** A sub-field with sensible defaults, for stories and tests. Pass only what matters for the case. */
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

/** A top-level field as the REST API sends it, for stories and tests. */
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
