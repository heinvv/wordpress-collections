import type * as React from 'react';
import type * as ReactJSXRuntime from 'react/jsx-runtime';
import type * as ReactDOM from 'react-dom';
import { type ComponentType, useSyncExternalStore } from 'react';
import type { ControlProps } from './fields/controlTypes';
import type { EntryState, Field, References, SubField, Values } from './types';

type OneOrMore = string | string[];

export interface FieldMatch {
  collection?: OneOrMore;
  id?: OneOrMore;
  name?: OneOrMore;
  type?: OneOrMore;
  source?: OneOrMore;
}

export interface CustomControlProps extends ControlProps {
  Default: ComponentType<ControlProps>;
  collection: string | null;
  values: Values;
}

export interface ControlRegistration {
  match?: FieldMatch;
  control?: string;
  render: ComponentType<CustomControlProps>;
  priority?: number;
}

export interface FieldTypeRegistration {
  control?: ComponentType<ControlProps>;
  format?: (value: unknown, field: Field | SubField, references: References) => string;
}

export const slotNames = ['sidebar.top', 'sidebar.bottom', 'header', 'footer', 'entry.top', 'entry.aside', 'entry.actions', 'collection.top', 'review.top'] as const;
export type SlotName = (typeof slotNames)[number];

export interface SlotEntry {
  kind: 'entry' | 'single';
  id: string;
  title: string;
  state: EntryState;
  values: Values;
  isDirty: boolean;
}

export interface SlotProps {
  slot: SlotName;
  siteName: string;
  person: { name: string; email: string };
  canAdminister: boolean;
  collection?: string | null;
  entry?: SlotEntry;
}

export interface EventMap {
  saved: { kind: 'entry' | 'single'; id: string; collection: string | null; values: Values };
  created: { kind: 'entry'; id: string; collection: string; values: Values };
  published: { kind: 'entry' | 'single'; id: string; status: 'published' | 'sent' };
  discarded: { kind: 'entry' | 'single'; id: string };
  removed: { kind: 'entry'; id: string };
}
export type EventName = keyof EventMap;
export const eventNames: EventName[] = ['saved', 'created', 'published', 'discarded', 'removed'];

export interface CheckContext {
  kind: 'entry' | 'single';
  id: string;
  collection: string | null;
  isNew: boolean;
}

export type Check = (values: Values, context: CheckContext) => Record<string, string> | null | undefined | void;

export interface SlotRegistration {
  slot: SlotName;
  render: ComponentType<SlotProps>;
  priority?: number;
}

interface PublicApi {
  React: typeof React;
  ReactJSXRuntime: typeof ReactJSXRuntime;
  ReactDOM: typeof ReactDOM;
  registerFieldControl: (registration: ControlRegistration) => void;
  registerSlot: (slot: SlotName, render: ComponentType<SlotProps>, options?: { priority?: number }) => void;
  registerFieldType: (type: string, registration: FieldTypeRegistration) => void;
  registerCheck: (check: Check) => () => void;
  on: <E extends EventName>(event: E, handler: (detail: EventMap[E]) => void) => () => void;
  queue?: ControlRegistration[];
  typeQueue?: { type: string; registration: FieldTypeRegistration }[];
  slotQueue?: SlotRegistration[];
  eventQueue?: { event: EventName; handler: ((detail: never) => void) | null }[];
  checkQueue?: { check: Check | null }[];
}

declare global {
  interface Window {
    wpCollections?: Partial<PublicApi>;
  }
}

let registrations: ControlRegistration[] = [];
let slotRegistrations: SlotRegistration[] = [];
let fieldTypes: Record<string, FieldTypeRegistration> = {};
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
  const higherPriorityOrLater = (best: ControlRegistration | undefined, next: ControlRegistration) =>
    !best || (next.priority ?? 10) >= (best.priority ?? 10) ? next : best;
  return candidates.reduce<ControlRegistration | undefined>(higherPriorityOrLater, undefined);
};

export const registerSlot = (slot: SlotName, render: ComponentType<SlotProps>, options: { priority?: number } = {}): void => {
  if (!slotNames.includes(slot) || typeof render !== 'function') {
    console.warn(`wpCollections.registerSlot() needs one of ${slotNames.join(', ')} and a component.`, slot);
    return;
  }
  slotRegistrations = [...slotRegistrations, { slot, render, priority: options.priority }];
  listeners.forEach((listener) => listener());
};

export const registerFieldType = (type: string, registration: FieldTypeRegistration): void => {
  if (!type || typeof type !== 'string' || !registration || (typeof registration.control !== 'function' && typeof registration.format !== 'function')) {
    console.warn('wpCollections.registerFieldType() needs a type name and a control or a format function.', type, registration);
    return;
  }
  fieldTypes = { ...fieldTypes, [type]: { ...fieldTypes[type], ...registration } };
  listeners.forEach((listener) => listener());
};

export const registeredFieldType = (type: string): FieldTypeRegistration | undefined => fieldTypes[type];

let checks: Check[] = [];

export const registerCheck = (check: Check): (() => void) => {
  if (typeof check !== 'function') {
    console.warn('wpCollections.registerCheck() needs a function.', check);
    return () => undefined;
  }
  checks = [...checks, check];
  return () => {
    checks = checks.filter((item) => item !== check);
  };
};

export const runChecks = (values: Values, context: CheckContext): Record<string, string> => {
  const problems: Record<string, string> = {};
  for (const check of checks) {
    try {
      Object.entries(check(values, context) ?? {}).forEach(([field, message]) => {
        if (message && !problems[field]) {
          problems[field] = String(message);
        }
      });
    } catch (error) {
      console.error('A check registered with wpCollections.registerCheck() failed.', error);
    }
  }
  return problems;
};

const handlers: { [E in EventName]?: ((detail: EventMap[E]) => void)[] } = {};

export const on = <E extends EventName>(event: E, handler: (detail: EventMap[E]) => void): (() => void) => {
  if (!eventNames.includes(event) || typeof handler !== 'function') {
    console.warn(`wpCollections.on() needs one of ${eventNames.join(', ')} and a function.`, event);
    return () => undefined;
  }
  const list = (handlers[event] ?? []) as ((detail: EventMap[E]) => void)[];
  (handlers as Record<E, ((detail: EventMap[E]) => void)[]>)[event] = [...list, handler];
  return () => {
    (handlers as Record<E, ((detail: EventMap[E]) => void)[]>)[event] = ((handlers[event] ?? []) as ((detail: EventMap[E]) => void)[]).filter((item) => item !== handler);
  };
};

export const emit = <E extends EventName>(event: E, detail: EventMap[E]): void => {
  ((handlers[event] ?? []) as ((detail: EventMap[E]) => void)[]).forEach((handler) => {
    try {
      handler(detail);
    } catch (error) {
      console.error(`A handler for wpCollections.on( '${event}' ) failed.`, error);
    }
  });
};

const subscribe = (listener: () => void) => {
  listeners.add(listener);
  return () => listeners.delete(listener);
};

export const useRegisteredControls = (): ControlRegistration[] => useSyncExternalStore(subscribe, () => registrations);

export const useRegisteredFieldTypes = (): Record<string, FieldTypeRegistration> => useSyncExternalStore(subscribe, () => fieldTypes);

export const useRegisteredSlots = (): SlotRegistration[] => useSyncExternalStore(subscribe, () => slotRegistrations);

export const startPublicApi = (): void => {
  const existing = window.wpCollections ?? {};
  const queued = existing.queue ?? [];
  const queuedSlots = existing.slotQueue ?? [];
  const queuedTypes = existing.typeQueue ?? [];
  const queuedEvents = existing.eventQueue ?? [];
  const queuedChecks = existing.checkQueue ?? [];
  window.wpCollections = Object.assign(existing, {
    registerFieldControl,
    registerSlot,
    registerFieldType,
    registerCheck,
    on,
    queue: undefined,
    slotQueue: undefined,
    typeQueue: undefined,
    eventQueue: undefined,
    checkQueue: undefined,
  });
  queuedTypes.forEach((item) => registerFieldType(item.type, item.registration));
  queued.forEach(registerFieldControl);
  queuedSlots.forEach((item) => registerSlot(item.slot, item.render, { priority: item.priority }));
  queuedChecks.forEach((item) => registerCheck((values, context) => item.check?.(values, context)));
  queuedEvents.forEach((queuedEvent) =>
    on(queuedEvent.event, (detail) => queuedEvent.handler?.(detail as never)),
  );
};
