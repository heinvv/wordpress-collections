import { styled } from '@mui/material/styles';
import { color } from '../design/tokens';
import type { Handle } from './imageEdit';

export const Tools = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1), margin: theme.spacing(1, 0) }));

/** The image as it will be, with the frame on it. Exactly as large as the drawing, so the frame's parts are the image's. */
export const EditStage = styled('div')(({ theme }) => ({
  position: 'relative',
  width: 'fit-content',
  maxWidth: '100%',
  margin: theme.spacing(1, 'auto'),
  overflow: 'hidden',
  touchAction: 'none',
  '& canvas': { display: 'block', maxWidth: '100%' },
}));

/** The part to keep; everything outside it is dimmed. */
export const Frame = styled('div')({
  position: 'absolute',
  boxSizing: 'border-box',
  border: '2px solid #fff',
  outline: `1px solid ${color.ink}`,
  boxShadow: '0 0 0 9999px rgba(0, 0, 0, 0.5)',
  cursor: 'move',
  '&:focus-visible': { outline: '3px solid #fff', outlineOffset: 2 },
});

const place: Record<Exclude<Handle, 'move'>, { top?: number; bottom?: number; left?: number; right?: number; cursor: string }> = {
  nw: { top: -7, left: -7, cursor: 'nwse-resize' },
  ne: { top: -7, right: -7, cursor: 'nesw-resize' },
  sw: { bottom: -7, left: -7, cursor: 'nesw-resize' },
  se: { bottom: -7, right: -7, cursor: 'nwse-resize' },
};

export const Corner = styled('span', { shouldForwardProp: (prop) => prop !== 'corner' })<{ corner: Handle }>(({ corner }) => ({
  position: 'absolute',
  width: 14,
  height: 14,
  borderRadius: 2,
  backgroundColor: '#fff',
  border: `1px solid ${color.ink}`,
  ...(corner === 'move' ? {} : place[corner]),
}));
