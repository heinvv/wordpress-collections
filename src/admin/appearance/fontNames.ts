import { __ } from '@wordpress/i18n';

/** The fonts a template can use, by their name in the theme. */
export const fontNames = {
  geist: 'Geist',
  system: __('System', 'collections-dashboard'),
  humanist: __('Humanist', 'collections-dashboard'),
  serif: __('Serif', 'collections-dashboard'),
  typewriter: __('Typewriter', 'collections-dashboard'),
  roboto: 'Roboto',
} as const;
