import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const GroupBoxes = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))',
  gap: theme.spacing(1.5),
  marginTop: theme.spacing(1.5),
}));

export const GroupBox = styled('div', { shouldForwardProp: (prop) => prop !== 'isDropTarget' })<{ isDropTarget: boolean }>(({ theme, isDropTarget }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(1.5),
  border: `1px ${isDropTarget ? 'dashed' : 'solid'} ${isDropTarget ? color.dashed : color.line}`,
  borderRadius: radius.panel,
  background: isDropTarget ? color.hover : color.subtle,
}));

export const GroupTop = styled('div')(({ theme }) => ({
  display: 'flex',
  alignItems: 'flex-start',
  gap: theme.spacing(0.5),
}));

export const FixedGroupName = styled('span')(({ theme }) => ({
  minHeight: 40,
  display: 'flex',
  alignItems: 'center',
  fontWeight: 600,
  fontSize: theme.typography.body2.fontSize,
}));

export const GroupCollections = styled('ul')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  gap: theme.spacing(0.75),
  minHeight: 32,
  margin: 0,
  padding: 0,
  listStyle: 'none',
}));

export const EmptyGroup = styled('li')(({ theme }) => ({
  fontSize: theme.typography.body2.fontSize,
  color: color.textSecondary,
}));

export const MenuActions = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  gap: theme.spacing(1),
  marginTop: theme.spacing(1.5),
}));
