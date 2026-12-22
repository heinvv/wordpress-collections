import Autocomplete from '@mui/material/Autocomplete';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import FormGroup from '@mui/material/FormGroup';
import MenuItem from '@mui/material/MenuItem';
import Radio from '@mui/material/Radio';
import RadioGroup from '@mui/material/RadioGroup';
import Select from '@mui/material/Select';
import TextField from '@mui/material/TextField';
import ToggleButton from '@mui/material/ToggleButton';
import ToggleButtonGroup from '@mui/material/ToggleButtonGroup';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { Choice } from '../types';
import type { ControlProps } from './controlTypes';

/** A text box for a choice of one's own, where the ACF field allows that ("Other" / "Allow custom values"). */
const OwnChoice = ({ id, value, onChange, onEnter }: { id: string; value: string; onChange?: (text: string) => void; onEnter?: (text: string) => void }) => {
  const [draft, setDraft] = useState('');
  return (
    <TextField
      id={id}
      size="small"
      placeholder={__('Other', 'collections-dashboard')}
      slotProps={{ htmlInput: { 'aria-label': __('Other', 'collections-dashboard') } }}
      value={onChange ? value : draft}
      onChange={(event) => (onChange ? onChange(event.target.value) : setDraft(event.target.value))}
      onKeyDown={(event) => {
        if (onEnter && event.key === 'Enter') {
          event.preventDefault();
          if (draft.trim()) {
            onEnter(draft.trim());
            setDraft('');
          }
        }
      }}
      helperText={onEnter ? __('Press Enter to add', 'collections-dashboard') : undefined}
    />
  );
};

const withCurrentValues = (choices: Choice[], values: string[]): Choice[] => [
  ...choices,
  ...values.filter((value) => !choices.some((choice) => choice.value === value)).map((value) => ({ value, label: value })),
];

export const ChoiceControl = ({ field, value, onChange, controlId, hasProblem }: ControlProps) => {
  const selected = (Array.isArray(value) ? value : value === null || value === undefined ? [] : [value]).map(String);
  const choices = withCurrentValues(field.choices ?? [], selected);
  const labelOf = (item: string) => choices.find((choice) => choice.value === item)?.label ?? item;

  if (field.type === 'checkbox') {
    return (
      <FormGroup row>
        {choices.map((choice) => (
          <FormControlLabel
            key={choice.value}
            label={choice.label}
            control={
              <Checkbox
                checked={selected.includes(choice.value)}
                onChange={(event) => {
                  const next = choices.map(({ value: item }) => item).filter((item) => (item === choice.value ? event.target.checked : selected.includes(item)));
                  onChange(next.length > 0 ? next : null);
                }}
              />
            }
          />
        ))}
        {field.allowCustom && <OwnChoice id={`${controlId}-other`} value="" onEnter={(text) => !selected.includes(text) && onChange([...selected, text])} />}
      </FormGroup>
    );
  }

  if (field.type === 'button_group' && choices.length <= 5) {
    return (
      <ToggleButtonGroup exclusive value={selected[0] ?? null} aria-labelledby={`${controlId}-label`} onChange={(_event, next: string | null) => (next !== null || field.allowNothing) && onChange(next)}>
        {choices.map((choice) => (
          <ToggleButton key={choice.value} value={choice.value}>
            {choice.label}
          </ToggleButton>
        ))}
      </ToggleButtonGroup>
    );
  }

  if (field.type === 'radio') {
    const listed = field.allowCustom ? (field.choices ?? []) : choices;
    const own = selected[0] !== undefined && !listed.some((choice) => choice.value === selected[0]) ? selected[0] : '';
    return (
      <RadioGroup row value={own ? '' : (selected[0] ?? '')} aria-labelledby={`${controlId}-label`} onChange={(event) => onChange(event.target.value)}>
        {listed.map((choice) => (
          <FormControlLabel key={choice.value} value={choice.value} label={choice.label} control={<Radio size="small" />} />
        ))}
        {field.allowCustom && <OwnChoice id={`${controlId}-other`} value={own} onChange={(text) => onChange(text || null)} />}
      </RadioGroup>
    );
  }

  if (field.multiple) {
    return (
      <Autocomplete
        multiple
        freeSolo={field.allowCustom}
        id={controlId}
        options={choices.map((choice) => choice.value)}
        getOptionLabel={labelOf}
        value={selected}
        disableCloseOnSelect
        onChange={(_event, next) => onChange(next.length > 0 ? next.map((item) => item.trim()).filter(Boolean) : null)}
        renderInput={(parameters) => <TextField {...parameters} error={hasProblem} />}
      />
    );
  }

  return (
    <Select
      id={controlId}
      native={false}
      fullWidth
      displayEmpty
      error={hasProblem}
      value={selected[0] ?? ''}
      labelId={`${controlId}-label`}
      onChange={(event) => onChange(event.target.value || null)}
      renderValue={(item) => (item ? labelOf(item) : __('Choose', 'collections-dashboard'))}
    >
      {(field.allowNothing || selected.length === 0) && (
        <MenuItem value="">
          <em>{__('Nothing', 'collections-dashboard')}</em>
        </MenuItem>
      )}
      {choices.map((choice) => (
        <MenuItem key={choice.value} value={choice.value}>
          {choice.label}
        </MenuItem>
      ))}
    </Select>
  );
};
