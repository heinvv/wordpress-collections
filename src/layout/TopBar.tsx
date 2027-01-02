import ExpandIcon from '@mui/icons-material/ExpandMoreOutlined';
import ArticleIcon from '@mui/icons-material/InsertDriveFileOutlined';
import ImageIcon from '@mui/icons-material/ImageOutlined';
import LogoutIcon from '@mui/icons-material/LogoutOutlined';
import PaletteIcon from '@mui/icons-material/PaletteOutlined';
import PeopleIcon from '@mui/icons-material/PeopleOutlined';
import TuneIcon from '@mui/icons-material/TuneOutlined';
import IconButton from '@mui/material/IconButton';
import Menu from '@mui/material/Menu';
import Tooltip from '@mui/material/Tooltip';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useId, useState, type ReactNode } from 'react';
import { NavLink, useLocation } from 'react-router';
import { config } from '../api';
import { useShownThemeSettings } from '../design/shownThemeSettings';
import type { StartData } from '../types';
import { CollectionIcon } from '../components/CollectionIcon';
import { SearchButton } from './MenuSearch';
import { ColorModeMenu } from './ColorModeMenu';
import { NavName, SiteMark } from './Shell.styles';
import { collectionGroupsOf } from './collectionGroups';
import { Bar, BarGroupButton, BarLink, BarMenuItem, BarNav, BarPerson, BarSite } from './TopBar.styles';

interface MenuLink {
  name: string;
  label: string;
  icon: ReactNode;
  to?: string;
  href?: string;
  count?: number;
}

interface MenuGroup {
  name: string;
  label: string;
  links: MenuLink[];
}

const menuGroupsOf = (start: StartData): MenuGroup[] =>
  [
    ...collectionGroupsOf(start).map((group) => ({
      name: group.name,
      label: group.label,
      links: group.collections.map((collection) => ({ name: collection.name, label: collection.label, icon: <CollectionIcon icon={collection.icon} />, to: `/content/${collection.name}`, count: collection.count })),
    })),
    {
      name: 'singles',
      label: __('Single entries', 'collections-dashboard'),
      links: start.singles.map((single) => ({ name: single.name, label: single.label, icon: <ArticleIcon />, to: `/single/${single.name}` })),
    },
    { name: 'files', label: __('Files', 'collections-dashboard'), links: [{ name: 'media', label: __('Media', 'collections-dashboard'), icon: <ImageIcon />, to: '/media', count: start.mediaCount }] },
    {
      name: 'administrator',
      label: __('Administrator', 'collections-dashboard'),
      links: start.canAdminister
        ? [
            { name: 'permissions', label: __('Permissions', 'collections-dashboard'), icon: <PeopleIcon />, href: start.permissionsUrl },
            { name: 'setup', label: __('Setup', 'collections-dashboard'), icon: <TuneIcon />, href: start.setupUrl },
            { name: 'appearance', label: __('Appearance', 'collections-dashboard'), icon: <PaletteIcon />, href: start.appearanceUrl },
          ]
        : [],
    },
  ].filter((group) => group.links.length > 0);

const GroupInBar = ({ group }: { group: MenuGroup }) => {
  const location = useLocation();
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);
  const menuId = useId();
  const [onlyLink] = group.links;
  const { menuIcons } = useShownThemeSettings();

  if (group.links.length === 1 && onlyLink.to) {
    return (
      <BarLink to={onlyLink.to} data-nav-group={group.name} data-nav-item={onlyLink.name}>
        {onlyLink.label}
      </BarLink>
    );
  }

  const holdsThisPage = group.links.some((link) => link.to !== undefined && location.pathname.startsWith(link.to));
  const close = () => setAnchor(null);

  return (
    <>
      <BarGroupButton
        variant="text"
        data-nav-group={group.name}
        data-current={holdsThisPage ? 'true' : undefined}
        aria-haspopup="menu"
        aria-controls={anchor ? menuId : undefined}
        aria-expanded={anchor ? 'true' : undefined}
        endIcon={<ExpandIcon />}
        onClick={(event) => setAnchor(event.currentTarget)}
      >
        {group.label}
      </BarGroupButton>
      <Menu id={menuId} anchorEl={anchor} open={Boolean(anchor)} onClose={close} slotProps={{ list: { 'data-icons': menuIcons } as object }}>
        {group.links.map((link) =>
          link.to ? (
            <BarMenuItem key={link.name} component={NavLink} to={link.to} data-nav-item={link.name} onClick={close}>
              {link.icon}
              <NavName>{link.label}</NavName>
              {link.count !== undefined && (
                <Typography variant="code" color="textSecondary">
                  {link.count}
                </Typography>
              )}
            </BarMenuItem>
          ) : (
            <BarMenuItem key={link.name} component="a" href={link.href} data-nav-item={link.name}>
              {link.icon}
              <NavName>{link.label}</NavName>
            </BarMenuItem>
          ),
        )}
      </Menu>
    </>
  );
};

export const TopBar = ({ start }: { start: StartData }) => (
  <Bar data-area="top-bar" data-colours={useShownThemeSettings().sidebarColors}>
    <Tooltip title={__('Open the website', 'collections-dashboard')}>
      <BarSite href={start.siteUrl} target="_blank" rel="noreferrer" data-area="site">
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
        <Typography variant="h3" component="span">
          {start.siteName}
        </Typography>
      </BarSite>
    </Tooltip>
    <BarNav aria-label={__('Content', 'collections-dashboard')}>
      {menuGroupsOf(start).map((group) => (
        <GroupInBar key={group.name} group={group} />
      ))}
    </BarNav>
    {useShownThemeSettings().menuSearch === 'top' && <SearchButton narrow tooltipPlacement="bottom" />}
    <BarPerson data-area="person">
      <Typography variant="subtitle2" noWrap>
        {start.person.name}
      </Typography>
      <ColorModeMenu opensDownward />
      <Tooltip title={__('Sign out', 'collections-dashboard')}>
        <IconButton href={config.signOutUrl} aria-label={__('Sign out', 'collections-dashboard')}>
          <LogoutIcon fontSize="small" />
        </IconButton>
      </Tooltip>
    </BarPerson>
  </Bar>
);
