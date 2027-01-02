import MenuIcon from '@mui/icons-material/MenuOutlined';
import IconButton from '@mui/material/IconButton';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { Outlet, ScrollRestoration, useLocation } from 'react-router';
import { Loading, Problem } from '../components/Notices';
import { useShownThemeSettings } from '../design/shownThemeSettings';
import { useStart } from '../queries';
import { DesktopSidebar, Frame, Main, PhoneBar, PhoneSidebar } from './Shell.styles';
import { isSearchShortcut, MenuSearchDialog, OpenSearchProvider } from './MenuSearch';
import { SidebarContent } from './SidebarContent';
import { TabBar } from './TabBar';
import { TopBar } from './TopBar';
import { useRailWidth } from './useRailWidth';
import { FooterArea, HeaderArea, Slot } from './Slot';
import { WaitingBar } from './WaitingBar';
import { WordPressClosedNote } from './WordPressClosedNote';

export const Shell = () => {
  const start = useStart();
  const location = useLocation();
  const [isMenuOpen, setIsMenuOpen] = useState(false);
  const [isSearching, setIsSearching] = useState(false);
  const { layout, phoneMenu, sidebarWidth, header, sidebarShape } = useShownThemeSettings();
  const railWidth = useRailWidth();
  const isRail = layout === 'icon-rail';

  useEffect(() => setIsMenuOpen(false), [location.pathname]);
  useEffect(() => {
    const openOnShortcut = (event: KeyboardEvent) => {
      if (isSearchShortcut(event)) {
        event.preventDefault();
        setIsSearching(true);
      }
    };
    window.addEventListener('keydown', openOnShortcut);
    return () => window.removeEventListener('keydown', openOnShortcut);
  }, []);

  if (start.isPending) {
    return <Loading />;
  }
  if (start.isError) {
    return <Problem error={start.error} onRetry={() => void start.refetch()} />;
  }

  const openSearch = () => (setIsMenuOpen(false), setIsSearching(true));
  const isEditing = /^\/(content\/[^/]+\/|single\/)/.test(location.pathname);
  const showsTabBar = phoneMenu === 'tab-bar' && !isEditing;
  const showsWaiting = start.data.waiting > 0 && !isEditing && location.pathname !== '/changes';

  return (
    <OpenSearchProvider value={openSearch}>
      <Frame data-layout={layout} data-sidebar-shape={sidebarShape} layout={layout}>
        {layout === 'top-bar' ? (
          <TopBar start={start.data} />
        ) : (
          <DesktopSidebar data-area="sidebar" layout={layout} isNarrow={isRail && railWidth.isNarrow} sidebarWidth={sidebarWidth}>
            <SidebarContent start={start.data} rail={isRail ? railWidth : undefined} />
          </DesktopSidebar>
        )}
        <PhoneSidebar sidebarWidth={sidebarWidth} anchor={layout === 'sidebar-right' ? 'right' : 'left'} open={isMenuOpen} onClose={() => setIsMenuOpen(false)}>
          <SidebarContent start={start.data} />
        </PhoneSidebar>
        <Main data-area="main" data-header={header}>
          <PhoneBar data-area="phone-bar">
            {!showsTabBar && (
              <IconButton aria-label={__('Show menu', 'collections-dashboard')} onClick={() => setIsMenuOpen(true)}>
                <MenuIcon />
              </IconButton>
            )}
            <Typography variant="h3" component="span">
              {start.data.siteName}
            </Typography>
          </PhoneBar>
          <Slot name="header" start={start.data} wrap={(content) => <HeaderArea>{content}</HeaderArea>} />
          {start.data.wordpressClosedNote && <WordPressClosedNote />}
          {showsWaiting && <WaitingBar count={start.data.waiting} />}
          <Outlet context={start.data} />
          <Slot name="footer" start={start.data} wrap={(content) => <FooterArea>{content}</FooterArea>} />
          {showsTabBar && <TabBar start={start.data} onMenu={() => setIsMenuOpen(true)} />}
        </Main>
        <ScrollRestoration />
        <MenuSearchDialog start={start.data} isOpen={isSearching} onClose={() => setIsSearching(false)} />
      </Frame>
    </OpenSearchProvider>
  );
};
