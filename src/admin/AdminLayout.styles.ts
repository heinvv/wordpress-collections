import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

/** The screen inside wp-admin's content area, which public/admin.css clears for it. */
export const Screen = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(3),
  maxWidth: 1180,
  padding: theme.spacing(3, 4, 6),
  color: color.ink,
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2, 2, 4) },
}));

/**
 * The header stays under wp-admin's toolbar (32 px, 46 px on small screens) while the screen
 * scrolls. Unsaved changes give it an amber edge.
 */
export const Sticky = styled('header', { shouldForwardProp: (prop) => prop !== 'isDirty' })<{ isDirty: boolean }>(({ theme, isDirty }) => ({
  position: 'sticky',
  top: 32,
  zIndex: 10,
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(2, 4, 0),
  backgroundColor: color.background,
  borderBottom: `1px solid ${isDirty ? theme.vars.palette.waiting.main : color.line}`,
  boxShadow: isDirty ? `inset 0 -2px 0 ${theme.vars.palette.waiting.main}` : 'none',
  '@media (max-width: 782px)': { top: 46, padding: theme.spacing(1.5, 2, 0) },
}));

export const Bar = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1.5) }));

export const Mark = styled('span')({
  width: 28,
  height: 28,
  flex: 'none',
  display: 'grid',
  placeItems: 'center',
  borderRadius: radius.item,
  backgroundColor: color.ink,
  color: color.background,
  fontWeight: 600,
  fontSize: 13,
});

export const TitleRow = styled('div')(({ theme }) => ({
  flex: '1 1 240px',
  minWidth: 0,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  '& h1': { fontSize: 22, margin: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' },
}));

export const UnsavedDot = styled('span')(({ theme }) => ({ width: 8, height: 8, flex: 'none', borderRadius: '50%', backgroundColor: theme.vars.palette.waiting.main }));

export const HeaderActions = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1) }));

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

export const Nav = styled('nav')(({ theme }) => ({ display: 'flex', gap: theme.spacing(2.5), overflowX: 'auto' }));

export const NavLink = styled('a')(({ theme }) => ({
  ...theme.typography.body2,
  padding: theme.spacing(1, 0.25),
  color: color.textSecondary,
  textDecoration: 'none',
  whiteSpace: 'nowrap',
  '&:hover': { color: color.ink },
  '&[aria-current="page"]': { color: color.ink, fontWeight: 600, boxShadow: `inset 0 -2px 0 ${color.ink}` },
}));

/** A part of a screen with a title, as a panel. */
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

/** Switches beside a section's title, one under the other. */
export const Switches = styled('div')({ display: 'flex', flexDirection: 'column' });

/** A table inside a section, edge to edge. */
export const TableFrame = styled('div')(({ theme }) => ({
  margin: theme.spacing(0, -3),
  overflowX: 'auto',
  borderTop: `1px solid ${color.line}`,
  '& tbody tr:last-child > *': { borderBottom: 0 },
  [theme.breakpoints.down('md')]: { margin: theme.spacing(0, -2) },
}));
