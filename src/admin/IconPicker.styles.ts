import { styled } from '@mui/material/styles';

export const PickerButtonIcon = styled('span')(({ theme }) => ({ display: 'inline-flex', fontSize: 20, color: theme.vars.palette.text.secondary }));

export const IconGrid = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'repeat(8, 40px)',
  gap: theme.spacing(0.5),
  padding: theme.spacing(1.5),
  '& .MuiIconButton-root': { fontSize: 20, borderRadius: 6 },
  '& .MuiIconButton-root[aria-pressed="true"]': { backgroundColor: theme.vars.palette.action.selected, color: theme.vars.palette.text.primary },
}));

export const FromWordPress = styled('div')(({ theme }) => ({ padding: theme.spacing(1.5, 1.5, 0) }));
