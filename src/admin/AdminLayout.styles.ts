import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const Screen = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(3),
  maxWidth: 1180,
  padding: theme.spacing(3, 4, 6),
  color: color.ink,
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2, 2, 4) },
}));

export const BAR_HEIGHT = '--wpc-admin-bar-height';

const toolbarScrollsAwayMedia = '@media (max-width: 600px)';

export const underTheBar = (gap = 0) => ({
  top: `calc(32px + var(${BAR_HEIGHT}, 57px) + ${gap}px)`,
  '@media (max-width: 782px)': { top: `calc(46px + var(${BAR_HEIGHT}, 57px) + ${gap}px)` },
  [toolbarScrollsAwayMedia]: { top: `calc(var(${BAR_HEIGHT}, 57px) + ${gap}px)` },
});

export const StickyTabs = styled('div')({
  position: 'sticky',
  ...underTheBar(),
  zIndex: 9,
  backgroundColor: color.background,
  borderBottom: `1px solid ${color.line}`,
});

export const Sticky = styled('header', { shouldForwardProp: (prop) => prop !== 'isDirty' })<{ isDirty: boolean }>(({ theme, isDirty }) => ({
  position: 'sticky',
  top: 32,
  zIndex: 10,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  columnGap: theme.spacing(1.5),
  minHeight: 56,
  padding: theme.spacing(0, 4),
  backgroundColor: color.background,
  borderBottom: `1px solid ${isDirty ? theme.vars.palette.waiting.main : color.line}`,
  boxShadow: isDirty ? `inset 0 -2px 0 ${theme.vars.palette.waiting.main}` : 'none',
  [theme.breakpoints.down('md')]: { padding: theme.spacing(0.5, 2) },
  '@media (max-width: 782px)': { top: 46 },
  [toolbarScrollsAwayMedia]: { top: 0 },
}));

export const Logo = styled('div')({ display: 'flex', alignItems: 'center', color: color.ink });

export const Separator = styled('span')({ color: color.textSecondary, fontSize: 18 });

export const PageName = styled('span')(({ theme }) => ({ ...theme.typography.body1, fontWeight: 600, color: color.ink, whiteSpace: 'nowrap' }));

export const HeaderActions = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1), marginLeft: 'auto', padding: theme.spacing(1, 0) }));

export const Status = styled('span', { shouldForwardProp: (prop) => prop !== 'isDirty' })<{ isDirty: boolean }>(({ theme, isDirty }) => ({
  ...theme.typography.body2,
  display: 'inline-flex',
  alignItems: 'center',
  gap: 6,
  marginRight: theme.spacing(0.5),
  fontWeight: isDirty ? 600 : 400,
  color: isDirty ? theme.vars.palette.waiting.text : color.textSecondary,
  '& svg': { color: theme.vars.palette.success.main },
}));

export const UnsavedDot = styled('span')(({ theme }) => ({ width: 8, height: 8, flex: 'none', borderRadius: '50%', backgroundColor: theme.vars.palette.waiting.main }));

export const Eyebrow = styled('span')(({ theme }) => ({ ...theme.typography.caption, fontWeight: 600, letterSpacing: '0.08em', textTransform: 'uppercase', color: color.textSecondary }));

export const TitleBlock = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'flex-start',
  gap: theme.spacing(0.75),
  maxWidth: 760,
  '& h1': { fontSize: 30, letterSpacing: '-0.02em', margin: 0 },
}));

export const Section = styled('section')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(2),
  padding: theme.spacing(3),
  border: `1px solid ${color.line}`,
  borderRadius: radius.panel,
  backgroundColor: color.background,
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2) },
}));

export const SectionTop = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'flex-start',
  justifyContent: 'space-between',
  gap: theme.spacing(2),
}));

export const SectionText = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.5),
  maxWidth: 720,
}));

export const Row = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1.5),
}));

export const Actions = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1),
}));

export const Switches = styled('div')({ display: 'flex', flexDirection: 'column' });

export const TableFrame = styled('div')(({ theme }) => ({
  margin: theme.spacing(0, -3),
  overflowX: 'auto',
  borderTop: `1px solid ${color.line}`,
  '& tbody tr:last-child > *': { borderBottom: 0 },
  [theme.breakpoints.down('md')]: { margin: theme.spacing(0, -2) },
}));
