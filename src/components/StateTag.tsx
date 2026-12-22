import { _x } from '@wordpress/i18n';
import type { EntryState } from '../types';
import { Tag } from './StateTag.styles';

export const StateTag = ({ state, visible }: { state: EntryState; visible: boolean }) => {
  if (state !== 'unchanged') {
    return <Tag isWaiting>{state === 'new' ? _x('New', 'state of an entry', 'collections-dashboard') : _x('Edited', 'state of an entry', 'collections-dashboard')}</Tag>;
  }
  return visible ? null : <Tag isWaiting={false}>{_x('Hidden', 'state of an entry', 'collections-dashboard')}</Tag>;
};
