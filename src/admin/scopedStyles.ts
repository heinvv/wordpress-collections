import createCache from '@emotion/cache';
import { prefixer, type Middleware } from 'stylis';

/** The class WordPress gives the body of the Collections pages in wp-admin (includes/AdminScreen.php). */
export const pageClass = 'wpcollections-admin-page';

/** Selectors that set the theme's variables, which must stay as they are. */
const isGlobal = (selector: string) => /^(:root|html|body|\[data-color-scheme)/.test(selector.trim());

/**
 * wp-admin styles every input with selectors such as input[type="text"], which beat MUI's single
 * class. Putting the page's class in front of MUI's selectors makes them win again, also in
 * dialogs and menus, which open at the end of the body.
 */
export const scopeToPage: Middleware = (element) => {
  if (element.type !== 'rule' || element.parent?.type === '@keyframes') {
    return;
  }
  element.props = (element.props as string[]).map((selector) => (isGlobal(selector) ? selector : `.${pageClass} ${selector}`));
};

export const adminStyleCache = createCache({ key: 'wpc-admin', stylisPlugins: [scopeToPage, prefixer] });
