import Chip from '@mui/material/Chip';
import MenuItem from '@mui/material/MenuItem';
import TextField from '@mui/material/TextField';
import { __ } from '@wordpress/i18n';
import { formatMonth } from '../format';
import type { MediaFilters, MediaKindFilter } from '../queries';
import type { MediaFolder } from '../types';
import { FilterBar } from './MediaFilterBar.styles';

const kinds: Record<MediaKindFilter, string> = {
  all: __('All files', 'collections-dashboard'),
  image: __('Images', 'collections-dashboard'),
  video: __('Videos', 'collections-dashboard'),
  audio: __('Audio', 'collections-dashboard'),
  document: __('Documents', 'collections-dashboard'),
};

interface MediaFilterBarProps {
  filters: MediaFilters;
  months: string[];
  /** The folders of a media folder plugin, if one is active. */
  folders?: MediaFolder[];
  onChange: (filters: MediaFilters) => void;
}

/** Filters for the media library, as WordPress has them: type, month, not uploaded to an entry, and uploaded by me. */
export const MediaFilterBar = ({ filters, months, folders = [], onChange }: MediaFilterBarProps) => {
  const change = (changes: Partial<MediaFilters>) => onChange({ ...filters, ...changes });
  return (
    <FilterBar>
      {folders.length > 0 && (
        <TextField select label={__('Folder', 'collections-dashboard')} value={filters.folder ?? 0} onChange={(event) => change({ folder: Number(event.target.value) || undefined })} sx={{ minWidth: 180 }}>
          <MenuItem value={0}>{__('All folders', 'collections-dashboard')}</MenuItem>
          {folders.map((folder) => (
            <MenuItem key={folder.id} value={folder.id} sx={{ pl: 2 + folder.depth * 2 }}>
              {folder.name}
            </MenuItem>
          ))}
        </TextField>
      )}
      <TextField select label={__('Type', 'collections-dashboard')} value={filters.kind} onChange={(event) => change({ kind: event.target.value as MediaKindFilter })} sx={{ minWidth: 150 }}>
        {Object.entries(kinds).map(([value, label]) => (
          <MenuItem key={value} value={value}>
            {label}
          </MenuItem>
        ))}
      </TextField>
      <TextField select label={__('Date', 'collections-dashboard')} value={filters.month ?? ''} onChange={(event) => change({ month: event.target.value })} sx={{ minWidth: 170 }} slotProps={{ select: { displayEmpty: true }, inputLabel: { shrink: true } }}>
        <MenuItem value="">{__('All dates', 'collections-dashboard')}</MenuItem>
        {months.map((month) => (
          <MenuItem key={month} value={month}>
            {formatMonth(month)}
          </MenuItem>
        ))}
      </TextField>
      <Chip
        label={__('Not uploaded to an entry', 'collections-dashboard')}
        variant={filters.unattached ? 'filled' : 'outlined'}
        color={filters.unattached ? 'primary' : 'default'}
        aria-pressed={Boolean(filters.unattached)}
        onClick={() => change({ unattached: !filters.unattached })}
      />
      <Chip
        label={__('Uploaded by me', 'collections-dashboard')}
        variant={filters.mine ? 'filled' : 'outlined'}
        color={filters.mine ? 'primary' : 'default'}
        aria-pressed={Boolean(filters.mine)}
        onClick={() => change({ mine: !filters.mine })}
      />
    </FilterBar>
  );
};
