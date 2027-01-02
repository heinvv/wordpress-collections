import type { KeyboardEvent, ReactNode } from 'react';
import { __ } from '@wordpress/i18n';
import { NavTab, NavTabs, RailTab, RailTabs } from './Shell.styles';

export interface MenuTab {
  name: string;
  label: string;
  icon?: ReactNode;
}

export const tabIdOf = (name: string) => `wpc-menu-tab-${name}`;
export const tabPanelIdOf = (name: string) => `wpc-menu-group-${name}`;

const stepOfKey: Record<string, number> = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };

export const MenuTabs = ({ tabs, shown, onShow, inRail = false }: { tabs: MenuTab[]; shown: string; onShow: (name: string) => void; inRail?: boolean }) => {
  const focusTab = (name: string) => {
    onShow(name);
    document.getElementById(tabIdOf(name))?.focus();
  };
  const moveWithKeys = (event: KeyboardEvent) => {
    const index = tabs.findIndex((tab) => tab.name === shown);
    const lastIndex = tabs.length - 1;
    const step = stepOfKey[event.key];
    const target = step !== undefined ? (index + step + tabs.length) % tabs.length : event.key === 'Home' ? 0 : event.key === 'End' ? lastIndex : null;
    if (target !== null) {
      event.preventDefault();
      focusTab(tabs[target].name);
    }
  };
  const List = inRail ? RailTabs : NavTabs;
  const Tab = inRail ? RailTab : NavTab;
  return (
    <List role="tablist" aria-label={__('Menu groups', 'collections-dashboard')} aria-orientation={inRail ? 'vertical' : 'horizontal'} onKeyDown={moveWithKeys}>
      {tabs.map((tab) => {
        const isShown = tab.name === shown;
        return (
          <Tab key={tab.name} id={tabIdOf(tab.name)} role="tab" aria-selected={isShown} aria-controls={tabPanelIdOf(tab.name)} tabIndex={isShown ? 0 : -1} onClick={() => onShow(tab.name)}>
            {inRail && tab.icon}
            <span>{tab.label}</span>
          </Tab>
        );
      })}
    </List>
  );
};
