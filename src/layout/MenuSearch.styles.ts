import ButtonBase from '@mui/material/ButtonBase';
import Dialog from '@mui/material/Dialog';
import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const SearchDialog = styled(Dialog)(({ theme }) => ({
  '& .MuiDialog-container': { alignItems: 'flex-start' },
  '& .MuiDialog-paper': { width: '100%', maxWidth: 560, marginTop: theme.spacing(10), padding: theme.spacing(1.5), overflow: 'visible' },
  '& .MuiAutocomplete-popper': { position: 'static !important', transform: 'none !important', width: '100% !important' },
  '& .MuiAutocomplete-paper': { boxShadow: 'none', marginTop: theme.spacing(1) },
  '& .MuiAutocomplete-listbox': { maxHeight: '55vh' },
}));

export const FoundOption = styled('li')(({ theme }) => ({
  display: 'flex',
  justifyContent: 'space-between',
  gap: theme.spacing(2),
  '& > span:last-of-type': { flex: 'none', color: color.textSecondary, fontSize: theme.typography.caption.fontSize },
}));

export const SearchButtonInMenu = styled(ButtonBase)(({ theme }) => ({
  ...theme.typography.body2,
  justifyContent: 'flex-start',
  gap: theme.spacing(1),
  minHeight: 36,
  padding: theme.spacing(0, 1.25),
  border: `1px solid ${color.line}`,
  borderRadius: radius.control,
  backgroundColor: theme.vars.palette.background.paper,
  color: color.textSecondary,
  '&:hover': { borderColor: color.lineHover },
  '& svg': { fontSize: 18 },
  '& kbd': { marginLeft: 'auto', fontFamily: 'inherit', fontSize: theme.typography.caption.fontSize, padding: theme.spacing(0, 0.5), border: `1px solid ${color.line}`, borderRadius: radius.tag },
}));
