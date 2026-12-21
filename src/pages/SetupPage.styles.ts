import { styled } from '@mui/material/styles';
import { NavLink } from 'react-router';
import { radius } from '../design/tokens';

export const SetupColumns = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-start', gap: theme.spacing(3) }));

export const SetupNav = styled('nav')({ flex: '1 1 190px', display: 'flex', flexDirection: 'column' });

export const SetupLink = styled(NavLink)(({ theme }) => ({
  ...theme.typography.body1,
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'space-between',
  gap: theme.spacing(1),
  minHeight: 38,
  paddingInline: theme.spacing(1.25),
  borderRadius: radius.item,
  textDecoration: 'none',
  '&:hover': { backgroundColor: theme.vars.palette.surface.sidebar },
  '&.active': { backgroundColor: theme.vars.palette.surface.selected, fontWeight: 500 },
}));

export const SetupMain = styled('div')(({ theme }) => ({ flex: '999 1 520px', minWidth: 0, display: 'flex', flexDirection: 'column', gap: theme.spacing(2) }));

export const AddressRow = styled('form')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1) }));
