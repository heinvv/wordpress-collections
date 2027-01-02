import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { request } from '../api';
import type { ThemeSettings } from '../design/themes';
import type { SignInSettings } from '../sign-in/signInConfig';

interface AdminConfig {
  screen?: 'permissions' | 'setup' | 'appearance' | 'sign-in' | 'guide';
  adminUrl?: string;
  appUrl?: string;
  urls?: { permissions: string; setup: string; appearance: string; signIn: string; users: string; guide?: string };
  guide?: GuideProgress;
}

export interface GuideProgress {
  step: number;
  finished: boolean;
}

export type WhereRoleWorks = 'collections' | 'both' | 'none';

export interface GuideRole {
  name: string;
  label: string;
  people: number;
  worksIn: WhereRoleWorks;
  byDefault: WhereRoleWorks;
}

export interface GuideCollection {
  name: string;
  label: string;
  enabled: boolean;
  entries: number | null;
}

export interface GuideState extends GuideProgress {
  roles: GuideRole[];
  dataManager: { label: string; people: number } | null;
  collections: GuideCollection[];
  path: string;
  home: string;
  canChangeRoles: boolean;
}

export const adminConfig = window.collectionsDashboard as typeof window.collectionsDashboard & AdminConfig;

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

export type Place = 'main' | 'aside' | 'seo';

export type SetupWidth = '' | 'full' | 'half' | 'third';

export interface SetupField {
  id: string;
  label: string;
  custom: string;
  name: string;
  source: string;
  type: string;
  readOnly: boolean;
  inForm: boolean;
  inList: boolean;
  listable: boolean;
  place: Place;
  width: SetupWidth;
  section: string;
  fixed: boolean;
  group: string;
  where: string;
  subFields?: InnerField[];
  layouts?: InnerLayout[];
}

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

export interface SampleRow {
  id: number;
  title: string;
  edited: string;
  values: Record<string, string>;
}

export interface SetupCollection extends SetupItem {
  seo: boolean | null;
  seoPlugin: string | null;
  fields: SetupField[];
  entries: { id: number; title: string }[];
  sample?: SampleRow[];
}

export interface AdminRole {
  name: string;
  label: string;
  people: number;
  access: boolean;
  dashboard: 'open' | 'closed';
  fixed: boolean;
  custom: boolean;
  byDefault?: WhereRoleWorks;
  granted: string[];
  everything: boolean;
}

export interface PermissionGroup {
  label: string;
  capabilities: { name: string; label: string }[];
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
  guideUrl?: string;
  permissions: PermissionGroup[];
}

export interface RoleDetail {
  name: string;
  label: string;
  custom: boolean;
  people: number;
  isDataManager: boolean;
  everything: boolean;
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

export interface Brand {
  logo: number;
  logoDark: number;
  name: string;
}

export type SlotToFillWithoutCode = 'sidebar.top' | 'sidebar.bottom' | 'header' | 'footer' | 'collection.top' | 'entry.top' | 'review.top';

export interface SlotContent {
  madeBy: { name: string; line: string; url: string; logo: number };
  html: Partial<Record<SlotToFillWithoutCode, string>>;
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
  site: { name: string; icon: string | null };
  templates: SavedTemplate[];
  slotContent: SlotContent;
  slotContentLogo: string | null;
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

export const useSetupEntry = (name: string, id: number | null) =>
  useQuery({
    queryKey: ['admin', 'setup', name, 'entry', id],
    queryFn: () => request<{ id: number; fields: string[] }>('GET', `/admin/setup/${encodeURIComponent(name)}/entries/${id}`),
    enabled: id !== null,
  });

export const useSetupEntrySearch = (name: string, search: string) =>
  useQuery({
    queryKey: ['admin', 'setup', name, 'entries', search],
    queryFn: () => request<{ id: number; title: string }[]>('GET', `/admin/setup/${encodeURIComponent(name)}/entries?search=${encodeURIComponent(search)}`),
    enabled: search.trim() !== '',
  });

export const usePermissions = () => useQuery({ queryKey: ['admin', 'permissions'], queryFn: () => request<PermissionsOverview>('GET', '/admin/permissions') });

export const useGuide = () => useQuery({ queryKey: ['admin', 'guide'], queryFn: () => request<GuideState>('GET', '/admin/guide') });

export const useRole = (name: string) => useQuery({ queryKey: ['admin', 'role', name], queryFn: () => request<RoleDetail>('GET', `/admin/roles/${name}`) });

export const useAppearance = () => useQuery({ queryKey: ['admin', 'appearance'], queryFn: () => request<AppearanceState>('GET', '/admin/appearance') });

export const useAdminChange = <Input, Result extends Told = Told>(send: (input: Input) => Promise<Result>) => {
  const client = useQueryClient();
  return useMutation({ mutationFn: send, onSuccess: () => client.invalidateQueries({ queryKey: ['admin'] }) });
};

export const adminRequest = request;
