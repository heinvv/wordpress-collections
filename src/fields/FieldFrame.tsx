import FormHelperText from '@mui/material/FormHelperText';
import Typography from '@mui/material/Typography';
import { useId } from 'react';
import type { Field, SubField } from '../types';
import { hasOwnInput, isSmallField } from './controlTypes';
import { FieldControl } from './FieldControl';
import { useFieldContext } from './FieldContext';
import { FieldBox, LabelRow } from './fields.styles';

interface FieldFrameProps {
  field: Field | SubField;
  value: unknown;
  onChange: (value: unknown) => void;
  problem?: string;
}

export const FieldFrame = ({ field, value, onChange, problem }: FieldFrameProps) => {
  const controlId = useId();
  const { showsKeys } = useFieldContext();
  const ownsInput = hasOwnInput(field);
  const label = (
    <>
      {field.label}
      {!field.required && field.type !== 'true_false' ? null : field.required ? ' *' : null}
    </>
  );

  return (
    <FieldBox
      data-width={field.width && field.width !== 'auto' ? field.width : isSmallField(field) ? 'small' : 'full'}
      data-field={field.name}
      {...(ownsInput ? {} : { role: 'group', 'aria-labelledby': `${controlId}-label` })}
    >
      <LabelRow>
        <Typography variant="subtitle2" component={ownsInput ? 'label' : 'span'} id={`${controlId}-label`} {...(ownsInput ? { htmlFor: controlId } : {})}>
          {label}
        </Typography>
        {showsKeys && (
          <Typography variant="code" color="textSecondary">
            {field.name}
          </Typography>
        )}
      </LabelRow>
      {field.instructions && (
        <Typography variant="body2" color="textSecondary">
          {field.instructions}
        </Typography>
      )}
      <FieldControl field={field} value={value} onChange={onChange} controlId={controlId} hasProblem={Boolean(problem)} />
      {problem && (
        <FormHelperText error role="alert">
          {problem}
        </FormHelperText>
      )}
    </FieldBox>
  );
};
