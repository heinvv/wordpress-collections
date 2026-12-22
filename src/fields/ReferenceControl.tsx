import Autocomplete from '@mui/material/Autocomplete';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { useChoices } from '../queries';
import type { ReferenceChoice, References } from '../types';
import type { ControlProps } from './controlTypes';
import { useFieldContext } from './FieldContext';

const kindOf = (type: string): Exclude<keyof References, 'media'> =>
  type === 'user' ? 'users' : type === 'terms' || type === 'taxonomy' ? 'terms' : 'posts';

type Reference = number | string;

export const ReferenceControl = ({ field, value, onChange, controlId, hasProblem }: ControlProps) => {
  const { references, addReference } = useFieldContext();
  const [isOpen, setIsOpen] = useState(false);
  const [search, setSearch] = useState('');
  const kind = kindOf(field.type);
  const found = useChoices(field.key, search, isOpen);
  const selected = (Array.isArray(value) ? value : value === null || value === undefined ? [] : [value]) as Reference[];
  const toChoice = (reference: Reference): ReferenceChoice => ({
    id: reference as number,
    label: typeof reference === 'number' ? (references[kind][reference] ?? `#${reference}`) : reference,
    hint: '',
  });

  const shared = {
    id: controlId,
    open: isOpen,
    onOpen: () => setIsOpen(true),
    onClose: () => {
      setIsOpen(false);
      setSearch('');
    },
    options: (found.data ?? []).filter((choice) => !field.excluded?.includes(choice.id)),
    loading: found.isFetching,
    filterOptions: (options: ReferenceChoice[]) => options,
    getOptionLabel: (option: ReferenceChoice) => option.label,
    getOptionKey: (option: ReferenceChoice) => option.id,
    isOptionEqualToValue: (option: ReferenceChoice, current: ReferenceChoice) => option.id === current.id,
    onInputChange: (_event: unknown, text: string, reason: string) => setSearch(reason === 'input' ? text : ''),
    noOptionsText: __('Nothing found', 'collections-dashboard'),
    renderOption: ({ key, ...attributes }: React.HTMLAttributes<HTMLLIElement> & { key: React.Key }, option: ReferenceChoice) => (
      <li key={key} {...attributes}>
        <Stack>
          <span>{option.label}</span>
          {option.hint && (
            <Typography variant="caption" color="textSecondary">
              {option.hint}
            </Typography>
          )}
        </Stack>
      </li>
    ),
  };

  const remember = (choices: ReferenceChoice[]) => choices.forEach((choice) => addReference(kind, choice.id, choice.label));

  if (field.multiple) {
    const isFull = selected.length >= (Number(field.max) || Infinity);
    return (
      <Autocomplete
        {...shared}
        multiple
        disableCloseOnSelect
        getOptionDisabled={(option) => isFull && !selected.includes(option.id)}
        value={selected.map(toChoice)}
        onChange={(_event, choices) => {
          remember(choices);
          onChange(choices.length > 0 ? choices.map((choice) => choice.id) : null);
        }}
        renderInput={(parameters) => <TextField {...parameters} error={hasProblem} placeholder={selected.length === 0 ? __('Search', 'collections-dashboard') : undefined} />}
      />
    );
  }
  return (
    <Autocomplete
      {...shared}
      value={selected.length > 0 ? toChoice(selected[0]) : null}
      onChange={(_event, choice) => {
        if (choice) {
          remember([choice]);
        }
        onChange(choice?.id ?? null);
      }}
      renderInput={(parameters) => <TextField {...parameters} error={hasProblem} placeholder={__('Search', 'collections-dashboard')} />}
    />
  );
};
