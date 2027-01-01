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
import type { ReactNode } from 'react';
import { CollectionIcon } from '../components/CollectionIcon';
import { ColorModeMenu } from './ColorModeMenu';
import { config } from '../api';
import { useShownThemeSettings } from '../design/shownThemeSettings';
import { SidebarBottomArea, SidebarTopArea, Slot } from './Slot';
import { Version } from './Version';
import type { StartData } from '../types';
import { NavExternal, NavGroup, NavItem, NavLabel, NavName, PersonRow, RailToggle, Sidebar, SiteLink, SiteMark, Stacked } from './Shell.styles';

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

interface RailWidth {
  isNarrow: boolean;
  toggle: () => void;
}

export const SidebarContent = ({ start, rail }: { start: StartData; rail?: RailWidth }) => {
  const { menuIcons } = useShownThemeSettings();
  const narrow = rail?.isNarrow ?? false;
  const groupLabel = (label: string) => !narrow && <NavLabel>{label}</NavLabel>;

  return (
    <Sidebar aria-label={__('Content', 'collections-dashboard')} data-icons={rail ? 'shown' : menuIcons} data-narrow={narrow ? 'true' : undefined}>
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
      {!narrow && <Slot name="sidebar.top" start={start} wrap={(content) => <SidebarTopArea>{content}</SidebarTopArea>} />}

      <NavGroup data-nav-group="collections">
        {groupLabel(__('Collections', 'collections-dashboard'))}
        {start.collections.map((collection) => (
          <Item key={collection.name} name={collection.name} to={`/content/${collection.name}`} icon={<CollectionIcon icon={collection.icon} />} label={collection.label} count={collection.count} narrow={narrow} />
        ))}
      </NavGroup>

      {start.singles.length > 0 && (
        <NavGroup data-nav-group="singles">
          {groupLabel(__('Single entries', 'collections-dashboard'))}
          {start.singles.map((single) => (
            <Item key={single.name} name={single.name} to={`/single/${single.name}`} icon={<ArticleIcon />} label={single.label} narrow={narrow} />
          ))}
        </NavGroup>
      )}

      <NavGroup data-nav-group="files">
        {groupLabel(__('Files', 'collections-dashboard'))}
        <Item name="media" to="/media" icon={<ImageIcon />} label={__('Media', 'collections-dashboard')} count={start.mediaCount} narrow={narrow} />
      </NavGroup>

      {start.canAdminister && (
        <NavGroup data-nav-group="administrator">
          {groupLabel(__('Administrator', 'collections-dashboard'))}
          <Item name="permissions" href={start.permissionsUrl} icon={<PeopleIcon />} label={__('Permissions', 'collections-dashboard')} narrow={narrow} />
          <Item name="setup" href={start.setupUrl} icon={<TuneIcon />} label={__('Setup', 'collections-dashboard')} narrow={narrow} />
          <Item name="appearance" href={start.appearanceUrl} icon={<PaletteIcon />} label={__('Appearance', 'collections-dashboard')} narrow={narrow} />
        </NavGroup>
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
};
