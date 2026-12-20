import * as React from 'react';
import { type ComponentType, useSyncExternalStore } from 'react';
import type { ControlProps } from './fields/controlTypes';
import type { Field, SubField, Values } from './types';

/**
 * The public JavaScript API of the app, on `window.wpCollections`.
 *
 * Add-ons register controls from a normal script that WordPress prints on the app page
 * (enqueue it on the `wpcollections_enqueue_scripts` action). Such scripts run before the
 * app, so the page sets up a small queue first (see templates/app.php); the app takes over
 * that queue here. Controls registered later still show up: the form re-renders.
 */

type OneOrMore = string | string[];

export interface FieldMatch {
  collection?: OneOrMore;
  id?: OneOrMore;
  name?: OneOrMore;
  type?: OneOrMore;
  source?: OneOrMore;
}

export interface CustomControlProps extends ControlProps {
  /** The control the app would show; render it to keep the default and add to it. */
  Default: ComponentType<ControlProps>;
  /** The collection of the entry, or null on an options page. */
  collection: string | null;
  /** Every value of the entry, by field id, as it is in the form now. */
  values: Values;
}

export interface ControlRegistration {
  /** Pick fields by what they are. Every key given must match. */
  match?: FieldMatch;
  /** Or: the name a field asks for with `control` (set in PHP with wpcollections_customize_field). */
  control?: string;
  render: ComponentType<CustomControlProps>;
  /** Higher wins when several registrations fit one field. Defaults to 10. */
  priority?: number;
}

export const slotNames = ['sidebar.top', 'sidebar.bottom', 'header', 'footer'] as const;
export type SlotName = (typeof slotNames)[number];

export interface SlotProps {
  slot: SlotName;
  siteName: string;
  person: { name: string; email: string };
  canAdminister: boolean;
}

export interface SlotRegistration {
  slot: SlotName;
  render: ComponentType<SlotProps>;
  /** Lower comes first. Defaults to 10; HTML added in PHP has its own priorities. */
  priority?: number;
}

interface PublicApi {
  React: typeof React;
  registerFieldControl: (registration: ControlRegistration) => void;
  registerSlot: (slot: SlotName, render: ComponentType<SlotProps>, options?: { priority?: number }) => void;
  queue?: ControlRegistration[];
  slotQueue?: SlotRegistration[];
}

declare global {
  interface Window {
    wpCollections?: Partial<PublicApi>;
  }
}

let registrations: ControlRegistration[] = [];
let slotRegistrations: SlotRegistration[] = [];
const listeners = new Set<() => void>();

const isValid = (registration: ControlRegistration): boolean => {
  const ok = Boolean(registration && typeof registration.render === 'function' && (registration.match || registration.control));
  if (!ok) {
    console.warn('wpCollections.registerFieldControl() needs a render component and a match or a control name.', registration);
  }
  return ok;
};

export const registerFieldControl = (registration: ControlRegistration): void => {
  if (!isValid(registration)) {
    return;
  }
  registrations = [...registrations, registration];
  listeners.forEach((listener) => listener());
};

const fits = (wanted: OneOrMore | undefined, actual: string | null | undefined): boolean => {
  if (wanted === undefined) {
    return true;
  }
  return (Array.isArray(wanted) ? wanted : [wanted]).some((option) =>
    option.includes('*') ? new RegExp(`^${option.split('*').map((part) => part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('.*')}$`).test(actual ?? '') : option === actual,
  );
};

export const findControl = (list: ControlRegistration[], field: Field | SubField, collection: string | null): ControlRegistration | undefined => {
  const candidates = list.filter((registration) => {
    if (registration.control) {
      return registration.control === field.control;
    }
    const match = registration.match ?? {};
    return (
      fits(match.collection, collection) &&
      fits(match.id, 'id' in field ? field.id : field.key) &&
      fits(match.name, field.name) &&
      fits(match.type, field.type) &&
      fits(match.source, 'source' in field ? field.source : undefined)
    );
  });
  // Stable: among equal priorities the last registration wins, so a site can override an add-on.
  return candidates.reduce<ControlRegistration | undefined>((best, next) => (!best || (next.priority ?? 10) >= (best.priority ?? 10) ? next : best), undefined);
};

export const registerSlot = (slot: SlotName, render: ComponentType<SlotProps>, options: { priority?: number } = {}): void => {
  if (!slotNames.includes(slot) || typeof render !== 'function') {
    console.warn(`wpCollections.registerSlot() needs one of ${slotNames.join(', ')} and a component.`, slot);
    return;
  }
  slotRegistrations = [...slotRegistrations, { slot, render, priority: options.priority }];
  listeners.forEach((listener) => listener());
};

const subscribe = (listener: () => void) => {
  listeners.add(listener);
  return () => listeners.delete(listener);
};

export const useRegisteredControls = (): ControlRegistration[] => useSyncExternalStore(subscribe, () => registrations);

export const useRegisteredSlots = (): SlotRegistration[] => useSyncExternalStore(subscribe, () => slotRegistrations);

/** Takes over the queue the page set up, and makes the API live. */
export const startPublicApi = (): void => {
  const existing = window.wpCollections ?? {};
  const queued = existing.queue ?? [];
  const queuedSlots = existing.slotQueue ?? [];
  window.wpCollections = Object.assign(existing, { React, registerFieldControl, registerSlot, queue: undefined, slotQueue: undefined });
  queued.forEach(registerFieldControl);
  queuedSlots.forEach((item) => registerSlot(item.slot, item.render, { priority: item.priority }));
};
