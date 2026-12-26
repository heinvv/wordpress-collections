import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const DropArea = styled('div', { shouldForwardProp: (prop) => prop !== 'isOver' })<{ isOver: boolean }>(({ isOver }) => ({
  position: 'relative',
  // Fills the rest of the page, so there is room to drop below the files too.
  flexGrow: 1,
  minHeight: 160,
  borderRadius: radius.panel,
  outline: isOver ? `2px dashed ${color.primary}` : 'none',
  outlineOffset: 4,
}));

/** Over the area while files are dragged onto it. */
export const DropHint = styled('div')(({ theme }) => ({
  ...theme.typography.subtitle2,
  position: 'absolute',
  inset: 0,
  zIndex: 2,
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'center',
  justifyContent: 'center',
  gap: theme.spacing(1),
  minHeight: 160,
  borderRadius: radius.panel,
  backgroundColor: `color-mix(in srgb, ${color.background} 88%, transparent)`,
  color: color.ink,
  pointerEvents: 'none',
}));
