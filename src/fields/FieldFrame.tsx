import FormHelperText from '@mui/material/FormHelperText';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useId } from 'react';
import type { Field, SubField } from '../types';
import { hasOwnInput, isSmallField } from './controlTypes';
import { FieldControl } from './FieldControl';
import { useFieldContext } from './FieldContext';
import { ChangedMark, FieldBox, LabelRow, MarkedLabel } from './fields.styles';
import { WebsiteValue } from './WebsiteValue';

interface FieldFrameProps {
  field: Field | SubField;
  value: unknown;
  onChange: (value: unknown) => void;
  problem?: string;
  /** What the website shows now, for a field with a waiting change. */
  website?: { value: unknown; onUse?: () => void };
  /** The change the person is looking at, in the stepper at the top. */
  isCurrentChange?: boolean;
}

export const FieldFrame = ({ field, value, onChange, problem, website, isCurrentChange }: FieldFrameProps) => {
  const controlId = useId();
  const { showsKeys } = useFieldContext();
  const ownsInput = hasOwnInput(field);
  const label = (
    <>
      {field.label}
      {!field.required && field.type !== 'true_false' ? null : field.required ? ' *' : null}
    </>
  );

  const labelText = (
    <Typography variant="subtitle2" component={ownsInput ? 'label' : 'span'} id={`${controlId}-label`} {...(ownsInput ? { htmlFor: controlId } : {})}>
      {label}
    </Typography>
  );

  return (
    <FieldBox
      data-width={field.width && field.width !== 'auto' ? field.width : isSmallField(field) ? 'small' : 'full'}
      data-field={field.name}
      {...('id' in field ? { 'data-field-id': field.id, tabIndex: -1 } : {})}
      {...(isCurrentChange ? { 'data-current': '' } : {})}
      {...(ownsInput ? {} : { role: 'group', 'aria-labelledby': `${controlId}-label` })}
    >
      <LabelRow>
        {website ? (
          <MarkedLabel>
            {labelText}
            <ChangedMark role="img" aria-label={__('Changed', 'collections-dashboard')} />
          </MarkedLabel>
        ) : (
          labelText
        )}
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
      {website && <WebsiteValue field={field} value={website.value} current={value} onUse={website.onUse} />}
      {problem && (
        <FormHelperText error role="alert">
          {problem}
        </FormHelperText>
      )}
    </FieldBox>
  );
};
