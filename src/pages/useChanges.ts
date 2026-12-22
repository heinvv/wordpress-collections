import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { useMessages } from '../components/Messages';
import type { Field, ItemDetail } from '../types';
import { type EntryForm, isSame } from './useEntryForm';

const boxOf = (fieldId: string) => [...document.querySelectorAll<HTMLElement>('[data-field-id]')].find((box) => box.dataset.fieldId === fieldId);

const isMotionReduced = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

/**
 * Compares the form with the website: which saved changes there are, which one the person is
 * looking at, and going back to the value of the website for one field.
 *
 * @param fields The fields on the page, in the order they are shown.
 */
export const useChanges = (detail: ItemDetail, form: EntryForm, fields: Field[]) => {
  const { tell } = useMessages();
  const [currentId, setCurrentId] = useState<string | null>(null);
  /** The fields that stay on the page, or null for all of them. Fixed when chosen, so no field goes away while someone types in it. */
  const [onlyIds, setOnlyIds] = useState<string[] | null>(null);

  const website = detail.website ?? {};
  const changed = fields.filter((field) => field.id in website && !isSame(form.values[field.id], website[field.id]));
  const currentIndex = changed.findIndex((field) => field.id === currentId);
  const isFiltered = onlyIds !== null && Object.keys(website).length > 0;

  const step = (direction: 1 | -1) => {
    const next = currentIndex === -1 ? (direction === 1 ? 0 : changed.length - 1) : (currentIndex + direction + changed.length) % changed.length;
    const { id } = changed[next];
    setCurrentId(id);
    boxOf(id)?.scrollIntoView({ block: 'center', behavior: isMotionReduced() ? 'auto' : 'smooth' });
  };

  const goBack = (field: Field) => {
    form.replace(field.id, website[field.id]);
    // The button that was clicked goes away with the bar, so the field itself takes the focus.
    window.requestAnimationFrame(() => boxOf(field.id)?.focus({ preventScroll: true }));
    tell(sprintf(/* translators: %s: a field */ __('%s is as on the website again. Save to keep it that way.', 'collections-dashboard'), field.label));
  };

  return {
    count: changed.length,
    /** 1 for the first change, 0 when the person is not looking at one. */
    position: currentIndex + 1,
    current: changed[currentIndex],
    step,
    isFiltered,
    setFiltered: (isOn: boolean) => setOnlyIds(isOn ? changed.map((field) => field.id) : null),
    isShown: (field: Field) => !isFiltered || onlyIds.includes(field.id) || field.id in form.problems,
    /** What a field needs to show its value on the website, when that differs. */
    propsFor: (field: Field, isReadOnly: boolean) =>
      changed.includes(field)
        ? { website: { value: website[field.id], onUse: isReadOnly ? undefined : () => goBack(field) }, isCurrentChange: field.id === currentId }
        : {},
  };
};

export type Changes = ReturnType<typeof useChanges>;
