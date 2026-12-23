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
 * The bar stays under wp-admin's toolbar (32 px, 46 px on small screens) while the screen
 * scrolls. Unsaved changes give it an amber edge. On small screens the tabs get their own row.
 */
export const Sticky = styled('header', { shouldForwardProp: (prop) => prop !== 'isDirty' })<{ isDirty: boolean }>(({ theme, isDirty }) => ({
  position: 'sticky',
  top: 32,
  zIndex: 10,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  columnGap: theme.spacing(2.5),
  minHeight: 56,
  padding: theme.spacing(0, 4),
  backgroundColor: color.background,
  borderBottom: `1px solid ${isDirty ? theme.vars.palette.waiting.main : color.line}`,
  boxShadow: isDirty ? `inset 0 -2px 0 ${theme.vars.palette.waiting.main}` : 'none',
  [theme.breakpoints.down('md')]: { padding: theme.spacing(1, 2, 0), rowGap: theme.spacing(1) },
  '@media (max-width: 782px)': { top: 46 },
}));

/** The logo, with a line between it and the tabs. */
export const Logo = styled('div')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  paddingRight: theme.spacing(2.5),
  borderRight: `1px solid ${color.line}`,
  color: color.ink,
  [theme.breakpoints.down('md')]: { borderRight: 0 },
}));

export const Nav = styled('nav')(({ theme }) => ({
  flex: 1,
  alignSelf: 'stretch',
  display: 'flex',
  gap: theme.spacing(2.5),
  overflowX: 'auto',
  [theme.breakpoints.down('md')]: { order: 3, flexBasis: '100%' },
}));

export const NavLink = styled('a')(({ theme }) => ({
  ...theme.typography.body2,
  display: 'flex',
  alignItems: 'center',
  padding: theme.spacing(1, 0.25),
  color: color.textSecondary,
  textDecoration: 'none',
  whiteSpace: 'nowrap',
  '&:hover': { color: color.ink },
  '&[aria-current="page"]': { color: color.ink, fontWeight: 600, boxShadow: `inset 0 -2px 0 ${color.ink}` },
}));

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

/** The screen's title and the line about it, above the sections. They scroll with the page. */
export const TitleBlock = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'flex-start',
  gap: theme.spacing(0.75),
  maxWidth: 760,
  '& h1': { fontSize: 24, margin: 0 },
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
