import { __, sprintf } from '@wordpress/i18n';
import type { Place, SetupField } from './adminApi';

const PLACES: Place[] = ['main', 'aside', 'seo'];

/** Whether a field may go from one place to the other: between the form and the side column, not onto or off a tab. */
const canCross = (from: Place, to: Place) => from === to || (from !== 'seo' && to !== 'seo');

/** The fields as the screen shows them: the form's first, then the side column's, then those of tabs, each in order. */
export const arrange = (fields: SetupField[]): SetupField[] => PLACES.flatMap((place) => fields.filter((field) => field.place === place));

/**
 * One step up or down. A step past the end of the form goes into the side column, and back:
 * the field keeps its spot in the list and changes column.
 */
export const moveField = (fields: SetupField[], id: string, direction: 'up' | 'down', hasAside: boolean): SetupField[] => {
  const list = arrange(fields);
  const at = list.findIndex((field) => field.id === id);
  const field = list[at];
  if (!field) {
    return list;
  }
  const neighbour = list[direction === 'up' ? at - 1 : at + 1];
  if (field.place === 'seo' && neighbour?.place !== 'seo') {
    return list;
  }
  if (hasAside && (!neighbour || neighbour.place !== field.place)) {
    const crossesOver = direction === 'up' ? field.place === 'aside' : field.place === 'main';
    return crossesOver ? arrange(list.map((each) => (each.id === id ? { ...each, place: direction === 'up' ? 'main' : 'aside' } : each))) : list;
  }
  if (!neighbour) {
    return list;
  }
  const next = [...list];
  next[at] = neighbour;
  next[direction === 'up' ? at - 1 : at + 1] = field;
  return next;
};

/** Puts a dragged field before or after another one, in that one's column, or first in a column. */
export const dropField = (fields: SetupField[], id: string, target: { id: string; after: boolean } | { place: Place }): SetupField[] => {
  const list = arrange(fields);
  const field = list.find((each) => each.id === id);
  if (!field || ('id' in target && target.id === id)) {
    return list;
  }
  const targetPlace = 'place' in target ? target.place : list.find((each) => each.id === target.id)?.place;
  if (!targetPlace || !canCross(field.place, targetPlace)) {
    return list;
  }
  const rest = list.filter((each) => each.id !== id);
  if ('place' in target) {
    const moved = { ...field, place: target.place };
    const first = rest.findIndex((each) => each.place === target.place);
    const at = first === -1 ? (target.place === 'main' ? 0 : rest.length) : first;
    return arrange([...rest.slice(0, at), moved, ...rest.slice(at)]);
  }
  const at = rest.findIndex((each) => each.id === target.id);
  if (at === -1) {
    return list;
  }
  const moved = { ...field, place: rest[at].place };
  const index = target.after ? at + 1 : at;
  return arrange([...rest.slice(0, index), moved, ...rest.slice(index)]);
};

/** Where a field is now, for people who cannot see the table: "Side column, 2 of 3". */
export const positionOf = (fields: SetupField[], id: string, names: Record<Place, string>): string => {
  const field = fields.find((each) => each.id === id);
  if (!field) {
    return '';
  }
  const column = fields.filter((each) => each.place === field.place);
  /* translators: Where a field is after a move. 1: the field, 2: Form or Side column, 3: its position, 4: the number of fields there. */
  return sprintf(__('%1$s: %2$s, %3$d of %4$d', 'collections-dashboard'), field.label, names[field.place], column.indexOf(field) + 1, column.length);
};
