import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import OutlinedInput from '@mui/material/OutlinedInput';
import type { ControlProps } from './controlTypes';
import { FieldGrid, GroupBox } from './fields.styles';

interface LinkValue {
  title: string;
  url: string;
  target: string;
}

export const LinkControl = ({ value, onChange, hasProblem }: ControlProps) => {
  const link = (value as LinkValue | null) ?? { title: '', url: '', target: '' };
  const change = (changes: Partial<LinkValue>) => {
    const next = { ...link, ...changes };
    onChange(next.url || next.title ? next : null);
  };
  return (
    <GroupBox>
      <FieldGrid>
        <OutlinedInput placeholder="Text" inputProps={{ 'aria-label': 'Link text' }} value={link.title} onChange={(event) => change({ title: event.target.value })} />
        <OutlinedInput placeholder="https://" type="url" error={hasProblem} inputProps={{ 'aria-label': 'Web address' }} value={link.url} onChange={(event) => change({ url: event.target.value })} />
        <FormControlLabel label="Open in a new tab" control={<Checkbox checked={link.target === '_blank'} onChange={(event) => change({ target: event.target.checked ? '_blank' : '' })} />} />
      </FieldGrid>
    </GroupBox>
  );
};
