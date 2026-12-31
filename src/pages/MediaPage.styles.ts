import { styled } from '@mui/material/styles';
import { radius } from '../design/tokens';

export const Preview = styled('img')(({ theme }) => ({ width: '100%', maxHeight: '50vh', objectFit: 'contain', borderRadius: radius.control, backgroundColor: theme.vars.palette.surface.sidebar }));

export const VideoPreview = styled('video')(({ theme }) => ({ width: '100%', maxHeight: '50vh', borderRadius: radius.control, backgroundColor: theme.vars.palette.surface.sidebar }));

export const AudioPreview = styled('audio')({ width: '100%' });

export const DocumentPreview = styled('iframe')(({ theme }) => ({ width: '100%', height: '50vh', border: `1px solid ${theme.vars.palette.divider}`, borderRadius: radius.control }));

export const FactsRow = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(0.5, 1) }));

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
