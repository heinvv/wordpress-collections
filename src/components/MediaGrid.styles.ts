import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const Grid = styled('ul')(({ theme }) => ({ margin: 0, padding: 0, listStyle: 'none', display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(min(160px, 45%), 1fr))', gap: theme.spacing(2) }));

export const Tile = styled('button')(({ theme }) => ({
  width: '100%',
  padding: 0,
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  border: 0,
  background: 'none',
  color: 'inherit',
  font: 'inherit',
  textAlign: 'left',
  cursor: 'pointer',
  '&:disabled': { cursor: 'not-allowed', '& img': { opacity: 0.4 } },
  '&:focus-visible': { outline: 'none' },
  '&:focus-visible > span:first-of-type': { outline: `2px solid ${theme.vars.palette.primary.main}`, outlineOffset: 2 },
}));

export const TileImage = styled('span', { shouldForwardProp: (property) => property !== 'isPicked' })<{ isPicked: boolean }>(({ theme, isPicked }) => ({
  position: 'relative',
  display: 'grid',
  placeItems: 'center',
  aspectRatio: '3 / 2',
  borderRadius: radius.control,
  overflow: 'hidden',
  backgroundColor: theme.vars.palette.surface.sidebar,
  boxShadow: isPicked ? `0 0 0 2px ${color.background}, 0 0 0 4px ${theme.vars.palette.primary.main}` : undefined,
  '& img': { width: '100%', height: '100%', objectFit: 'cover' },
}));

export const PickedMark = styled('span')(({ theme }) => ({
  position: 'absolute',
  top: 6,
  right: 6,
  width: 24,
  height: 24,
  display: 'grid',
  placeItems: 'center',
  borderRadius: '50%',
  backgroundColor: theme.vars.palette.primary.main,
  color: theme.vars.palette.primary.contrastText,
  ...theme.typography.caption,
}));

export const TileName = styled('span')(({ theme }) => ({ ...theme.typography.body2, maxWidth: '100%', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }));

export const TileReason = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: theme.vars.palette.text.secondary, marginTop: theme.spacing(-0.75) }));
