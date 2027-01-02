import SearchIcon from '@mui/icons-material/SearchOutlined';
import Autocomplete from '@mui/material/Autocomplete';
import IconButton from '@mui/material/IconButton';
import TextField from '@mui/material/TextField';
import Tooltip from '@mui/material/Tooltip';
import { __ } from '@wordpress/i18n';
import { createContext, useContext, useEffect, useState } from 'react';
import { useNavigate } from 'react-router';
import { FEWEST_LETTERS_TO_SEARCH, useSearch } from '../queries';
import type { StartData } from '../types';
import { FoundOption, SearchButtonInMenu, SearchDialog } from './MenuSearch.styles';

const WAIT_BEFORE_SEARCHING_IN_MS = 250;

interface FoundOptionData {
  key: string;
  group: string;
  label: string;
  detail: string;
  to: string;
}

const OpenSearch = createContext<() => void>(() => undefined);

export const OpenSearchProvider = OpenSearch.Provider;

export const useOpenSearch = () => useContext(OpenSearch);

const isMac = () => /mac|iphone|ipad/i.test(navigator.userAgent);

export const shortcutName = () => (isMac() ? '⌘K' : 'Ctrl K');

export const isSearchShortcut = (event: KeyboardEvent) => (event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k';

const matches = (label: string, words: string) => label.toLowerCase().includes(words.toLowerCase());

const useWordsAfterTyping = (words: string) => {
  const [settled, setSettled] = useState(words);
  useEffect(() => {
    const timer = window.setTimeout(() => setSettled(words), WAIT_BEFORE_SEARCHING_IN_MS);
    return () => window.clearTimeout(timer);
  }, [words]);
  return settled;
};

export const MenuSearchDialog = ({ start, isOpen, onClose }: { start: StartData; isOpen: boolean; onClose: () => void }) => {
  const navigate = useNavigate();
  const [words, setWords] = useState('');
  const trimmed = words.trim();
  const settled = useWordsAfterTyping(trimmed);
  const search = useSearch(settled);
  useEffect(() => {
    if (!isOpen) {
      setWords('');
    }
  }, [isOpen]);

  const labelOf = (collection: string) => start.collections.find((item) => item.name === collection)?.label ?? collection;
  const collectionsGroup = __('Collections', 'collections-dashboard');
  const options: FoundOptionData[] =
    trimmed === ''
      ? []
      : [
          ...start.collections
            .filter((collection) => matches(collection.label, trimmed))
            .map((collection) => ({ key: `collection-${collection.name}`, group: collectionsGroup, label: collection.label, detail: String(collection.count), to: `/content/${collection.name}` })),
          ...start.singles
            .filter((single) => matches(single.label, trimmed))
            .map((single) => ({ key: `single-${single.name}`, group: __('Single entries', 'collections-dashboard'), label: single.label, detail: '', to: `/single/${single.name}` })),
          ...(settled.length >= FEWEST_LETTERS_TO_SEARCH
            ? (search.data?.entries ?? []).map((entry) => ({
                key: `entry-${entry.id}`,
                group: __('Entries', 'collections-dashboard'),
                label: entry.title,
                detail: labelOf(entry.collection),
                to: `/content/${entry.collection}/${entry.id}`,
              }))
            : []),
        ];
  const isSearching = trimmed.length >= FEWEST_LETTERS_TO_SEARCH && (trimmed !== settled || search.isFetching);

  return (
    <SearchDialog open={isOpen} onClose={onClose} aria-label={__('Search', 'collections-dashboard')}>
      <Autocomplete
        open={trimmed !== ''}
        disablePortal
        forcePopupIcon={false}
        options={options}
        groupBy={(option) => option.group}
        getOptionLabel={(option) => option.label}
        getOptionKey={(option) => option.key}
        filterOptions={(shown) => shown}
        inputValue={words}
        onInputChange={(_event, next, reason) => reason === 'input' && setWords(next)}
        onChange={(_event, option) => {
          if (option) {
            onClose();
            void navigate(option.to);
          }
        }}
        value={null}
        loading={isSearching && options.length === 0}
        loadingText={__('Searching…', 'collections-dashboard')}
        noOptionsText={__('Nothing found.', 'collections-dashboard')}
        renderOption={({ key, ...props }, option) => (
          <FoundOption key={key} {...props}>
            <span>{option.label}</span>
            <span>{option.detail}</span>
          </FoundOption>
        )}
        renderInput={(params) => (
          <TextField
            {...params}
            autoFocus
            placeholder={__('Search collections and entries', 'collections-dashboard')}
            slotProps={{ ...params.slotProps, htmlInput: { ...params.slotProps.htmlInput, 'aria-label': __('Search collections and entries', 'collections-dashboard') } }}
          />
        )}
      />
    </SearchDialog>
  );
};

export const SearchButton = ({ narrow, tooltipPlacement = 'right' }: { narrow: boolean; tooltipPlacement?: 'right' | 'bottom' }) => {
  const openSearch = useOpenSearch();
  const label = __('Search', 'collections-dashboard');
  if (narrow) {
    return (
      <Tooltip title={`${label} (${shortcutName()})`} placement={tooltipPlacement}>
        <IconButton aria-label={label} onClick={openSearch}>
          <SearchIcon fontSize="small" />
        </IconButton>
      </Tooltip>
    );
  }
  return (
    <SearchButtonInMenu onClick={openSearch} data-area="search">
      <SearchIcon />
      <span>{label}</span>
      <kbd aria-hidden>{shortcutName()}</kbd>
    </SearchButtonInMenu>
  );
};
