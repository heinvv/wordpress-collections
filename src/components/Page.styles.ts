import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const PageBody = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(2),
  padding: theme.spacing(4),
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2) },
}));

export const PageTop = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  '[data-header="line"] &:first-child': { paddingBottom: theme.spacing(2), borderBottom: `1px solid ${theme.vars.palette.divider}` },
  '[data-header="tinted"] &:first-child': {
    margin: theme.spacing(-4, -4, 0),
    padding: theme.spacing(3, 4),
    borderBottom: `1px solid ${theme.vars.palette.divider}`,
    backgroundColor: color.subtle,
    [theme.breakpoints.down('md')]: { margin: theme.spacing(-2, -2, 0), padding: theme.spacing(2) },
  },
}));

export const Grow = styled('div')({ flex: '1 1 200px', minWidth: 0 });

export const Center = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  padding: theme.spacing(6, 3),
  textAlign: 'center',
}));

export const Panel = styled('div')(({ theme }) => ({
  border: `1px solid ${theme.vars.palette.divider}`,
  borderRadius: radius.panel,
  overflow: 'hidden',
}));
