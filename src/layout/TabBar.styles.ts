import { styled, type Theme } from '@mui/material/styles';
import { NavLink } from 'react-router';
import { color } from '../design/tokens';
import { ownMenuColours } from './menuColours';

export const Tabs = styled('nav')(({ theme }) => ({
  position: 'sticky',
  bottom: 0,
  zIndex: theme.zIndex.appBar,
  marginTop: 'auto',
  display: 'none',
  paddingBottom: 'env(safe-area-inset-bottom)',
  borderTop: `1px solid ${theme.vars.palette.divider}`,
  backgroundColor: theme.vars.palette.surface.sidebar,
  ...ownMenuColours,
  [theme.breakpoints.down('md')]: { display: 'flex' },
}));

const tab = ({ theme }: { theme: Theme }) => ({
  ...theme.typography.caption,
  flex: '1 1 0',
  minWidth: 0,
  minHeight: 56,
  display: 'flex',
  flexDirection: 'column' as const,
  alignItems: 'center',
  justifyContent: 'center',
  gap: 2,
  padding: theme.spacing(0.5),
  border: 0,
  background: 'none',
  color: color.textSecondary,
  textDecoration: 'none',
  cursor: 'pointer',
  '& svg, & .wpc-icon': { fontSize: 22 },
  '& > span': { maxWidth: '100%', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' as const },
  '&.active': { color: theme.vars.palette.primary.main, fontWeight: 600 },
});

export const TabLink = styled(NavLink)(tab);

export const TabButton = styled('button')(tab);
