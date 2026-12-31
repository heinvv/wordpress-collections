import { act, renderHook } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import {
  findControl,
  registerCheck,
  registeredFieldType,
  registerFieldControl,
  registerFieldType,
  registerSlot,
  startPublicApi,
  useRegisteredControls,
  useRegisteredFieldTypes,
  useRegisteredSlots,
  type ControlRegistration,
} from './extensions';
import { makeField, makeSubField } from './fields/fixtures';

const Shown = () => null;
const Other = () => null;
const control = (overrides: Partial<ControlRegistration>): ControlRegistration => ({ render: Shown, ...overrides });

const venue = makeField({ type: 'text', name: 'venue', id: 'acf:venue', source: 'acf' });

describe('findControl', () => {
  it('picks a registration only when every part of its match fits', () => {
    const forEvents = control({ match: { collection: 'event', name: 'venue' } });
    const forVenues = control({ match: { collection: 'venue', name: 'venue' } });
    expect(findControl([forEvents, forVenues], venue, 'event')).toBe(forEvents);
    expect(findControl([forVenues], venue, 'event')).toBeUndefined();
  });

  it('matches names with a wildcard, and any of several options', () => {
    const wildcard = control({ match: { name: 'ven*' } });
    const options = control({ match: { type: ['number', 'text'] } });
    expect(findControl([wildcard], venue, null)).toBe(wildcard);
    expect(findControl([wildcard], makeField({ type: 'text', name: 'event' }), null)).toBeUndefined();
    expect(findControl([options], venue, null)).toBe(options);
  });

  it('treats dots in a wildcard as plain dots', () => {
    const dotted = control({ match: { id: 'acf:a.*' } });
    expect(findControl([dotted], makeField({ type: 'text', id: 'acf:a.b' }), null)).toBe(dotted);
    expect(findControl([dotted], makeField({ type: 'text', id: 'acf:axb' }), null)).toBeUndefined();
  });

  it('matches a sub-field by its key, and never by a source it does not have', () => {
    const room = makeSubField({ type: 'text', key: 'field_room', name: 'room' });
    expect(findControl([control({ match: { id: 'field_room' } })], room, null)).toBeDefined();
    expect(findControl([control({ match: { source: 'acf' } })], room, null)).toBeUndefined();
  });

  it('picks the control a field asks for by name', () => {
    const map = control({ control: 'map' });
    expect(findControl([map], makeField({ type: 'text', control: 'map' }), null)).toBe(map);
    expect(findControl([map], venue, null)).toBeUndefined();
  });

  it('lets a higher priority win, and the last one among equals', () => {
    const early = control({ match: {} });
    const late = control({ match: {}, render: Other });
    const strong = control({ match: {}, priority: 20 });
    expect(findControl([early, late], venue, null)).toBe(late);
    expect(findControl([strong, early, late], venue, null)).toBe(strong);
  });
});

describe('registering', () => {
  it('refuses a control without a component or a way to match', () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    const { result } = renderHook(() => useRegisteredControls());
    const before = result.current;
    // @ts-expect-error a registration without render
    registerFieldControl({ match: { name: 'venue' } });
    registerFieldControl({ render: Shown });
    expect(result.current).toBe(before);
    expect(warn).toHaveBeenCalledTimes(2);
  });

  it('shows new controls to the form right away', () => {
    const { result } = renderHook(() => useRegisteredControls());
    const registration = control({ match: { name: 'live' } });
    act(() => registerFieldControl(registration));
    expect(result.current).toContain(registration);
  });

  it('adds slots, and refuses an unknown slot', () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    const { result } = renderHook(() => useRegisteredSlots());
    act(() => registerSlot('footer', Shown, { priority: 5 }));
    // @ts-expect-error a slot that does not exist
    act(() => registerSlot('nowhere', Shown));
    expect(result.current).toEqual([{ slot: 'footer', render: Shown, priority: 5 }]);
    expect(warn).toHaveBeenCalledOnce();
  });

  it('merges registrations for the same field type', () => {
    const format = () => 'formatted';
    const { result } = renderHook(() => useRegisteredFieldTypes());
    act(() => registerFieldType('colour', { format }));
    act(() => registerFieldType('colour', { control: Shown }));
    expect(registeredFieldType('colour')).toEqual({ format, control: Shown });
    expect(result.current.colour).toEqual({ format, control: Shown });
  });

  it('refuses a field type without a name, a control or a format', () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    registerFieldType('', { format: () => '' });
    registerFieldType('empty', {});
    expect(registeredFieldType('empty')).toBeUndefined();
    expect(warn).toHaveBeenCalledTimes(2);
  });

  it('refuses a check that is not a function', () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    // @ts-expect-error a check that is not a function
    const stop = registerCheck('required');
    expect(stop()).toBeUndefined();
    expect(warn).toHaveBeenCalledOnce();
  });
});

describe('startPublicApi', () => {
  it('registers the controls, slots and field types the page queued before the app started', () => {
    const queuedControl = control({ match: { name: 'queued' } });
    const format = () => 'queued';
    window.wpCollections = {
      queue: [queuedControl],
      slotQueue: [{ slot: 'header', render: Other, priority: 3 }],
      typeQueue: [{ type: 'queued_type', registration: { format } }],
    };
    startPublicApi();

    expect(renderHook(() => useRegisteredControls()).result.current).toContain(queuedControl);
    expect(renderHook(() => useRegisteredSlots()).result.current).toContainEqual({ slot: 'header', render: Other, priority: 3 });
    expect(registeredFieldType('queued_type')).toEqual({ format });
    expect(window.wpCollections.queue).toBeUndefined();
    expect(window.wpCollections.registerFieldControl).toBe(registerFieldControl);
  });

  it('starts without a queue', () => {
    window.wpCollections = undefined;
    startPublicApi();
    expect(window.wpCollections).toMatchObject({ registerSlot, registerFieldType, registerCheck });
  });
});
