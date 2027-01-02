import ButtonBase from '@mui/material/ButtonBase';
import Drawer from '@mui/material/Drawer';
import IconButton from '@mui/material/IconButton';
import { styled, type Theme } from '@mui/material/styles';
import { NavLink } from 'react-router';
import type { Layout, SidebarWidth } from '../design/themes';
import { color, radius } from '../design/tokens';
import { ownMenuColours } from './menuColours';

const pixelsOfSidebarWidth: Record<SidebarWidth, number> = { narrow: 220, default: 252, wide: 296 };
const extraWidthOfPhoneMenu = 28;
const railWidth = 68;

const withoutLayoutProps = { shouldForwardProp: (prop: string) => prop !== 'layout' && prop !== 'isNarrow' && prop !== 'sidebarWidth' };

const directionOfLayout: Record<Layout, 'row' | 'row-reverse' | 'column'> = { 'sidebar-left': 'row', 'sidebar-right': 'row-reverse', 'top-bar': 'column', 'icon-rail': 'row', 'two-levels': 'row' };

export const Frame = styled('div', withoutLayoutProps)<{ layout: Layout }>(({ theme, layout }) => ({
  display: 'flex',
  flexDirection: directionOfLayout[layout],
  minHeight: '100dvh',
  [theme.breakpoints.down('md')]: { flexDirection: 'row' },
}));

export const DesktopSidebar = styled('div', withoutLayoutProps)<{ layout: Layout; isNarrow: boolean; sidebarWidth: SidebarWidth }>(({ theme, layout, isNarrow, sidebarWidth }) => ({
  width: isNarrow ? railWidth : pixelsOfSidebarWidth[sidebarWidth] + (layout === 'two-levels' ? railWidth : 0),
  flex: 'none',
  position: 'sticky',
  top: 0,
  height: '100dvh',
  [layout === 'sidebar-right' ? 'borderLeft' : 'borderRight']: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('md')]: { display: 'none' },
}));

export const PhoneSidebar = styled(Drawer, withoutLayoutProps)<{ sidebarWidth: SidebarWidth }>(({ sidebarWidth }) => ({ '& .MuiDrawer-paper': { width: pixelsOfSidebarWidth[sidebarWidth] + extraWidthOfPhoneMenu } }));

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
  ...ownMenuColours,
  '&[data-icons="hidden"] :is(a, button) > :is(svg, .wpc-icon):first-child': { display: 'none' },
  '&[data-narrow="true"]': {
    alignItems: 'center',
    gap: theme.spacing(2),
    paddingInline: theme.spacing(1),
    '& > a[data-area="site"]': { padding: theme.spacing(0.5), border: 0, backgroundColor: 'transparent' },
    '& [data-nav-item]': { width: 44, justifyContent: 'center', paddingInline: 0 },
    '& [data-nav-item] :is(svg, .wpc-icon)': { fontSize: 20 },
    '& [data-area="person"]': { flexDirection: 'column', padding: theme.spacing(1, 0, 0) },
  },
}));

export const RailToggle = styled(IconButton)(({ theme }) => ({ alignSelf: 'flex-start', marginTop: 'auto', marginLeft: theme.spacing(0.5), color: theme.vars.palette.text.secondary, '[data-narrow="true"] > &': { alignSelf: 'center', marginLeft: 0 }, '& + [data-area="person"]': { marginTop: 0 } }));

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

export const NavTabs = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  gap: theme.spacing(0.5),
  paddingBottom: theme.spacing(1),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
}));

export const NavTab = styled(ButtonBase)(({ theme }) => ({
  ...theme.typography.caption,
  minHeight: 28,
  padding: theme.spacing(0.5, 1.25),
  borderRadius: radius.item,
  color: theme.vars.palette.text.secondary,
  '&:hover': { color: color.ink, background: color.hover },
  '&[aria-selected="true"]': { backgroundColor: theme.vars.palette.surface.selected, color: theme.vars.palette.text.primary },
  '&:focus-visible': { outline: `2px solid ${theme.vars.palette.primary.main}`, outlineOffset: 1 },
  '@media (pointer: coarse)': { minHeight: 44 },
}));

export const TwoLevelFrame = styled('div')({ display: 'flex', height: '100%', '& > nav': { flex: 1, minWidth: 0 } });

export const GroupRail = styled('div')(({ theme }) => ({
  width: railWidth,
  flex: 'none',
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'center',
  padding: theme.spacing(2, 0.5),
  overflowY: 'auto',
  borderRight: `1px solid ${theme.vars.palette.divider}`,
  backgroundColor: theme.vars.palette.surface.sidebar,
  ...ownMenuColours,
}));

export const RailTabs = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(0.5), width: '100%' }));

export const RailTab = styled(ButtonBase)(({ theme }) => ({
  ...theme.typography.caption,
  flexDirection: 'column',
  gap: theme.spacing(0.25),
  width: '100%',
  minHeight: 52,
  padding: theme.spacing(0.75, 0.25),
  borderRadius: radius.item,
  color: theme.vars.palette.text.secondary,
  fontSize: 10,
  lineHeight: 1.2,
  textAlign: 'center',
  '& > span': { maxWidth: '100%', display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical', overflow: 'hidden', hyphens: 'auto', overflowWrap: 'anywhere' },
  '& :is(svg, .wpc-icon)': { fontSize: 20 },
  '&:hover': { color: color.ink, background: color.hover },
  '&[aria-selected="true"]': { backgroundColor: theme.vars.palette.surface.selected, color: theme.vars.palette.text.primary },
  '&:focus-visible': { outline: `2px solid ${theme.vars.palette.primary.main}`, outlineOffset: -2 },
}));

export const NavGroupToggle = styled(ButtonBase)(({ theme }) => ({
  ...theme.typography.caption,
  justifyContent: 'space-between',
  margin: theme.spacing(0, 0, 0.5),
  padding: theme.spacing(0.5, 1.5),
  borderRadius: radius.item,
  color: theme.vars.palette.text.secondary,
  '&:hover': { color: color.ink, background: color.hover },
  '& svg': { fontSize: 16, transition: 'transform 150ms' },
  '&[aria-expanded="false"] svg': { transform: 'rotate(-90deg)' },
}));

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
