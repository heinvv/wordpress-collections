import ArticleIcon from '@mui/icons-material/InsertDriveFileOutlined';
import FolderIcon from '@mui/icons-material/FolderOutlined';
import ImageIcon from '@mui/icons-material/ImageOutlined';
import LogoutIcon from '@mui/icons-material/LogoutOutlined';
import OpenIcon from '@mui/icons-material/OpenInNewOutlined';
import PaletteIcon from '@mui/icons-material/PaletteOutlined';
import PeopleIcon from '@mui/icons-material/PeopleOutlined';
import TuneIcon from '@mui/icons-material/TuneOutlined';
import IconButton from '@mui/material/IconButton';
import Tooltip from '@mui/material/Tooltip';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { ColorModeMenu } from './ColorModeMenu';
import { config } from '../api';
import { SidebarBottomArea, SidebarTopArea, Slot } from './Slot';
import { Version } from './Version';
import type { StartData } from '../types';
import { NavExternal, NavGroup, NavItem, NavLabel, NavName, PersonRow, Sidebar, SiteLink, SiteMark, Stacked } from './Shell.styles';

interface ItemProps {
  to: string;
  icon: ReactNode;
  label: string;
  count?: number;
}

const Item = ({ to, icon, label, count }: ItemProps) => (
  <NavItem to={to}>
    {icon}
    <NavName>{label}</NavName>
    {count !== undefined && (
      <Typography variant="code" color="textSecondary">
        {count}
      </Typography>
    )}
  </NavItem>
);

export const SidebarContent = ({ start }: { start: StartData }) => (
  <Sidebar aria-label={__('Content', 'collections-dashboard')}>
    <Tooltip title={__('Open the website', 'collections-dashboard')}>
      <SiteLink href={start.siteUrl} target="_blank" rel="noreferrer">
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
        <Stacked>
          <Typography variant="h3" component="span">
            {start.siteName}
          </Typography>
          <Typography variant="code" color="textSecondary">
            {start.address}
          </Typography>
        </Stacked>
        <OpenIcon fontSize="inherit" />
      </SiteLink>
    </Tooltip>
    <Slot name="sidebar.top" start={start} wrap={(content) => <SidebarTopArea>{content}</SidebarTopArea>} />

    <NavGroup>
      <NavLabel>{__('Collections', 'collections-dashboard')}</NavLabel>
      {start.collections.map((collection) => (
        <Item key={collection.name} to={`/content/${collection.name}`} icon={<FolderIcon />} label={collection.label} count={collection.count} />
      ))}
    </NavGroup>

    {start.singles.length > 0 && (
      <NavGroup>
        <NavLabel>{__('Single entries', 'collections-dashboard')}</NavLabel>
        {start.singles.map((single) => (
          <Item key={single.name} to={`/single/${single.name}`} icon={<ArticleIcon />} label={single.label} />
        ))}
      </NavGroup>
    )}

    <NavGroup>
      <NavLabel>{__('Files', 'collections-dashboard')}</NavLabel>
      <Item to="/media" icon={<ImageIcon />} label={__('Media', 'collections-dashboard')} count={start.mediaCount} />
    </NavGroup>

    {start.canAdminister && (
      <NavGroup>
        <NavLabel>{__('Administrator', 'collections-dashboard')}</NavLabel>
        <NavExternal href={start.permissionsUrl}>
          <PeopleIcon />
          <NavName>{__('Permissions', 'collections-dashboard')}</NavName>
          <OpenIcon fontSize="inherit" />
        </NavExternal>
        <NavExternal href={start.setupUrl}>
          <TuneIcon />
          <NavName>{__('Setup', 'collections-dashboard')}</NavName>
          <OpenIcon fontSize="inherit" />
        </NavExternal>
        <NavExternal href={start.appearanceUrl}>
          <PaletteIcon />
          <NavName>{__('Appearance', 'collections-dashboard')}</NavName>
          <OpenIcon fontSize="inherit" />
        </NavExternal>
      </NavGroup>
    )}

    <Slot name="sidebar.bottom" start={start} wrap={(content) => <SidebarBottomArea>{content}</SidebarBottomArea>} />
    <PersonRow>
      <Stacked>
        <Typography variant="subtitle2">{start.person.name}</Typography>
        <Typography variant="caption" color="textSecondary">
          {start.person.role || (start.canAdminister ? __('Administrator', 'collections-dashboard') : __('Data manager', 'collections-dashboard'))}
        </Typography>
      </Stacked>
      <ColorModeMenu />
      <Tooltip title={__('Sign out', 'collections-dashboard')}>
        <IconButton href={config.signOutUrl} aria-label={__('Sign out', 'collections-dashboard')}>
          <LogoutIcon fontSize="small" />
        </IconButton>
      </Tooltip>
    </PersonRow>
    <Version version={config.version} />
  </Sidebar>
);
