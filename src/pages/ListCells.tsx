import MoreIcon from '@mui/icons-material/MoreVert';
import IconButton from '@mui/material/IconButton';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import TableCell from '@mui/material/TableCell';
import TableRow from '@mui/material/TableRow';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { useNavigate } from 'react-router';
import { formatItems, formatValue } from '../format';
import type { EntrySummary, Field, References } from '../types';
import { CellChip, CellChips, CellText, MoreChips, SkeletonBar } from './CollectionPage.styles';

const CHIPS_SHOWN = 2;

const SKELETON_ROWS = 5;

export const ValueCell = ({ field, value, references }: { field: Field; value: unknown; references: References }) => {
  const items = formatItems(field, value, references);
  const text = formatValue(field, value, references);
  if (!items || items.length < 2) {
    return <CellText title={text}>{text}</CellText>;
  }
  const hiddenCount = items.length - CHIPS_SHOWN;
  return (
    <CellChips title={items.join(', ')}>
      {items.slice(0, CHIPS_SHOWN).map((item, index) => (
        <CellChip key={`${item}-${index}`}>{item}</CellChip>
      ))}
      {hiddenCount > 0 && <MoreChips aria-label={sprintf(/* translators: %d: number of values not shown */ __('and %d more', 'collections-dashboard'), hiddenCount)}>{`+${hiddenCount}`}</MoreChips>}
    </CellChips>
  );
};

export const RowMenu = ({ entry, path }: { entry: EntrySummary; path: string }) => {
  const navigate = useNavigate();
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);
  return (
    <>
      <IconButton size="small" aria-haspopup="menu" aria-label={sprintf(/* translators: %s: an entry */ __('More for %s', 'collections-dashboard'), entry.title)} onClick={(event) => setAnchor(event.currentTarget)}>
        <MoreIcon fontSize="small" />
      </IconButton>
      <Menu anchorEl={anchor} open={anchor !== null} onClose={() => setAnchor(null)} onClick={(event) => event.stopPropagation()}>
        <MenuItem onClick={() => (setAnchor(null), void navigate(path))}>{__('Open', 'collections-dashboard')}</MenuItem>
        {entry.link && (
          <MenuItem component="a" href={entry.link} target="_blank" rel="noopener" onClick={() => setAnchor(null)}>
            {entry.visible ? __('View on the website', 'collections-dashboard') : __('Preview on the website', 'collections-dashboard')}
          </MenuItem>
        )}
      </Menu>
    </>
  );
};

export const SkeletonRows = ({ columnCount }: { columnCount: number }) =>
  Array.from({ length: SKELETON_ROWS }, (_unused, row) => (
    <TableRow key={row} aria-hidden>
      {Array.from({ length: columnCount }, (_cell, column) => (
        <TableCell key={column}>
          <SkeletonBar />
        </TableCell>
      ))}
    </TableRow>
  ));
