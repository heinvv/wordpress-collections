import TableCell from '@mui/material/TableCell';
import TableContainer from '@mui/material/TableContainer';
import { styled } from '@mui/material/styles';
import { Link } from 'react-router';
import { color, radius } from '../design/tokens';

export const TableFrame = styled(TableContainer)(({ theme }) => ({
  border: `1px solid ${color.line}`,
  borderRadius: radius.panel,
  '& tbody tr:last-child > *': { borderBottom: 0 },
  '& tbody tr': { cursor: 'pointer' },
  '& tbody tr:hover': { backgroundColor: theme.vars.palette.surface.subtle },
}));

export const NameCell = styled('div')(({ theme }) => ({ display: 'flex', alignItems: 'center', gap: theme.spacing(1.5), minWidth: 220 }));

export const Thumbnail = styled('span')(({ theme }) => ({
  width: 48,
  height: 34,
  flex: 'none',
  borderRadius: radius.item,
  overflow: 'hidden',
  backgroundColor: theme.vars.palette.surface.selected,
  '& img': { width: '100%', height: '100%', objectFit: 'cover', display: 'block' },
}));

export const NameText = styled('span')({ minWidth: 0, display: 'flex', flexDirection: 'column' });

export const TitleLine = styled('span')(({ theme }) => ({ display: 'flex', alignItems: 'center', gap: theme.spacing(1) }));

export const EntryLink = styled(Link)(({ theme }) => ({ ...theme.typography.subtitle2, textDecoration: 'none', '&:hover': { textDecoration: 'underline' } }));

export const CellText = styled('span')({ display: 'block', maxWidth: 240, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', fontVariantNumeric: 'tabular-nums' });

export const PhoneList = styled('ul')(({ theme }) => ({ margin: theme.spacing(0, -2), padding: 0, listStyle: 'none', borderTop: `1px solid ${theme.vars.palette.divider}` }));

export const PhoneRow = styled(Link)(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  padding: theme.spacing(1.5, 2),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  textDecoration: 'none',
  '& > span:first-of-type': { width: 64, height: 46 },
}));

export const Footer = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: theme.spacing(1.5) }));

export const FilterForm = styled('div')(({ theme }) => ({ width: 280, display: 'flex', flexDirection: 'column', gap: theme.spacing(2), padding: theme.spacing(2) }));

export const CellChips = styled('span')(({ theme }) => ({ display: 'flex', flexWrap: 'nowrap', alignItems: 'center', gap: theme.spacing(0.5), maxWidth: 260 }));

export const CellChip = styled('span')(({ theme }) => ({
  ...theme.typography.caption,
  flex: '0 1 auto',
  minWidth: 0,
  padding: '1px 8px',
  borderRadius: radius.tag,
  backgroundColor: theme.vars.palette.surface.selected,
  color: color.inkSoft,
  overflow: 'hidden',
  textOverflow: 'ellipsis',
  whiteSpace: 'nowrap',
}));

export const MoreChips = styled('span')(({ theme }) => ({ ...theme.typography.caption, flex: 'none', color: color.textSecondary }));

export const RowMenuCell = styled(TableCell)({ width: 48, paddingLeft: 4, paddingRight: 4 });

export const SkeletonBar = styled('span')(({ theme }) => ({
  display: 'block',
  height: 12,
  maxWidth: 160,
  borderRadius: radius.tag,
  backgroundColor: theme.vars.palette.surface.selected,
  animation: 'wpc-skeleton 1.4s ease-in-out infinite',
  '@keyframes wpc-skeleton': { '50%': { opacity: 0.5 } },
  '@media (prefers-reduced-motion: reduce)': { animation: 'none' },
}));
