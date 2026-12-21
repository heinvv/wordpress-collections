import { styled } from '@mui/material/styles';
import { radius } from '../design/tokens';

export const PageBody = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(2.25),
  padding: theme.spacing(3.5),
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2) },
}));

export const PageTop = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1.5),
}));

export const Grow = styled('div')({ flex: '1 1 200px', minWidth: 0 });

export const Center = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  padding: theme.spacing(8, 3),
  textAlign: 'center',
}));

export const Panel = styled('div')(({ theme }) => ({
  border: `1px solid ${theme.vars.palette.divider}`,
  borderRadius: radius.panel,
  overflow: 'hidden',
}));
