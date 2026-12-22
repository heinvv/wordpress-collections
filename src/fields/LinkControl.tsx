import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import OutlinedInput from '@mui/material/OutlinedInput';
import { __ } from '@wordpress/i18n';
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
        <OutlinedInput placeholder={__('Text', 'collections-dashboard')} inputProps={{ 'aria-label': __('Link text', 'collections-dashboard') }} value={link.title} onChange={(event) => change({ title: event.target.value })} />
        <OutlinedInput placeholder="https://" type="url" error={hasProblem} inputProps={{ 'aria-label': __('Web address', 'collections-dashboard') }} value={link.url} onChange={(event) => change({ url: event.target.value })} />
        <FormControlLabel label={__('Open in a new tab', 'collections-dashboard')} control={<Checkbox checked={link.target === '_blank'} onChange={(event) => change({ target: event.target.checked ? '_blank' : '' })} />} />
      </FieldGrid>
    </GroupBox>
  );
};
