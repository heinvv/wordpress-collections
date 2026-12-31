import createCache from '@emotion/cache';
import { prefixer, type Middleware } from 'stylis';

export const pageClass = 'wpcollections-admin-page';

const setsThemeVariables = (selector: string) => /^(:root|html|body|\[data-color-scheme)/.test(selector.trim());

export const scopeToPage: Middleware = (element) => {
  if (element.type !== 'rule' || element.parent?.type === '@keyframes') {
    return;
  }
  element.props = (element.props as string[]).map((selector) => (setsThemeVariables(selector) ? selector : `.${pageClass} ${selector}`));
};

export const adminStyleCache = createCache({ key: 'wpc-admin', stylisPlugins: [scopeToPage, prefixer] });
