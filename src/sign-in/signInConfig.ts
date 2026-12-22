import type { FontChoice } from '../design/themes';

/** How the sign-in page looks on top of the theme; Appearance::clean_login() in PHP. */
export interface SignInSettings {
  enabled: boolean;
  layout: 'centred' | 'split';
  background: 'theme' | 'color' | 'image';
  backgroundColor: string;
  image: number;
  heading: string;
  text: string;
  headingSize: 22 | 28 | 36 | 44;
  /** '' for the theme's font. */
  font: FontChoice | '';
  css: string;
}

export const headingSizes: SignInSettings['headingSize'][] = [22, 28, 36, 44];

/** What includes/SignInPage.php gives the page. */
export interface SignInPageData {
  action: string;
  field: string;
  redirectTo: string;
  login: string;
  failed: boolean;
  lostPasswordUrl: string;
  site: { name: string; url: string; icon: string | null; iconDark: string | null };
  settings: Omit<SignInSettings, 'css'>;
  image: string | null;
  preview: boolean;
}

declare global {
  interface Window {
    collectionsDashboardSignIn?: SignInPageData;
  }
}
