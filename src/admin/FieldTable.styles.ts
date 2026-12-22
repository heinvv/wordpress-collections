import TableCell from '@mui/material/TableCell';
import TableRow from '@mui/material/TableRow';
import { styled } from '@mui/material/styles';
import { color, font } from '../design/tokens';

export const SectionRow = styled(TableRow)({
  '& > th': { fontSize: 12, fontWeight: 600, color: color.textSecondary, backgroundColor: color.subtle, letterSpacing: '0.02em' },
});

export const FieldRow = styled(TableRow, { shouldForwardProp: (prop) => prop !== 'isDragged' })<{ isDragged: boolean }>(({ isDragged }) => ({
  opacity: isDragged ? 0.45 : 1,
  '& > td, & > th': { verticalAlign: 'middle' },
}));

export const MoveCell = styled(TableCell)({ whiteSpace: 'nowrap', width: 1 });

export const Handle = styled('span')({
  display: 'inline-flex',
  verticalAlign: 'middle',
  color: color.textSecondary,
  cursor: 'grab',
  touchAction: 'none',
  '&:active': { cursor: 'grabbing' },
});

export const Key = styled('code')({ fontFamily: font.code, fontSize: 12, color: color.textSecondary, wordBreak: 'break-all' });

export const LiveRegion = styled('div')({ position: 'absolute', width: 1, height: 1, overflow: 'hidden', clip: 'rect(0 0 0 0)', whiteSpace: 'nowrap' });
