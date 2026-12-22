import InputAdornment from '@mui/material/InputAdornment';
import OutlinedInput from '@mui/material/OutlinedInput';
import Switch from '@mui/material/Switch';
import { __, sprintf } from '@wordpress/i18n';
import { fromInputDate, toInputDate } from '../format';
import type { ControlProps } from './controlTypes';
import { ColorRow } from './fields.styles';

const inputTypes: Record<string, string> = { email: 'email', url: 'url', oembed: 'url', password: 'password' };

const adornments = (field: ControlProps['field']) => ({
  startAdornment: field.prepend ? <InputAdornment position="start">{field.prepend}</InputAdornment> : undefined,
  endAdornment: field.append ? <InputAdornment position="end">{field.append}</InputAdornment> : undefined,
});

export const TextControl = ({ field, value, onChange, controlId, hasProblem }: ControlProps) => (
  <OutlinedInput
    id={controlId}
    type={inputTypes[field.type] ?? 'text'}
    fullWidth
    multiline={field.type === 'textarea'}
    minRows={3}
    maxRows={16}
    error={hasProblem}
    placeholder={field.placeholder}
    value={value ?? ''}
    onChange={(event) => onChange(event.target.value || null)}
    {...adornments(field)}
  />
);

export const NumberControl = ({ field, value, onChange, controlId, hasProblem }: ControlProps) => (
  <OutlinedInput
    id={controlId}
    type="number"
    fullWidth
    error={hasProblem}
    placeholder={field.placeholder}
    value={value ?? ''}
    onChange={(event) => onChange(event.target.value || null)}
    inputProps={{ min: field.min, max: field.max, step: field.step || 'any', onWheel: (event) => event.currentTarget.blur() }}
    {...adornments(field)}
  />
);

export const SwitchControl = ({ field, value, onChange, controlId }: ControlProps) => (
  <div>
    <Switch
      id={controlId}
      checked={Boolean(value)}
      onChange={(event) => onChange(event.target.checked)}
      slotProps={{ input: { 'aria-label': field.label } }}
    />
  </div>
);

export const DateControl = ({ field, value, onChange, controlId, hasProblem }: ControlProps) => {
  const text = value ? String(value) : '';
  const shared = { id: controlId, fullWidth: true, error: hasProblem };
  if (field.type === 'time_picker') {
    return (
      <OutlinedInput {...shared} type="time" value={text.slice(0, 5)} onChange={(event) => onChange(event.target.value ? `${event.target.value}:00` : null)} />
    );
  }
  if (field.type === 'date_time_picker') {
    return (
      <OutlinedInput
        {...shared}
        type="datetime-local"
        value={text.slice(0, 16).replace(' ', 'T')}
        onChange={(event) => onChange(event.target.value ? `${event.target.value.slice(0, 16).replace('T', ' ')}:00` : null)}
      />
    );
  }
  const storageFormat = field.storageFormat || 'Ymd';
  return (
    <OutlinedInput
      {...shared}
      type="date"
      value={toInputDate(text, storageFormat)}
      onChange={(event) => onChange(fromInputDate(event.target.value, storageFormat))}
    />
  );
};

export const ColorControl = ({ field, value, onChange, controlId, hasProblem }: ControlProps) => {
  const color = value ? String(value) : '';
  return (
    <ColorRow>
      <input
        type="color"
        aria-label={sprintf(/* translators: %s: a field */ __('Pick %s', 'collections-dashboard'), field.label)}
        value={/^#[0-9a-f]{6}$/i.test(color) ? color : '#ffffff'}
        onChange={(event) => onChange(event.target.value)}
      />
      <OutlinedInput id={controlId} fullWidth error={hasProblem} placeholder="#000000" value={color} onChange={(event) => onChange(event.target.value || null)} />
    </ColorRow>
  );
};
