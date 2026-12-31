import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const GuideCard = styled('section')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(2.5),
  maxWidth: 760,
  padding: theme.spacing(4),
  border: `1px solid ${color.line}`,
  borderRadius: radius.panel,
  backgroundColor: color.background,
  [theme.breakpoints.down('sm')]: { padding: theme.spacing(2.5) },
}));

export const StepList = styled('ol')(({ theme }) => ({
  listStyle: 'none',
  margin: 0,
  padding: 0,
  display: 'grid',
  gridTemplateColumns: 'repeat(5, minmax(0, 1fr))',
  gap: theme.spacing(1),
  maxWidth: 760,
}));

export const StepItem = styled('li', { shouldForwardProp: (property) => property !== 'isReached' && property !== 'isCurrent' })<{ isReached: boolean; isCurrent: boolean }>(({ theme, isReached, isCurrent }) => ({
  ...theme.typography.caption,
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.75),
  color: isCurrent ? color.ink : color.textSecondary,
  fontWeight: isCurrent ? 600 : 400,
  '&::before': { content: '""', height: 4, borderRadius: 2, backgroundColor: isReached ? color.ink : color.line },
}));

export const DefaultNote = styled('div')(({ theme }) => ({
  ...theme.typography.body2,
  padding: theme.spacing(1.75, 2),
  borderRadius: radius.panel,
  border: `1px solid ${color.line}`,
  backgroundColor: color.selected,
  lineHeight: 1.5,
}));

export const AddedRole = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.75),
  padding: theme.spacing(2),
  borderRadius: radius.panel,
  border: `1px dashed ${color.lineStrong}`,
}));

export const CollectionChoices = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))',
  gap: theme.spacing(1.5),
}));

export const CollectionChoice = styled('label', { shouldForwardProp: (property) => property !== 'isOn' })<{ isOn: boolean }>(({ theme, isOn }) => ({
  display: 'flex',
  alignItems: 'flex-start',
  gap: theme.spacing(1),
  padding: theme.spacing(1, 1.5, 1, 0.5),
  minHeight: 44,
  border: `1px solid ${isOn ? color.ink : color.line}`,
  borderRadius: radius.panel,
  cursor: 'pointer',
}));

export const Summary = styled('dl')(({ theme }) => ({
  margin: 0,
  display: 'grid',
  gridTemplateColumns: 'minmax(140px, 200px) minmax(0, 1fr)',
  rowGap: theme.spacing(1.25),
  columnGap: theme.spacing(2),
  '& dt': { color: color.textSecondary },
  '& dd': { margin: 0 },
}));

export const GuideActions = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  justifyContent: 'space-between',
  alignItems: 'center',
  gap: theme.spacing(1),
  paddingTop: theme.spacing(2),
  borderTop: `1px solid ${color.line}`,
}));

export const ResumeCard = styled('aside')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1.5, 3),
  padding: theme.spacing(2, 2.5),
  borderRadius: radius.panel,
  border: `1px solid ${color.line}`,
  backgroundColor: theme.vars.palette.waiting.background,
  color: theme.vars.palette.waiting.text,
}));
