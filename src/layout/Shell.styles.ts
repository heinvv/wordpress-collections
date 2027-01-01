import Drawer from '@mui/material/Drawer';
import { styled, type Theme } from '@mui/material/styles';
import { NavLink } from 'react-router';
import type { Layout } from '../design/themes';
import { color, radius } from '../design/tokens';

const sidebarWidth = 252;

const withoutLayoutProp = { shouldForwardProp: (prop: string) => prop !== 'layout' };

const directionOfLayout: Record<Layout, 'row' | 'row-reverse' | 'column'> = { 'sidebar-left': 'row', 'sidebar-right': 'row-reverse', 'top-bar': 'column' };

export const Frame = styled('div', withoutLayoutProp)<{ layout: Layout }>(({ theme, layout }) => ({
  display: 'flex',
  flexDirection: directionOfLayout[layout],
  minHeight: '100dvh',
  [theme.breakpoints.down('md')]: { flexDirection: 'row' },
}));

export const DesktopSidebar = styled('div', withoutLayoutProp)<{ layout: Layout }>(({ theme, layout }) => ({
  width: sidebarWidth,
  flex: 'none',
  position: 'sticky',
  top: 0,
  height: '100dvh',
  [layout === 'sidebar-right' ? 'borderLeft' : 'borderRight']: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('md')]: { display: 'none' },
}));

export const PhoneSidebar = styled(Drawer)({ '& .MuiDrawer-paper': { width: sidebarWidth + 28 } });

export const Main = styled('main')({ flex: 1, minWidth: 0, display: 'flex', flexDirection: 'column' });

export const PhoneBar = styled('div')(({ theme }) => ({
  display: 'none',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1, 1),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  '& > :first-child:not(button)': { paddingBlock: theme.spacing(0.75), paddingLeft: theme.spacing(1) },
  [theme.breakpoints.down('md')]: { display: 'flex' },
}));

export const Sidebar = styled('nav')(({ theme }) => ({
  height: '100%',
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(3),
  padding: theme.spacing(2, 1.5),
  overflowY: 'auto',
  backgroundColor: theme.vars.palette.surface.sidebar,
  '&[data-icons="hidden"] :is(a, button) > :is(svg, .wpc-icon):first-child': { display: 'none' },
}));

export const SiteLink = styled('a')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  padding: theme.spacing(1),
  border: `1px solid ${color.line}`,
  borderRadius: radius.control,
  backgroundColor: theme.vars.palette.background.paper,
  textDecoration: 'none',
  '&:hover': { borderColor: color.lineHover },
}));

export const SiteMark = styled('span')(({ theme }) => ({
  width: 30,
  height: 30,
  flex: 'none',
  display: 'grid',
  placeItems: 'center',
  borderRadius: radius.item,
  backgroundColor: theme.vars.palette.primary.main,
  color: theme.vars.palette.primary.contrastText,
  fontWeight: 600,
  '& img': { width: '100%', height: '100%', objectFit: 'contain', borderRadius: radius.item },
  '& img[data-mode="dark"]': { display: 'none' },
  [theme.getColorSchemeSelector('dark')]: { '& img[data-mode="light"]': { display: 'none' }, '& img[data-mode="dark"]': { display: 'block' } },
}));

export const Stacked = styled('span')({ flex: 1, minWidth: 0, display: 'flex', flexDirection: 'column', '& > *': { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } });

export const NavGroup = styled('div')({ display: 'flex', flexDirection: 'column' });

export const NavLabel = styled('div')(({ theme }) => ({ ...theme.typography.caption, padding: theme.spacing(0, 1.5, 1), color: theme.vars.palette.text.secondary }));

export const navItem = ({ theme }: { theme: Theme }) => ({
  ...theme.typography.body1,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1.5),
  minHeight: 34,
  paddingInline: theme.spacing(1.5),
  borderRadius: radius.item,
  color: color.inkSoft,
  textDecoration: 'none',
  '& svg, & .wpc-icon': { fontSize: 18, color: color.textSecondary },
  '&:hover': { backgroundColor: color.hover },
  '&.active': { backgroundColor: theme.vars.palette.surface.selected, color: theme.vars.palette.text.primary, fontWeight: 500 },
  '@media (pointer: coarse)': { minHeight: 44 },
});

export const NavItem = styled(NavLink)(navItem);

export const NavExternal = styled('a')(navItem);

export const NavName = styled('span')({ flex: 1, minWidth: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' });

export const PersonRow = styled('div')(({ theme }) => ({
  marginTop: 'auto',
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1.5, 0.5, 0, 1.5),
  borderTop: `1px solid ${theme.vars.palette.divider}`,
}));

export const WaitingRow = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1, 1.5),
  minHeight: 65,
  padding: theme.spacing(1.5, 4),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('md')]: { paddingInline: theme.spacing(2) },
}));

export const WaitingText = styled('div')(({ theme }) => ({
  flex: '1 1 200px',
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  '&::before': { content: '""', width: 8, height: 8, flex: 'none', borderRadius: 2, backgroundColor: theme.vars.palette.waiting.main },
}));

export const NoteText = styled('div')({ flex: '1 1 260px', display: 'flex', flexDirection: 'column' });
