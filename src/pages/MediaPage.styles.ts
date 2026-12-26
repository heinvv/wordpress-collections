import { styled } from '@mui/material/styles';
import { radius } from '../design/tokens';

export const Preview = styled('img')(({ theme }) => ({ width: '100%', maxHeight: '50vh', objectFit: 'contain', borderRadius: radius.control, backgroundColor: theme.vars.palette.surface.sidebar }));

export const VideoPreview = styled('video')(({ theme }) => ({ width: '100%', maxHeight: '50vh', borderRadius: radius.control, backgroundColor: theme.vars.palette.surface.sidebar }));

export const AudioPreview = styled('audio')({ width: '100%' });

/** A PDF in the browser's own viewer. */
export const DocumentPreview = styled('iframe')(({ theme }) => ({ width: '100%', height: '50vh', border: `1px solid ${theme.vars.palette.divider}`, borderRadius: radius.control }));

/** The facts about a file, with copying and opening it on the same line. */
export const FactsRow = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(0.5, 1) }));

/** While choosing files to remove together: how many, and what to do with them. */
export const SelectionBar = styled('div')(({ theme }) => ({
  ...theme.typography.body2,
  position: 'sticky',
  top: 0,
  zIndex: 1,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  padding: theme.spacing(1.5, 2),
  borderRadius: radius.control,
  backgroundColor: theme.vars.palette.surface.selected,
}));
