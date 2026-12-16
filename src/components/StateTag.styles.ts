import { styled } from '@mui/material/styles';

export const Tag = styled('span', { shouldForwardProp: (property) => property !== 'isWaiting' })<{ isWaiting: boolean }>(({ theme, isWaiting }) => ({
  ...theme.typography.caption,
  flex: 'none',
  fontWeight: 500,
  padding: '1px 6px',
  borderRadius: 4,
  backgroundColor: isWaiting ? theme.palette.waiting.background : theme.palette.surface.selected,
  color: isWaiting ? theme.palette.waiting.text : '#3f3f46',
}));
