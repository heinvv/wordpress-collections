import CloseIcon from '@mui/icons-material/CloseOutlined';
import DownIcon from '@mui/icons-material/KeyboardArrowDownOutlined';
import UpIcon from '@mui/icons-material/KeyboardArrowUpOutlined';
import IconButton from '@mui/material/IconButton';
import { __, sprintf } from '@wordpress/i18n';
import { RowTools } from './fields.styles';

interface RowToolbarProps {
  name: string;
  isFirst: boolean;
  isLast: boolean;
  canRemove: boolean;
  /** False for lists whose order is not kept, such as meta stored as several rows. */
  canMove?: boolean;
  onMove: (distance: -1 | 1) => void;
  onRemove: () => void;
}

export const RowToolbar = ({ name, isFirst, isLast, canRemove, canMove = true, onMove, onRemove }: RowToolbarProps) => (
  <RowTools>
    {canMove && (
      <>
        <IconButton size="small" aria-label={sprintf(/* translators: %s: a row or section */ __('Move %s up', 'collections-dashboard'), name)} disabled={isFirst} onClick={() => onMove(-1)}>
          <UpIcon fontSize="small" />
        </IconButton>
        <IconButton size="small" aria-label={sprintf(/* translators: %s: a row or section */ __('Move %s down', 'collections-dashboard'), name)} disabled={isLast} onClick={() => onMove(1)}>
          <DownIcon fontSize="small" />
        </IconButton>
      </>
    )}
    <IconButton size="small" aria-label={sprintf(/* translators: %s: a row or section */ __('Remove %s', 'collections-dashboard'), name)} disabled={!canRemove} onClick={onRemove}>
      <CloseIcon fontSize="small" />
    </IconButton>
  </RowTools>
);
