import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { useMessages } from '../components/Messages';
import type { Field, ItemDetail } from '../types';
import { type EntryForm, isSame } from './useEntryForm';

const boxOf = (fieldId: string) => [...document.querySelectorAll<HTMLElement>('[data-field-id]')].find((box) => box.dataset.fieldId === fieldId);

const isMotionReduced = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

export const useChanges = (detail: ItemDetail, form: EntryForm, fields: Field[]) => {
  const { tell } = useMessages();
  const [currentId, setCurrentId] = useState<string | null>(null);
  const [idsShownWhileFiltered, setIdsShownWhileFiltered] = useState<string[] | null>(null);

  const website = detail.website ?? {};
  const changed = fields.filter((field) => field.id in website && !isSame(form.values[field.id], website[field.id]));
  const currentIndex = changed.findIndex((field) => field.id === currentId);
  const isFiltered = idsShownWhileFiltered !== null && Object.keys(website).length > 0;

  const step = (direction: 1 | -1) => {
    const next = currentIndex === -1 ? (direction === 1 ? 0 : changed.length - 1) : (currentIndex + direction + changed.length) % changed.length;
    const { id } = changed[next];
    setCurrentId(id);
    boxOf(id)?.scrollIntoView({ block: 'center', behavior: isMotionReduced() ? 'auto' : 'smooth' });
  };

  const goBack = (field: Field) => {
    form.replace(field.id, website[field.id]);
    window.requestAnimationFrame(() => boxOf(field.id)?.focus({ preventScroll: true }));
    tell(sprintf(/* translators: %s: a field */ __('%s is as on the website again. Save to keep it that way.', 'collections-dashboard'), field.label));
  };

  return {
    count: changed.length,
    position: currentIndex + 1,
    current: changed[currentIndex],
    step,
    isFiltered,
    setFiltered: (isOn: boolean) => setIdsShownWhileFiltered(isOn ? changed.map((field) => field.id) : null),
    isShown: (field: Field) => !isFiltered || idsShownWhileFiltered.includes(field.id) || field.id in form.problems,
    propsFor: (field: Field, isReadOnly: boolean) =>
      changed.includes(field)
        ? { website: { value: website[field.id], onUse: isReadOnly ? undefined : () => goBack(field) }, isCurrentChange: field.id === currentId }
        : {},
  };
};

export type Changes = ReturnType<typeof useChanges>;
