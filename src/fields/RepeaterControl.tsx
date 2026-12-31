import AddIcon from '@mui/icons-material/AddOutlined';
import Button from '@mui/material/Button';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { BlockRowControl } from './BlockRowControl';
import { type ControlProps, isSmallField } from './controlTypes';
import { FieldControl } from './FieldControl';
import { AddRow, InlineCell, InlineRow, Rows } from './fields.styles';
import { RowToolbar } from './RowToolbar';
import { emptyRow } from './SubFields';
import { useRows } from './useRows';

export const RepeaterControl = ({ field, value, onChange, controlId }: ControlProps) => {
  const subFields = field.subFields ?? [];
  const { rows, change, add, remove, move } = useRows(value, onChange);
  const [openKeys, setOpenKeys] = useState<number[]>([]);
  const isInline = subFields.length <= 3 && subFields.every((subField) => isSmallField(subField) && subField.conditions.length === 0);
  const minimum = Number(field.min) || 0;
  const maximum = Number(field.max) || Infinity;

  return (
    <Rows>
      {rows.map(({ row, key }, index) => {
        const toolbar = (
          <RowToolbar
            name={sprintf(/* translators: %d: the number of the row, used in "Move row 2 up" */ __('row %d', 'collections-dashboard'), index + 1)}
            isFirst={index === 0}
            isLast={index === rows.length - 1}
            canRemove={rows.length > minimum}
            canMove={field.isOrdered !== false}
            onMove={(distance) => move(index, distance)}
            onRemove={() => remove(index)}
          />
        );
        if (!isInline) {
          return (
            <BlockRowControl
              key={key}
              title={`${index + 1}`}
              subFields={subFields}
              values={row}
              isOpen={openKeys.includes(key)}
              onToggle={() => setOpenKeys((current) => (current.includes(key) ? current.filter((item) => item !== key) : [...current, key]))}
              onChange={(next) => change(index, next)}
              tools={toolbar}
            />
          );
        }
        return (
          <InlineRow key={key}>
            {subFields.map((subField) => (
              <InlineCell key={subField.key}>
                <FieldControl
                  field={{ ...subField, placeholder: subField.placeholder || subField.label }}
                  value={row[subField.key]}
                  controlId={`${controlId}-${key}-${subField.key}`}
                  onChange={(next) => change(index, { ...row, [subField.key]: next })}
                />
              </InlineCell>
            ))}
            {toolbar}
          </InlineRow>
        );
      })}
      <AddRow>
        <Button
          variant="text"
          fullWidth
          startIcon={<AddIcon />}
          disabled={rows.length >= maximum}
          onClick={() => {
            const key = add(emptyRow(subFields));
            setOpenKeys((current) => [...current, key]);
          }}
        >
          {field.buttonLabel || __('Add row', 'collections-dashboard')}
        </Button>
      </AddRow>
    </Rows>
  );
};
