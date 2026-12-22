import FilterIcon from '@mui/icons-material/FilterListOutlined';
import Button from '@mui/material/Button';
import FormControl from '@mui/material/FormControl';
import InputLabel from '@mui/material/InputLabel';
import NativeSelect from '@mui/material/NativeSelect';
import Popover from '@mui/material/Popover';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import type { CollectionSchema } from '../types';
import { FilterForm } from './CollectionPage.styles';

const stateChoices = [
  { value: 'visible', label: __('Visible', 'collections-dashboard') },
  { value: 'hidden', label: __('Hidden', 'collections-dashboard') },
  { value: 'changed', label: __('Not published yet', 'collections-dashboard') },
];

interface CollectionFiltersProps {
  schema: CollectionSchema;
  parameters: URLSearchParams;
  onChange: (name: string, value: string) => void;
  onClear: () => void;
}

export const CollectionFilters = ({ schema, parameters, onChange, onClear }: CollectionFiltersProps) => {
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);
  const filters = [{ name: 'state', label: __('On the website', 'collections-dashboard'), choices: stateChoices }, ...schema.filters.map(({ id, label, choices }) => ({ name: `filter[${id}]`, label, choices }))];
  const activeCount = filters.filter(({ name }) => parameters.get(name)).length;

  return (
    <>
      <Button startIcon={<FilterIcon />} onClick={(event) => setAnchor(event.currentTarget)} aria-haspopup="dialog">
        {activeCount > 0 ? sprintf(/* translators: %d: number of active filters */ __('Filter (%d)', 'collections-dashboard'), activeCount) : __('Filter', 'collections-dashboard')}
      </Button>
      <Popover open={anchor !== null} anchorEl={anchor} onClose={() => setAnchor(null)} anchorOrigin={{ vertical: 'bottom', horizontal: 'right' }} transformOrigin={{ vertical: -6, horizontal: 'right' }}>
        <FilterForm role="dialog" aria-label={__('Filter', 'collections-dashboard')}>
          {filters.map(({ name, label, choices }) => (
            <FormControl key={name} fullWidth>
              <InputLabel shrink htmlFor={name} variant="standard">
                {label}
              </InputLabel>
              <NativeSelect id={name} value={parameters.get(name) ?? ''} onChange={(event) => onChange(name, event.target.value)}>
                <option value="">{__('All', 'collections-dashboard')}</option>
                {choices.map((choice) => (
                  <option key={choice.value} value={choice.value}>
                    {choice.label}
                  </option>
                ))}
              </NativeSelect>
            </FormControl>
          ))}
          <Button onClick={onClear} disabled={activeCount === 0}>
            {__('Clear filters', 'collections-dashboard')}
          </Button>
        </FilterForm>
      </Popover>
    </>
  );
};
