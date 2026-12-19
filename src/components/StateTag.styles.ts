import { styled } from '@mui/material/styles';
import { color } from '../design/tokens';

export const Tag = styled('span', { shouldForwardProp: (property) => property !== 'isWaiting' })<{ isWaiting: boolean }>(({ theme, isWaiting }) => ({
  ...theme.typography.caption,
  flex: 'none',
  fontWeight: 500,
  padding: '1px 6px',
  borderRadius: 4,
  backgroundColor: isWaiting ? theme.vars.palette.waiting.background : theme.vars.palette.surface.selected,
  color: isWaiting ? theme.vars.palette.waiting.text : color.inkSoft,
}));
