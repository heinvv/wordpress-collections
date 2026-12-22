import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

/** The screen inside wp-admin's content area, which public/admin.css clears for it. */
export const Screen = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(3),
  maxWidth: 1180,
  padding: theme.spacing(4, 4, 6),
  color: color.ink,
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2, 2, 4) },
}));

export const Header = styled('header')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
}));

export const Eyebrow = styled('span')(({ theme }) => ({
  ...theme.typography.caption,
  color: color.textSecondary,
  textTransform: 'uppercase',
  letterSpacing: '0.06em',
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
