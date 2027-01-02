import { styled } from '@mui/material/styles';
import { color } from '../design/tokens';

const controlHeight = { regular: 36, compact: 30 };

export const SampleBox = styled('div', { shouldForwardProp: (prop) => prop !== 'compact' })<{ compact: boolean }>(({ theme, compact }) => ({
  ...theme.typography.body2,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  minWidth: 0,
  minHeight: compact ? controlHeight.compact : controlHeight.regular,
  padding: theme.spacing(0, 1.25),
  boxSizing: 'border-box',
  border: `1px solid ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  backgroundColor: color.background,
  color: color.textSecondary,
  '& > svg': { flex: 'none', fontSize: 18, marginLeft: 'auto' },
}));

export const SampleValue = styled('span')({ minWidth: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' });

export const Lines = styled('div', { shouldForwardProp: (prop) => prop !== 'compact' })<{ compact: boolean }>(({ theme, compact }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(compact ? 1 : 1.5, 1.25),
  border: `1px solid ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  backgroundColor: color.background,
}));

export const Line = styled('span')({ display: 'block', height: 8, borderRadius: 4, backgroundColor: color.line });

const HEIGHT_OF_THE_TEXT_IN_A_FULL_EDITOR = 110;

export const Editor = styled('div', { shouldForwardProp: (prop) => prop !== 'compact' })<{ compact: boolean }>(({ theme, compact }) => ({
  overflow: 'hidden',
  border: `1px solid ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  backgroundColor: color.background,
  '& > div:last-child': { border: 0, borderRadius: 0, boxSizing: 'border-box', minHeight: compact ? 0 : HEIGHT_OF_THE_TEXT_IN_A_FULL_EDITOR },
}));

export const EditorTools = styled('div')(({ theme }) => ({
  ...theme.typography.caption,
  display: 'flex',
  flexWrap: 'wrap',
  gap: theme.spacing(0.25, 1.25),
  padding: theme.spacing(0.5, 1.25),
  borderBottom: `1px solid ${color.line}`,
  backgroundColor: color.subtle,
  color: color.textSecondary,
  fontWeight: 700,
}));

export const Picture = styled('div', { shouldForwardProp: (prop) => prop !== 'compact' })<{ compact: boolean }>(({ theme, compact }) => ({
  ...theme.typography.body2,
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'center',
  justifyContent: 'center',
  gap: theme.spacing(0.5),
  height: compact ? 56 : 88,
  border: `1px dashed ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  backgroundColor: color.subtle,
  color: color.textSecondary,
}));

export const Options = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', gap: theme.spacing(0.75, 2) }));

export const Option = styled('span')(({ theme }) => ({ ...theme.typography.body2, display: 'inline-flex', alignItems: 'center', gap: theme.spacing(0.75), color: color.textSecondary }));

export const Tick = styled('span', { shouldForwardProp: (prop) => prop !== 'round' })<{ round: boolean }>(({ round }) => ({
  width: 16,
  height: 16,
  boxSizing: 'border-box',
  border: `1.5px solid ${color.lineStrong}`,
  borderRadius: round ? '50%' : 3,
  backgroundColor: color.background,
}));

export const Segments = styled('div')(({ theme }) => ({
  display: 'inline-flex',
  alignSelf: 'flex-start',
  overflow: 'hidden',
  border: `1px solid ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  '& > span': { ...theme.typography.body2, padding: theme.spacing(0.5, 1.5), color: color.textSecondary },
  '& > span + span': { borderLeft: `1px solid ${color.lineStrong}` },
}));

export const Switch = styled('span')(({ theme }) => ({ ...theme.typography.body2, display: 'inline-flex', alignItems: 'center', gap: theme.spacing(1.25), color: color.textSecondary }));

export const SwitchTrack = styled('span')({ position: 'relative', flex: 'none', width: 36, height: 20, borderRadius: 10, backgroundColor: color.lineStrong });

export const SwitchKnob = styled('span')({ position: 'absolute', top: 2, left: 2, width: 16, height: 16, borderRadius: '50%', backgroundColor: color.background, boxShadow: '0 1px 2px rgba(0, 0, 0, 0.2)' });

export const Slider = styled('span')(({ theme }) => ({
  position: 'relative',
  display: 'block',
  height: 4,
  margin: theme.spacing(1.5, 1),
  borderRadius: 2,
  backgroundColor: color.line,
  '&::after': { content: '""', position: 'absolute', top: -6, left: '40%', width: 16, height: 16, borderRadius: '50%', backgroundColor: color.lineStrong },
}));

export const Swatch = styled('span')({ flex: 'none', width: 18, height: 18, borderRadius: 4, backgroundColor: '#2563eb' });
