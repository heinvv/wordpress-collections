import type { EntryState } from '../types';
import { Tag } from './StateTag.styles';

export const StateTag = ({ state, visible }: { state: EntryState; visible: boolean }) => {
  if (state !== 'unchanged') {
    return <Tag isWaiting>{state === 'new' ? 'New' : 'Edited'}</Tag>;
  }
  return visible ? null : <Tag isWaiting={false}>Hidden</Tag>;
};
