import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const ChangeCard = styled('section')(({ theme }) => ({ border: `1px solid ${color.lineFrame}`, borderRadius: radius.panel, overflow: 'hidden', '& + &': { marginTop: theme.spacing(1) } }));

export const ChangeTop = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1, 1.5), padding: theme.spacing(1.5, 2), backgroundColor: theme.vars.palette.surface.subtle, borderBottom: `1px solid ${theme.vars.palette.divider}` }));

export const ChangeNames = styled('div')(({ theme }) => ({ flex: '1 1 240px', minWidth: 0, display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(0.5, 1) }));

export const Differences = styled('dl')(({ theme }) => ({ margin: 0, padding: theme.spacing(0.5, 2) }));

export const Difference = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'minmax(110px, 170px) minmax(0, 1fr) minmax(0, 1fr)',
  gap: theme.spacing(0.5, 2),
  padding: theme.spacing(1.25, 0),
  '& + &': { borderTop: `1px solid ${theme.vars.palette.divider}` },
  '& dd': { margin: 0, overflowWrap: 'anywhere', whiteSpace: 'pre-line', display: '-webkit-box', WebkitBoxOrient: 'vertical', WebkitLineClamp: 8, overflow: 'hidden' },
  [theme.breakpoints.down('sm')]: { gridTemplateColumns: '1fr' },
}));

export const OldValue = styled('dd')(({ theme }) => ({ color: theme.vars.palette.text.secondary, textDecoration: 'line-through', textDecorationColor: color.dot }));
