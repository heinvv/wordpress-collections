import { areConditionsMet, withGroupValues } from '../conditions';
import type { SubField, Values } from '../types';
import { FieldContext, useFieldContext } from './FieldContext';
import { FieldFrame } from './FieldFrame';
import { FieldGrid } from './fields.styles';

interface SubFieldsProps {
  subFields: SubField[];
  values: Values;
  onChange: (values: Values) => void;
}

export const SubFields = ({ subFields, values, onChange }: SubFieldsProps) => {
  const context = useFieldContext();
  const conditionValues = withGroupValues(subFields, { ...context.conditionValues, ...values });
  return (
    <FieldContext.Provider value={{ ...context, conditionValues }}>
      <FieldGrid>
        {subFields
          .filter((subField) => areConditionsMet(subField.conditions, conditionValues))
          .map((subField) => (
            <FieldFrame key={subField.key} field={subField} value={values[subField.key]} onChange={(value) => onChange({ ...values, [subField.key]: value })} />
          ))}
      </FieldGrid>
    </FieldContext.Provider>
  );
};

export const emptyRow = (subFields: SubField[]): Values =>
  Object.fromEntries(
    subFields.map((subField) => [
      subField.key,
      subField.default_value === undefined || subField.default_value === ''
        ? subField.type === 'true_false'
          ? false
          : null
        : subField.type === 'true_false'
          ? Boolean(Number(subField.default_value))
          : subField.default_value,
    ]),
  );
