import { afterEach, describe, expect, it, vi } from 'vitest';
import { emit, on, registerCheck, runChecks, startPublicApi } from './extensions';

const context = { kind: 'entry' as const, id: '5', collection: 'event', isNew: false };
const stops: (() => void)[] = [];

afterEach(() => {
  stops.splice(0).forEach((stop) => stop());
  vi.restoreAllMocks();
});

describe('events', () => {
  it('calls handlers with what happened, until they stop listening', () => {
    const handler = vi.fn();
    const stop = on('published', handler);
    emit('published', { kind: 'entry', id: '5', status: 'published' });
    stop();
    emit('published', { kind: 'entry', id: '6', status: 'published' });

    expect(handler).toHaveBeenCalledTimes(1);
    expect(handler).toHaveBeenCalledWith({ kind: 'entry', id: '5', status: 'published' });
  });

  it('keeps going when a handler fails', () => {
    vi.spyOn(console, 'error').mockImplementation(() => undefined);
    const after = vi.fn();
    stops.push(
      on('saved', () => {
        throw new Error('Broken add-on');
      }),
      on('saved', after),
    );
    emit('saved', { kind: 'entry', id: '5', collection: 'event', values: {} });
    expect(after).toHaveBeenCalled();
  });

  it('refuses an unknown event', () => {
    vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    // @ts-expect-error: not an event.
    on('exploded', vi.fn());
    expect(console.warn).toHaveBeenCalled();
  });
});

describe('checks', () => {
  it('collects the first message for each field', () => {
    stops.push(
      registerCheck((values) => (String(values['acf:end']) < String(values['acf:start']) ? { 'acf:end': 'Ends before it starts.' } : undefined)),
      registerCheck(() => ({ 'acf:end': 'Second message.', 'acf:room': 'Pick a room.' })),
    );
    expect(runChecks({ 'acf:start': '2027-01-02', 'acf:end': '2027-01-01' }, context)).toEqual({ 'acf:end': 'Ends before it starts.', 'acf:room': 'Pick a room.' });
  });

  it('gets the entry it checks', () => {
    const check = vi.fn();
    stops.push(registerCheck(check));
    runChecks({ 'core:post_title': 'Concert' }, context);
    expect(check).toHaveBeenCalledWith({ 'core:post_title': 'Concert' }, context);
  });

  it('skips a check that fails', () => {
    vi.spyOn(console, 'error').mockImplementation(() => undefined);
    stops.push(
      registerCheck(() => {
        throw new Error('Broken add-on');
      }),
    );
    expect(runChecks({}, context)).toEqual({});
  });
});

describe('the queue from the page', () => {
  it('takes over handlers and checks registered before the app started', () => {
    const handler = vi.fn();
    const stopped = vi.fn();
    const check = vi.fn(() => ({ 'acf:venue': 'Needed.' }));
    const stoppedItem = { event: 'discarded' as const, handler: stopped };
    window.wpCollections = { eventQueue: [{ event: 'discarded', handler }, stoppedItem], checkQueue: [{ check }] };
    const stopListening = () => {
      stoppedItem.handler = null as never;
    };
    stopListening();

    startPublicApi();
    emit('discarded', { kind: 'entry', id: '5' });

    expect(handler).toHaveBeenCalledWith({ kind: 'entry', id: '5' });
    expect(stopped).not.toHaveBeenCalled();
    expect(runChecks({}, context)).toEqual({ 'acf:venue': 'Needed.' });
    expect(typeof window.wpCollections.on).toBe('function');
    check.mockReturnValue(undefined as never);
  });
});
