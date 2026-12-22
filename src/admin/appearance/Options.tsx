import ToggleButton from '@mui/material/ToggleButton';
import ToggleButtonGroup from '@mui/material/ToggleButtonGroup';
import Typography from '@mui/material/Typography';
import { useId, type ReactNode } from 'react';
import { Choice } from '../AppearanceScreen.styles';

/** A row of toggle buttons for one setting. */
export const Options = <Value extends string>({ label, value, options, onChange, render }: { label: string; value: Value; options: Record<Value, string>; onChange: (value: Value) => void; render?: (value: Value, label: string) => ReactNode }) => {
  const id = useId();
  return (
    <Choice>
      <Typography variant="h3" component="span" id={id}>
        {label}
      </Typography>
      <ToggleButtonGroup exclusive size="small" value={value} onChange={(_event, next: Value | null) => next && onChange(next)} aria-labelledby={id}>
        {(Object.keys(options) as Value[]).map((option) => (
          <ToggleButton key={option} value={option}>
            {render ? render(option, options[option]) : options[option]}
          </ToggleButton>
        ))}
      </ToggleButtonGroup>
    </Choice>
  );
};
