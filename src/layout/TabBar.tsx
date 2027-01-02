import ImageIcon from '@mui/icons-material/ImageOutlined';
import MenuIcon from '@mui/icons-material/MenuOutlined';
import { __ } from '@wordpress/i18n';
import { CollectionIcon } from '../components/CollectionIcon';
import { useShownThemeSettings } from '../design/shownThemeSettings';
import type { StartData } from '../types';
import { TabButton, TabLink, Tabs } from './TabBar.styles';

const mostTabsBesideMenu = 4;

export const TabBar = ({ start, onMenu }: { start: StartData; onMenu: () => void }) => {
  const tabs = [
    ...start.collections.map((collection) => ({ name: collection.name, label: collection.label, icon: <CollectionIcon icon={collection.icon} />, to: `/content/${collection.name}` })),
    { name: 'media', label: __('Media', 'collections-dashboard'), icon: <ImageIcon />, to: '/media' },
  ].slice(0, mostTabsBesideMenu);
  const { sidebarColors } = useShownThemeSettings();

  return (
    <Tabs data-area="tab-bar" data-colours={sidebarColors} aria-label={__('Main', 'collections-dashboard')}>
      {tabs.map((tab) => (
        <TabLink key={tab.name} to={tab.to} data-nav-item={tab.name}>
          {tab.icon}
          <span>{tab.label}</span>
        </TabLink>
      ))}
      <TabButton type="button" onClick={onMenu} aria-haspopup="dialog">
        <MenuIcon />
        <span>{__('Menu', 'collections-dashboard')}</span>
      </TabButton>
    </Tabs>
  );
};
