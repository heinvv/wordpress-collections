/**
 * React, for the app and for add-ons: built as build/react.js, a normal script that runs before
 * both. The app's own modules get React from here too (see scripts/shared-react.ts), so there
 * is always one copy, and a component of an add-on works inside the app.
 */
import * as React from 'react';
import * as ReactJSXRuntime from 'react/jsx-runtime';
import * as ReactDOM from 'react-dom';

window.wpCollections = Object.assign(window.wpCollections ?? {}, { React, ReactJSXRuntime, ReactDOM });
