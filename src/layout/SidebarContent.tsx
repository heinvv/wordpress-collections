import ChevronIcon from '@mui/icons-material/ExpandMoreOutlined';
import ArticleIcon from '@mui/icons-material/InsertDriveFileOutlined';
import ImageIcon from '@mui/icons-material/ImageOutlined';
import LogoutIcon from '@mui/icons-material/LogoutOutlined';
import NarrowIcon from '@mui/icons-material/KeyboardDoubleArrowLeftOutlined';
import OpenIcon from '@mui/icons-material/OpenInNewOutlined';
import PaletteIcon from '@mui/icons-material/PaletteOutlined';
import PeopleIcon from '@mui/icons-material/PeopleOutlined';
import TuneIcon from '@mui/icons-material/TuneOutlined';
import WidenIcon from '@mui/icons-material/KeyboardDoubleArrowRightOutlined';
import IconButton from '@mui/material/IconButton';
import Tooltip from '@mui/material/Tooltip';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useEffect, useState, type ReactNode } from 'react';
import { CollectionIcon } from '../components/CollectionIcon';
import { collectionGroupsOf, type CollectionGroup } from './collectionGroups';
import { MenuTabs, tabIdOf, tabPanelIdOf } from './MenuTabs';
import { SearchButton } from './MenuSearch';
import { ColorModeMenu } from './ColorModeMenu';
import { useLocation } from 'react-router';
import { config } from '../api';
import { useShownThemeSettings } from '../design/shownThemeSettings';
import { SidebarBottomArea, SidebarTopArea, Slot } from './Slot';
import { useClosedGroups } from './useClosedGroups';
import { Version } from './Version';
import type { StartData } from '../types';
import { NavExternal, NavGroup, NavGroupToggle, NavItem, NavLabel, NavName, PersonRow, RailToggle, Sidebar, SiteLink, SiteMark, Stacked, GroupRail, TwoLevelFrame } from './Shell.styles';

interface ItemProps {
  name: string;
  to?: string;
  href?: string;
  icon: ReactNode;
  label: string;
  count?: number;
  narrow: boolean;
}

const Item = ({ name, to, href, icon, label, count, narrow }: ItemProps) => {
  const content = narrow ? (
    icon
  ) : (
    <>
      {icon}
      <NavName>{label}</NavName>
      {count !== undefined && (
        <Typography variant="code" color="textSecondary">
          {count}
        </Typography>
      )}
      {href && <OpenIcon fontSize="inherit" />}
    </>
  );
  const link = to ? (
    <NavItem to={to} data-nav-item={name}>
      {content}
    </NavItem>
  ) : (
    <NavExternal href={href} data-nav-item={name}>
      {content}
    </NavExternal>
  );
  return narrow ? (
    <Tooltip title={label} placement="right">
      {link}
    </Tooltip>
  ) : (
    link
  );
};

interface GroupProps {
  name: string;
  label: string;
  narrow: boolean;
  mayClose: boolean;
  isOpen: boolean;
  isTab: boolean;
  namesTheTab?: boolean;
  onToggle: () => void;
  children: ReactNode;
}

const Group = ({ name, label, narrow, mayClose, isOpen, isTab, namesTheTab = false, onToggle, children }: GroupProps) => {
  const itemsId = tabPanelIdOf(name);
  if (isTab) {
    return isOpen ? (
      <NavGroup data-nav-group={name} id={itemsId} role="tabpanel" aria-labelledby={tabIdOf(name)}>
        {namesTheTab && <NavLabel aria-hidden>{label}</NavLabel>}
        {children}
      </NavGroup>
    ) : null;
  }
  const heading = mayClose ? (
    <NavGroupToggle aria-expanded={isOpen} aria-controls={itemsId} onClick={onToggle}>
      <span>{label}</span>
      <ChevronIcon />
    </NavGroupToggle>
  ) : (
    <NavLabel>{label}</NavLabel>
  );
  return (
    <NavGroup data-nav-group={name}>
      {!narrow && heading}
      {isOpen && <NavGroup id={itemsId}>{children}</NavGroup>}
    </NavGroup>
  );
};

const isPageOf = (pathname: string, collection: string) => pathname === `/content/${collection}` || pathname.startsWith(`/content/${collection}/`);

interface RailWidth {
  isNarrow: boolean;
  toggle: () => void;
}

export const SidebarContent = ({ start, rail, hasTwoLevels = false }: { start: StartData; rail?: RailWidth; hasTwoLevels?: boolean }) => {
  const { menuIcons, menuGroups, menuSearch, sidebarColors } = useShownThemeSettings();
  const narrow = rail?.isNarrow ?? false;
  const closedGroups = useClosedGroups();
  const { pathname } = useLocation();
  const [chosenTab, setChosenTab] = useState<string | null>(null);
  useEffect(() => setChosenTab(null), [pathname]);
  const groupsOpenAndClose = menuGroups === 'collapsible' && !narrow;
  const groupsAreTabs = (menuGroups === 'tabs' || hasTwoLevels) && !narrow;
  const collectionGroups = collectionGroupsOf(start);
  const holdsPage = (collectionGroup: CollectionGroup) => collectionGroup.collections.some((collection) => isPageOf(pathname, collection.name));
  const menuTabs = [
    ...collectionGroups.map((collectionGroup) => ({ name: collectionGroup.name, label: collectionGroup.label, icon: <CollectionIcon icon={collectionGroup.name === 'collections' ? null : collectionGroup.collections[0].icon} />, holdsCurrentPage: holdsPage(collectionGroup) })),
    ...(start.singles.length > 0 ? [{ name: 'singles', label: __('Single entries', 'collections-dashboard'), icon: <ArticleIcon />, holdsCurrentPage: pathname.startsWith('/single/') }] : []),
    { name: 'files', label: __('Files', 'collections-dashboard'), icon: <ImageIcon />, holdsCurrentPage: pathname.startsWith('/media') },
    ...(start.canAdminister ? [{ name: 'administrator', label: __('Administrator', 'collections-dashboard'), icon: <TuneIcon />, holdsCurrentPage: false }] : []),
  ];
  const shownTab = menuTabs.find((tab) => tab.name === chosenTab)?.name ?? menuTabs.find((tab) => tab.holdsCurrentPage)?.name ?? menuTabs[0].name;
  const group = (name: string, holdsCurrentPage: boolean) => {
    const mayClose = groupsOpenAndClose && !holdsCurrentPage;
    const isOpen = groupsAreTabs ? name === shownTab : !mayClose || !closedGroups.isClosed(name);
    return { name, narrow, mayClose, isOpen, isTab: groupsAreTabs, namesTheTab: hasTwoLevels, onToggle: () => closedGroups.toggle(name) };
  };

  const sidebar = (
    <Sidebar aria-label={__('Content', 'collections-dashboard')} data-icons={rail ? 'shown' : menuIcons} data-narrow={narrow ? 'true' : undefined} data-colours={sidebarColors}>
      <Tooltip title={__('Open the website', 'collections-dashboard')} placement={narrow ? 'right' : 'bottom'}>
        <SiteLink href={start.siteUrl} target="_blank" rel="noreferrer" data-area="site">
          <SiteMark aria-hidden>
            {start.icon ? (
              <>
                <img src={start.icon} alt="" data-mode="light" />
                <img src={start.iconDark ?? start.icon} alt="" data-mode="dark" />
              </>
            ) : (
              start.siteName.charAt(0).toUpperCase()
            )}
          </SiteMark>
          {!narrow && (
            <>
              <Stacked>
                <Typography variant="h3" component="span">
                  {start.siteName}
                </Typography>
                <Typography variant="code" color="textSecondary">
                  {start.address}
                </Typography>
              </Stacked>
              <OpenIcon fontSize="inherit" />
            </>
          )}
        </SiteLink>
      </Tooltip>
      {menuSearch === 'top' && <SearchButton narrow={narrow} />}
      {!narrow && <Slot name="sidebar.top" start={start} wrap={(content) => <SidebarTopArea>{content}</SidebarTopArea>} />}

      {groupsAreTabs && !hasTwoLevels && <MenuTabs tabs={menuTabs} shown={shownTab} onShow={setChosenTab} />}
      {collectionGroups.map((collectionGroup) => (
        <Group key={collectionGroup.name} {...group(collectionGroup.name, holdsPage(collectionGroup))} label={collectionGroup.label}>
          {collectionGroup.collections.map((collection) => (
            <Item key={collection.name} name={collection.name} to={`/content/${collection.name}`} icon={<CollectionIcon icon={collection.icon} />} label={collection.label} count={collection.count} narrow={narrow} />
          ))}
        </Group>
      ))}

      {start.singles.length > 0 && (
        <Group {...group('singles', pathname.startsWith('/single/'))} label={__('Single entries', 'collections-dashboard')}>
          {start.singles.map((single) => (
            <Item key={single.name} name={single.name} to={`/single/${single.name}`} icon={<ArticleIcon />} label={single.label} narrow={narrow} />
          ))}
        </Group>
      )}

      <Group {...group('files', pathname.startsWith('/media'))} label={__('Files', 'collections-dashboard')}>
        <Item name="media" to="/media" icon={<ImageIcon />} label={__('Media', 'collections-dashboard')} count={start.mediaCount} narrow={narrow} />
      </Group>

      {start.canAdminister && (
        <Group {...group('administrator', false)} label={__('Administrator', 'collections-dashboard')}>
          <Item name="permissions" href={start.permissionsUrl} icon={<PeopleIcon />} label={__('Permissions', 'collections-dashboard')} narrow={narrow} />
          <Item name="setup" href={start.setupUrl} icon={<TuneIcon />} label={__('Setup', 'collections-dashboard')} narrow={narrow} />
          <Item name="appearance" href={start.appearanceUrl} icon={<PaletteIcon />} label={__('Appearance', 'collections-dashboard')} narrow={narrow} />
        </Group>
      )}

      {!narrow && <Slot name="sidebar.bottom" start={start} wrap={(content) => <SidebarBottomArea>{content}</SidebarBottomArea>} />}
      {rail && (
        <Tooltip title={narrow ? __('Widen the menu', 'collections-dashboard') : __('Narrow the menu', 'collections-dashboard')} placement="right">
          <RailToggle onClick={rail.toggle} aria-label={narrow ? __('Widen the menu', 'collections-dashboard') : __('Narrow the menu', 'collections-dashboard')}>
            {narrow ? <WidenIcon fontSize="small" /> : <NarrowIcon fontSize="small" />}
          </RailToggle>
        </Tooltip>
      )}
      <PersonRow data-area="person">
        {!narrow && (
          <Stacked>
            <Typography variant="subtitle2">{start.person.name}</Typography>
            <Typography variant="caption" color="textSecondary">
              {start.person.role || (start.canAdminister ? __('Administrator', 'collections-dashboard') : __('Data manager', 'collections-dashboard'))}
            </Typography>
          </Stacked>
        )}
        <ColorModeMenu />
        <Tooltip title={__('Sign out', 'collections-dashboard')}>
          <IconButton href={config.signOutUrl} aria-label={__('Sign out', 'collections-dashboard')}>
            <LogoutIcon fontSize="small" />
          </IconButton>
        </Tooltip>
      </PersonRow>
      {!narrow && <Version version={config.version} />}
    </Sidebar>
  );
  return hasTwoLevels ? (
    <TwoLevelFrame>
      <GroupRail data-area="group-rail" data-colours={sidebarColors}>
        <MenuTabs tabs={menuTabs} shown={shownTab} onShow={setChosenTab} inRail />
      </GroupRail>
      {sidebar}
    </TwoLevelFrame>
  ) : (
    sidebar
  );
};
