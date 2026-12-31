import * as React from 'react';
import * as ReactDOM from 'react-dom';
import * as ReactJSXRuntime from 'react/jsx-runtime';
import { describe, expect, it, vi } from 'vitest';

const shared = () => window.wpCollections ?? {};

const loadReactScript = async () => {
  vi.resetModules();
  await import('./react');
};

describe('react.js', () => {
  it('hands add-ons the app’s one copy of React, next to what the page already set up', async () => {
    const queue: NonNullable<typeof window.wpCollections>['queue'] = [];
    window.wpCollections = { queue };
    await loadReactScript();
    expect(shared().queue).toBe(queue);
    expect(Object.keys(shared())).toEqual(expect.arrayContaining(['React', 'ReactJSXRuntime', 'ReactDOM']));
  });

  it('sets it up when the page set up nothing', async () => {
    window.wpCollections = undefined;
    await loadReactScript();
    expect(shared().React?.version).toBe(React.version);
    expect(Object.keys(shared().ReactJSXRuntime ?? {})).toEqual(Object.keys(ReactJSXRuntime));
    expect(Object.keys(shared().ReactDOM ?? {})).toEqual(Object.keys(ReactDOM));
  });
});
