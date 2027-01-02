import Button from '@mui/material/Button';
import MenuItem from '@mui/material/MenuItem';
import { styled } from '@mui/material/styles';
import { NavLink } from 'react-router';
import { color, radius } from '../design/tokens';
import { ownMenuColours } from './menuColours';
import { navItem } from './Shell.styles';

export const Bar = styled('header')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(2),
  minHeight: 56,
  padding: theme.spacing(0, 2),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  backgroundColor: theme.vars.palette.surface.sidebar,
  ...ownMenuColours,
  [theme.breakpoints.down('md')]: { display: 'none' },
}));

export const BarSite = styled('a')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  flex: 'none',
  maxWidth: 240,
  color: theme.vars.palette.text.primary,
  textDecoration: 'none',
  '& > span:last-of-type': { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' },
}));

export const BarNav = styled('nav')(({ theme }) => ({
  flex: 1,
  minWidth: 0,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(0.5),
  overflowX: 'auto',
}));

export const BarLink = styled(NavLink)(({ theme }) => ({ ...navItem({ theme }), flex: 'none', '& svg': undefined }));

export const BarGroupButton = styled(Button)(({ theme }) => ({
  ...theme.typography.body1,
  flex: 'none',
  minHeight: 34,
  paddingInline: theme.spacing(1.5),
  borderRadius: radius.item,
  color: color.inkSoft,
  textTransform: 'none',
  '&:hover': { backgroundColor: color.hover },
  '&[data-current="true"]': { backgroundColor: theme.vars.palette.surface.selected, color: theme.vars.palette.text.primary, fontWeight: 500 },
}));

export const BarMenuItem = styled(MenuItem)(({ theme }) => ({
  gap: theme.spacing(1.5),
  minWidth: 200,
  '& svg, & .wpc-icon': { fontSize: 18, color: color.textSecondary },
  '&.active': { backgroundColor: theme.vars.palette.surface.selected, fontWeight: 500 },
  '[data-icons="hidden"] > & > :is(svg, .wpc-icon):first-child': { display: 'none' },
})) as typeof MenuItem;

export const BarPerson = styled('div')(({ theme }) => ({
  flex: 'none',
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(0.5),
  maxWidth: 240,
}));
