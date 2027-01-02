import { styled } from '@mui/material/styles';
import { color } from '../design/tokens';

export const ItemHeader = styled('header')(({ theme }) => ({
  position: 'sticky',
  top: 0,
  zIndex: theme.zIndex.appBar,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1, 1.5),
  minHeight: 65,
  padding: theme.spacing(1.5, 4),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  backgroundColor: theme.vars.palette.background.paper,
  '[data-header="tinted"] &': { backgroundColor: color.subtle },
  [theme.breakpoints.down('md')]: { paddingInline: theme.spacing(2) },
}));

export const Crumbs = styled('nav')(({ theme }) => ({
  flex: '1 1 200px',
  minWidth: 0,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  '& a': { color: theme.vars.palette.text.secondary, textDecoration: 'none', '&:hover': { textDecoration: 'underline' } },
  '& svg': { color: theme.vars.palette.text.secondary },
}));

export const Actions = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', gap: theme.spacing(1) }));

export const Columns = styled('div', { shouldForwardProp: (property) => property !== 'isShowingPage' })<{ isShowingPage?: boolean }>(({ theme, isShowingPage }) => ({
  flex: 1,
  display: 'flex',
  flexWrap: 'wrap',
  ...(isShowingPage && {
    [theme.breakpoints.up('lg')]: {
      display: 'grid',
      gridTemplateColumns: 'minmax(0, 1fr) minmax(0, 1fr)',
      alignItems: 'start',
      '& > aside': { gridColumn: 1, borderLeft: 0, borderTop: `1px solid ${theme.vars.palette.divider}` },
      '& > section': { gridColumn: 2, gridRow: '1 / span 2' },
    },
  }),
}));

export const FormColumn = styled('div')(({ theme }) => ({
  flex: '999 1 520px',
  minWidth: 0,
  display: 'flex',
  justifyContent: 'center',
  padding: theme.spacing(4, 4, 6),
  [theme.breakpoints.down('md')]: { padding: theme.spacing(3, 2, 4) },
}));

export const ReadOnlyFields = styled('fieldset')(({ theme }) => ({
  margin: 0,
  padding: 0,
  border: 0,
  minWidth: 0,
  display: 'contents',
  '&:disabled': {
    '& [role="combobox"], & [role="button"], & [contenteditable], & iframe, & .mce-container': { pointerEvents: 'none' },
    '& .MuiOutlinedInput-root, & .mce-tinymce': { backgroundColor: theme.vars.palette.action.hover },
    '& .MuiOutlinedInput-notchedOutline': { borderStyle: 'dashed' },
    '& .mce-toolbar-grp, & button, & .MuiAutocomplete-endAdornment, & .MuiSelect-icon': { display: 'none' },
  },
}));

export const Form = styled('form')(({ theme }) => ({ width: '100%', maxWidth: 720, display: 'flex', flexDirection: 'column', gap: theme.spacing(4) }));

export const TabPanel = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(4), '&[hidden]': { display: 'none' } }));

export const FormSection = styled('section')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(2), '& + &': { paddingTop: theme.spacing(4), borderTop: `1px solid ${theme.vars.palette.divider}` } }));

export const Aside = styled('aside')(({ theme }) => ({
  flex: '1 1 280px',
  minWidth: 0,
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(4),
  padding: theme.spacing(4, 3),
  borderLeft: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('lg')]: { borderLeft: 0, borderTop: `1px solid ${theme.vars.palette.divider}` },
  [theme.breakpoints.down('md')]: { padding: theme.spacing(3, 2, 6) },
}));

export const AsideSection = styled('section')(({ theme }) => ({ display: 'flex', flexDirection: 'column', alignItems: 'stretch', gap: theme.spacing(1) }));

export const BreakableCode = styled('span')(({ theme }) => ({ ...theme.typography.code, color: color.textSecondary, overflowWrap: 'anywhere' }));

export const HistoryList = styled('ul')(({ theme }) => ({ margin: 0, padding: 0, listStyle: 'none', display: 'flex', flexDirection: 'column', gap: theme.spacing(2) }));

export const HistoryItem = styled('li', { shouldForwardProp: (property) => property !== 'isWaiting' })<{ isWaiting: boolean }>(({ theme, isWaiting }) => ({
  display: 'flex',
  gap: theme.spacing(1.5),
  '&::before': { content: '""', width: 7, height: 7, flex: 'none', marginTop: 7, borderRadius: '50%', backgroundColor: isWaiting ? theme.vars.palette.waiting.main : color.dot },
}));
