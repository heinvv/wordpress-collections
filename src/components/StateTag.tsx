import { _x } from '@wordpress/i18n';
import type { EntryState } from '../types';
import { Tag } from './StateTag.styles';

/** status is the WordPress status: a scheduled or private entry is visible, but not to everyone yet. */
export const StateTag = ({ state, visible, status }: { state: EntryState; visible: boolean; status?: string }) => {
  if (state !== 'unchanged') {
    return <Tag isWaiting>{state === 'new' ? _x('New', 'state of an entry', 'collections-dashboard') : _x('Edited', 'state of an entry', 'collections-dashboard')}</Tag>;
  }
  if (status === 'future') {
    return <Tag isWaiting={false}>{_x('Scheduled', 'state of an entry', 'collections-dashboard')}</Tag>;
  }
  if (status === 'private') {
    return <Tag isWaiting={false}>{_x('Private', 'state of an entry', 'collections-dashboard')}</Tag>;
  }
  return visible ? null : <Tag isWaiting={false}>{_x('Hidden', 'state of an entry', 'collections-dashboard')}</Tag>;
};
