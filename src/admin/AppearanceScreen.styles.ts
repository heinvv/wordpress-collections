import { styled } from '@mui/material/styles';
import { color, font, radius } from '../design/tokens';
import { BAR_HEIGHT, underTheBar } from './AdminLayout.styles';

export const Columns = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'minmax(320px, 420px) minmax(0, 1fr)',
  gap: theme.spacing(3),
  alignItems: 'start',
  '& > form': { display: 'flex', flexDirection: 'column', gap: theme.spacing(2) },
  [theme.breakpoints.down('lg')]: { gridTemplateColumns: '1fr' },
}));

export const Preview = styled('div')(({ theme }) => ({
  position: 'sticky',
  ...underTheBar(24),
  '& iframe': {
    display: 'block',
    width: '100%',
    height: `calc(100vh - 80px - var(${BAR_HEIGHT}, 57px))`,
    minHeight: 520,
    border: `1px solid ${color.line}`,
    borderRadius: radius.panel,
    backgroundColor: color.background,
  },
  [theme.breakpoints.down('lg')]: { position: 'static' },
}));

export const PresetList = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(1) }));

export const PresetCard = styled('label', { shouldForwardProp: (prop) => prop !== 'isChosen' })<{ isChosen: boolean }>(({ theme, isChosen }) => ({
  display: 'flex',
  alignItems: 'flex-start',
  gap: theme.spacing(0.5),
  padding: theme.spacing(1, 1.5, 1, 0.5),
  border: `1px solid ${isChosen ? color.ink : color.line}`,
  boxShadow: isChosen ? `inset 0 0 0 1px ${color.ink}` : 'none',
  borderRadius: radius.control,
  cursor: 'pointer',
  '&:hover': { borderColor: isChosen ? color.ink : color.lineHover, backgroundColor: color.subtle },
  '& .MuiRadio-root': { marginTop: -4 },
}));

export const PresetText = styled('span')({ display: 'flex', flexDirection: 'column' });

export const Choices = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(2.5) }));

export const Choice = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'flex-start',
  gap: theme.spacing(1),
  '& .MuiToggleButtonGroup-root': { flexWrap: 'wrap' },
}));

export const ColourInput = styled('input')({
  width: 44,
  height: 32,
  padding: 2,
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.control,
  backgroundColor: color.background,
  cursor: 'pointer',
});

export const CssEditor = styled('div')({ '& textarea': { fontFamily: font.code, fontSize: 14, lineHeight: 1.5 } });

export const TemplateGrid = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fill, minmax(170px, 1fr))',
  gap: theme.spacing(1),
}));

export const TemplateCard = styled('label', { shouldForwardProp: (prop) => prop !== 'isChosen' })<{ isChosen: boolean }>(({ theme, isChosen }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.75),
  padding: theme.spacing(1),
  border: `1px solid ${isChosen ? color.ink : color.line}`,
  boxShadow: isChosen ? `inset 0 0 0 1px ${color.ink}` : 'none',
  borderRadius: radius.control,
  cursor: 'pointer',
  '&:hover': { borderColor: isChosen ? color.ink : color.lineHover, backgroundColor: color.subtle },
  '&:focus-within': { outline: `2px solid ${color.ink}`, outlineOffset: 1 },
  '& input': { position: 'absolute', opacity: 0, pointerEvents: 'none' },
}));

export const Swatch = styled('span')({ display: 'grid', gridTemplateColumns: '1fr 1fr', height: 52, borderRadius: radius.item, overflow: 'hidden', border: `1px solid ${color.line}` });

export const SwatchMode = styled('span')<{ colors: { background: string; sidebar: string; ink: string; primary: string; line: string } }>(({ colors }) => ({
  display: 'grid',
  gridTemplateColumns: '28% 1fr',
  backgroundColor: colors.background,
  '& > span:first-of-type': { backgroundColor: colors.sidebar, borderRight: `1px solid ${colors.line}` },
  '& > span:last-of-type': { display: 'flex', flexDirection: 'column', justifyContent: 'center', gap: 6, padding: '0 8px' },
  '& i': { display: 'block', height: 4, width: '80%', borderRadius: 2, backgroundColor: colors.ink },
  '& b': { display: 'block', height: 9, width: 28, borderRadius: 3, backgroundColor: colors.primary },
}));

export const TemplateName = styled('span')({ display: 'flex', alignItems: 'baseline', justifyContent: 'space-between', gap: 4 });

export const SavedList = styled('ul')(({ theme }) => ({ listStyle: 'none', margin: 0, padding: 0, display: 'flex', flexDirection: 'column', gap: theme.spacing(0.5) }));

export const SavedItem = styled('li')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(0.5, 0.5, 0.5, 1.5),
  border: `1px solid ${color.line}`,
  borderRadius: radius.control,
  '& > :first-of-type': { flex: 1, minWidth: 0 },
}));

export const ColorRows = styled('div')({ display: 'flex', flexDirection: 'column' });

export const ColorRow = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: '44px minmax(0, 1fr) auto auto',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  padding: theme.spacing(0.75, 0),
  borderTop: `1px solid ${color.line}`,
  '&:first-of-type': { borderTop: 0 },
}));

export const Ratio = styled('span', { shouldForwardProp: (prop) => prop !== 'isLow' })<{ isLow: boolean }>(({ theme, isLow }) => ({
  ...theme.typography.code,
  padding: '1px 6px',
  borderRadius: radius.item,
  color: isLow ? theme.vars.palette.error.main : color.textSecondary,
  border: `1px solid ${isLow ? theme.vars.palette.error.main : color.line}`,
  whiteSpace: 'nowrap',
}));

export const FontName = styled('span')<{ family: string }>(({ family }) => ({ fontFamily: family }));

export const Logo = styled('span')<{ isDark?: boolean }>(({ isDark }) => ({
  width: 44,
  height: 44,
  flex: 'none',
  display: 'grid',
  placeItems: 'center',
  border: `1px solid ${color.line}`,
  borderRadius: radius.item,
  backgroundColor: isDark ? '#18181b' : color.background,
  color: color.textSecondary,
  overflow: 'hidden',
  '& img': { width: '100%', height: '100%', objectFit: 'contain' },
}));

export const Variables = styled('ul')(({ theme }) => ({
  margin: theme.spacing(1, 0, 0),
  padding: 0,
  listStyle: 'none',
  columns: 2,
  '& li': { ...theme.typography.code, lineHeight: 1.7 },
}));

export const AppearanceTabs = styled('div')({ borderBottom: `1px solid ${color.line}` });

export const PlaceList = styled('ul')({ listStyle: 'none', margin: 0, padding: 0, display: 'flex', flexDirection: 'column' });

export const PlaceItem = styled('li', { shouldForwardProp: (prop) => prop !== 'isOpen' })<{ isOpen: boolean }>(({ theme, isOpen }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1.5),
  padding: theme.spacing(1, 0, isOpen ? 2 : 1),
  borderTop: `1px solid ${color.line}`,
  '&:first-of-type': { borderTop: 0 },
}));

export const PlaceTop = styled('div')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  '& > :first-of-type': { flex: 1, minWidth: 0 },
  '& > .MuiButton-root': { flex: 'none', minWidth: 64 },
}));

export const PlaceState = styled('span', { shouldForwardProp: (prop) => prop !== 'hasContent' })<{ hasContent: boolean }>(({ theme, hasContent }) => ({
  ...theme.typography.caption,
  maxWidth: 160,
  overflow: 'hidden',
  textOverflow: 'ellipsis',
  whiteSpace: 'nowrap',
  padding: '2px 8px',
  borderRadius: radius.tag,
  color: hasContent ? color.ink : color.textSecondary,
  border: `1px solid ${hasContent ? color.lineStrong : color.line}`,
}));
