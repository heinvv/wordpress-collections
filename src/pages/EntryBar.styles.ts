import { styled } from '@mui/material/styles';
import { color } from '../design/tokens';

export const Bar = styled('section')(({ theme }) => ({
  position: 'sticky',
  bottom: 0,
  zIndex: theme.zIndex.appBar,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1, 2),
  minHeight: 64,
  padding: theme.spacing(1.25, 4),
  borderTop: `1px solid ${theme.vars.palette.divider}`,
  backgroundColor: theme.vars.palette.background.paper,
  [theme.breakpoints.down('md')]: { paddingInline: theme.spacing(2) },
}));

export const BarStatus = styled('p')(({ theme }) => ({
  flex: '1 1 240px',
  minWidth: 0,
  margin: 0,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  color: theme.vars.palette.text.secondary,
  ...theme.typography.body2,
}));

export const StatusDot = styled('span', { shouldForwardProp: (property) => property !== 'isWaiting' })<{ isWaiting: boolean }>(({ theme, isWaiting }) => ({
  width: 8,
  height: 8,
  flex: 'none',
  borderRadius: '50%',
  backgroundColor: isWaiting ? theme.vars.palette.waiting.main : color.dot,
}));

export const BarActions = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1) }));

export const FixList = styled('ul')(({ theme }) => ({ margin: 0, padding: theme.spacing(1), listStyle: 'none', maxWidth: 360 }));

export const FixButton = styled('button')(({ theme }) => ({
  ...theme.typography.body2,
  width: '100%',
  padding: theme.spacing(1, 1.5),
  border: 0,
  borderRadius: theme.shape.borderRadius,
  background: 'none',
  color: theme.vars.palette.text.primary,
  textAlign: 'left',
  cursor: 'pointer',
  '& strong': { fontWeight: 500, textDecoration: 'underline' },
  '&:hover, &:focus-visible': { backgroundColor: theme.vars.palette.action.hover },
}));
