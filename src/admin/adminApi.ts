import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { request } from '../api';
import type { ThemeSettings } from '../design/themes';
import type { SignInSettings } from '../sign-in/signInConfig';

/** What the wp-admin pages give the screens, next to the app's own settings (src/api.ts). */
interface AdminConfig {
  screen?: 'permissions' | 'setup' | 'appearance' | 'sign-in';
  adminUrl?: string;
  appUrl?: string;
  urls?: { permissions: string; setup: string; appearance: string; signIn: string; users: string };
}

export const adminConfig = window.collectionsDashboard as typeof window.collectionsDashboard & AdminConfig;

/** The answer to a change: what to tell the person. */
export interface Told {
  message: string;
  kind: 'success' | 'warning';
}

export interface SetupItem {
  name: string;
  label: string;
  enabled: boolean;
  single: boolean;
}

export interface SetupOverview {
  path: string;
  url: string;
  home: string;
  items: SetupItem[];
}

/** The form, the side column, or a tab of its own such as SEO, whose fields stay there. */
export type Place = 'main' | 'aside' | 'seo';

export interface SetupField {
  id: string;
  label: string;
  /** The label for data managers, or '' for the field's own. */
  custom: string;
  name: string;
  source: string;
  type: string;
  readOnly: boolean;
  inForm: boolean;
  inList: boolean;
  listable: boolean;
  place: Place;
  /** The title: always in the form. */
  fixed: boolean;
  /** The field group it comes from, such as an ACF field group, or ''. */
  group: string;
  /** Which entries that field group is for, such as "Page is Home", or '' for all. */
  where: string;
  /** The fields inside a group or repeater. */
  subFields?: InnerField[];
  /** The layouts of flexible content. */
  layouts?: InnerLayout[];
}

/** A field inside another, with only what the Setup screen draws. */
export interface InnerField {
  label: string;
  type: string;
  subFields?: InnerField[];
  layouts?: InnerLayout[];
}

export interface InnerLayout {
  label: string;
  subFields: InnerField[];
}

export interface SetupCollection extends SetupItem {
  /** Whether entries have an SEO tab; null when it cannot be offered, as without an SEO plugin. */
  seo: boolean | null;
  /** The SEO plugin whose fields are on the tab, such as Rank Math. */
  seoPlugin: string | null;
  fields: SetupField[];
  /** Entries to show the form of; none for a page of settings. */
  entries: { id: number; title: string }[];
}

export interface AdminRole {
  name: string;
  label: string;
  people: number;
  access: boolean;
  dashboard: 'open' | 'closed';
  /** Administrators and data managers: always as they are. */
  fixed: boolean;
  custom: boolean;
}

export interface Person {
  id: number;
  name: string;
  email: string;
  editUrl: string;
}

export interface Candidate {
  id: number;
  name: string;
  login: string;
}

export interface PermissionsOverview {
  url: string;
  address: string;
  roles: AdminRole[];
  people: Person[];
  candidates: Candidate[];
  canChangeRoles: boolean;
  canCreateUsers: boolean;
}

export interface RoleDetail {
  name: string;
  label: string;
  custom: boolean;
  people: number;
  groups: { label: string; capabilities: { name: string; label: string; granted: boolean }[] }[];
}

export interface Preset {
  name: ThemeSettings['preset'];
  label: string;
  description: string;
  corners: ThemeSettings['corners'];
  density: ThemeSettings['density'];
  font: ThemeSettings['font'];
  style: ThemeSettings['style'];
  headings: ThemeSettings['headings'];
}

/** The logo and name at the top of the app's sidebar; logos are attachment ids, 0 for none. */
export interface Brand {
  logo: number;
  logoDark: number;
  name: string;
}

export interface SavedTemplate {
  id: string;
  name: string;
  theme: ThemeSettings;
  css: string;
}

export interface AppearanceState {
  theme: ThemeSettings;
  css: string;
  brand: Brand;
  brandImages: { logo: string | null; logoDark: string | null };
  /** What the sidebar shows without a brand. */
  site: { name: string; icon: string | null };
  templates: SavedTemplate[];
  login: SignInSettings;
  loginImage: string | null;
  signInPreviewUrl: string;
  canEditCss: boolean;
  changedByCode: boolean;
  defaults: ThemeSettings;
  presets: Preset[];
  previewUrl: string;
}

export const useSetup = () => useQuery({ queryKey: ['admin', 'setup'], queryFn: () => request<SetupOverview>('GET', '/admin/setup') });

export const useSetupCollection = (name: string) =>
  useQuery({ queryKey: ['admin', 'setup', name], queryFn: () => request<SetupCollection>('GET', `/admin/setup/${encodeURIComponent(name)}`), enabled: name !== '' });

/** The ids of the fields one entry gets: field groups can apply to some entries only, such as one page. */
export const useSetupEntry = (name: string, id: number | null) =>
  useQuery({
    queryKey: ['admin', 'setup', name, 'entry', id],
    queryFn: () => request<{ id: number; fields: string[] }>('GET', `/admin/setup/${encodeURIComponent(name)}/entries/${id}`),
    enabled: id !== null,
  });

export const usePermissions = () => useQuery({ queryKey: ['admin', 'permissions'], queryFn: () => request<PermissionsOverview>('GET', '/admin/permissions') });

export const useRole = (name: string) => useQuery({ queryKey: ['admin', 'role', name], queryFn: () => request<RoleDetail>('GET', `/admin/roles/${name}`) });

export const useAppearance = () => useQuery({ queryKey: ['admin', 'appearance'], queryFn: () => request<AppearanceState>('GET', '/admin/appearance') });

/** A change on one of the screens; afterwards everything the screens show is read again. */
export const useAdminChange = <Input, Result extends Told = Told>(send: (input: Input) => Promise<Result>) => {
  const client = useQueryClient();
  return useMutation({ mutationFn: send, onSuccess: () => client.invalidateQueries({ queryKey: ['admin'] }) });
};

export const adminRequest = request;
