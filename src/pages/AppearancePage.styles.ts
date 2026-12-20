import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const PresetGrid = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fill, minmax(190px, 1fr))',
  gap: theme.spacing(1.5),
}));

export const PresetCard = styled('label')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(1.25),
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.panel,
  cursor: 'pointer',
  '&:hover': { borderColor: color.lineHover },
  '&:has(input:checked)': { borderColor: color.ink, boxShadow: `inset 0 0 0 1px ${color.ink}` },
  '&:has(input:focus-visible)': { outline: `2px solid ${color.ink}`, outlineOffset: 2 },
  '& input': { position: 'absolute', opacity: 0, pointerEvents: 'none' },
}));

/** A small drawing of the app in a preset's own colours, so the card shows what it does. */
export const Miniature = styled('div')({
  display: 'flex',
  height: 74,
  overflow: 'hidden',
  borderRadius: radius.item,
  border: '1px solid',
});

export const MiniSidebar = styled('div')({ width: 46, padding: 6, display: 'flex', flexDirection: 'column', gap: 4, borderRight: '1px solid' });

export const MiniMain = styled('div')({ flex: 1, padding: 8, display: 'flex', flexDirection: 'column', gap: 5 });

export const MiniBar = styled('span')({ display: 'block', height: 5, borderRadius: 3 });

export const OptionRows = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'minmax(120px, 180px) 1fr',
  alignItems: 'center',
  gap: theme.spacing(1.75, 2),
  [theme.breakpoints.down('sm')]: { gridTemplateColumns: '1fr' },
}));

export const AccentRow = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1),
  '& input[type="color"]': { width: 44, height: 40, padding: 4, border: `1px solid ${color.lineStrong}`, borderRadius: radius.control, background: color.background, cursor: 'pointer' },
}));

export const Swatch = styled('span')(({ theme }) => ({
  ...theme.typography.caption,
  display: 'inline-flex',
  alignItems: 'center',
  gap: theme.spacing(0.75),
  '&::before': { content: '""', width: 14, height: 14, borderRadius: radius.tag, backgroundColor: 'var(--swatch)', border: `1px solid ${color.line}` },
}));

export const CssInput = styled('textarea')(({ theme }) => ({
  ...theme.typography.code,
  minHeight: 180,
  padding: theme.spacing(1.25, 1.5),
  resize: 'vertical',
  color: color.ink,
  backgroundColor: color.background,
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.control,
  '&:focus': { outline: `2px solid ${color.ink}`, outlineOffset: 1 },
}));

export const SaveBar = styled('div')(({ theme }) => ({
  position: 'sticky',
  bottom: 0,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1.5, 0),
  backgroundColor: color.background,
  borderTop: `1px solid ${color.line}`,
}));
