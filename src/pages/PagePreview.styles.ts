import { styled } from '@mui/material/styles';

const HEADER_HEIGHT = 65;

export const PreviewPane = styled('section')(({ theme }) => ({
  flex: '1 1 480px',
  minWidth: 0,
  position: 'sticky',
  top: HEADER_HEIGHT,
  alignSelf: 'flex-start',
  height: `calc(100vh - ${HEADER_HEIGHT}px)`,
  display: 'flex',
  flexDirection: 'column',
  borderLeft: `1px solid ${theme.vars.palette.divider}`,
  backgroundColor: theme.vars.palette.background.paper,
  [theme.breakpoints.down('lg')]: { position: 'static', height: '70vh', borderLeft: 0, borderTop: `1px solid ${theme.vars.palette.divider}` },
}));

export const PreviewBar = styled('div')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'space-between',
  gap: theme.spacing(1),
  padding: theme.spacing(1, 1, 1, 2),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
}));

export const PreviewFrame = styled('iframe')(({ theme }) => ({ flex: 1, width: '100%', border: 0, backgroundColor: theme.vars.palette.common.white }));
