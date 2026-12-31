import * as React from 'react';
import * as ReactJSXRuntime from 'react/jsx-runtime';
import * as ReactDOM from 'react-dom';

window.wpCollections = Object.assign(window.wpCollections ?? {}, { React, ReactJSXRuntime, ReactDOM });
