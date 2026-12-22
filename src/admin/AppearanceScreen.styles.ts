import { styled } from '@mui/material/styles';
import { color, font, radius } from '../design/tokens';

/** The choices beside a preview of the app, which stays in view while scrolling. */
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
  top: 56,
  '& iframe': {
    display: 'block',
    width: '100%',
    height: 'calc(100vh - 120px)',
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

export const Choice = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', alignItems: 'flex-start', gap: theme.spacing(1) }));

export const ColourInput = styled('input')({
  width: 44,
  height: 32,
  padding: 2,
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.control,
  backgroundColor: color.background,
  cursor: 'pointer',
});

export const CssEditor = styled('div')({ '& textarea': { fontFamily: font.code, fontSize: 12.5, lineHeight: 1.5 } });
