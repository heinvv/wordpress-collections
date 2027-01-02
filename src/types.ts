export type FieldId = string;

export interface Choice {
  value: string;
  label: string;
}

export interface ConditionRule {
  field: string;
  operator: string;
  value: string;
}

export interface SubField {
  key: string;
  name: string;
  label: string;
  type: string;
  instructions: string;
  required: boolean;
  supported: boolean;
  multiple: boolean;
  conditions: ConditionRule[][];
  width?: 'auto' | 'full' | 'half' | 'third';
  control?: string;
  choices?: Choice[];
  allowCustom?: boolean;
  allowNothing?: boolean;
  min?: number | string;
  max?: number | string;
  step?: number | string;
  prepend?: string;
  append?: string;
  isAffixAttached?: boolean;
  decimals?: number;
  placeholder?: string;
  default_value?: unknown;
  storageFormat?: string;
  mimeTypes?: string;
  limits?: MediaLimits;
  subFields?: SubField[];
  layouts?: Layout[];
  buttonLabel?: string;
  isOrdered?: boolean;
  excluded?: number[];
}

export type WordFormat = '%%word%%' | '%word%' | '#word';

export interface SearchPreviewData {
  descriptionField: string;
  wordFormat?: WordFormat;
  titleTemplate: string;
  descriptionTemplate: string;
  words: Record<string, string>;
  url: string;
}

export interface Layout {
  name: string;
  label: string;
  subFields: SubField[];
}

export interface Field extends SubField {
  id: FieldId;
  source: 'wordpress' | 'taxonomy' | 'acf' | 'meta' | (string & {});
  group: string;
  section: string;
  inForm: boolean;
  inList: boolean;
  placement?: 'main' | 'aside';
  tab?: string;
  preview?: SearchPreviewData;
  listable: boolean;
  sortable: boolean;
  notice?: string;
}

export type Values = Record<string, unknown>;

export interface MediaLimits {
  minWidth?: number;
  minHeight?: number;
  maxWidth?: number;
  maxHeight?: number;
  minSize?: number;
  maxSize?: number;
}

export interface MediaFolder {
  id: number;
  name: string;
  parent: number;
  depth: number;
}

export interface MediaFile {
  id: number;
  title: string;
  caption?: string;
  description?: string;
  date?: string | null;
  bytes?: number;
  uploadedTo?: { id: number; title: string; collection: string } | null;
  uploadedBy?: string | null;
  mime?: string;
  fileName: string;
  alt: string;
  isImage: boolean;
  hasOriginal?: boolean;
  url: string;
  thumbnail: string | null;
  large: string | null;
  width: number;
  height: number;
  size: string;
}

export interface References {
  media: Record<string, MediaFile | null>;
  posts: Record<string, string>;
  terms: Record<string, string>;
  users: Record<string, string>;
}

export type EntryState = 'unchanged' | 'edited' | 'new';

export interface EntrySummary {
  id: number;
  collection: string;
  title: string;
  slug: string;
  visible: boolean;
  status?: string;
  state: EntryState;
  modified: string;
  link: string | null;
  image: string | null;
  values: Values;
}

export interface EntryList {
  entries: EntrySummary[];
  references: References;
  total: number;
  page: number;
  pages: number;
  perPage: number;
}

export interface HistoryLine {
  time: string;
  person: string;
  action: 'created' | 'saved' | 'published' | 'sent' | 'discarded';
  labels: string[];
}

export type ItemKind = 'entry' | 'single';

export interface MediaUse {
  kind: ItemKind;
  id: number | string;
  title: string;
  collection: string | null;
  waiting?: boolean;
}

export interface ItemDetail {
  kind: ItemKind;
  id: number | string;
  collection: string | null;
  title: string;
  slug: string;
  visible: boolean;
  status?: string;
  state: EntryState;
  modified: string | null;
  link: string | null;
  fields: Field[];
  values: Values;
  website?: Values;
  changed: FieldId[];
  references: References;
  history: HistoryLine[];
  can?: ItemPermissions;
  readOnly?: string | null;
  preview?: string | null;
}

export interface ItemPermissions {
  read: boolean;
  edit: boolean;
  publish: boolean;
  remove: boolean;
}

export interface CollectionSummary {
  name: string;
  label: string;
  singular: string;
  enabled: boolean;
  count: number;
  icon?: string;
  canCreate?: boolean;
  canPublish?: boolean;
}

export interface SingleSummary {
  name: string;
  label: string;
  enabled: boolean;
}

export interface MenuGroupSetting {
  label: string;
  collections: string[];
}

export interface StartData {
  siteName: string;
  siteUrl: string;
  icon: string | null;
  iconDark?: string | null;
  address: string;
  person: { name: string; email: string; role?: string };
  canAdminister: boolean;
  permissionsUrl: string;
  setupUrl: string;
  appearanceUrl: string;
  hasAcf: boolean;
  collections: CollectionSummary[];
  menu?: MenuGroupSetting[];
  singles: SingleSummary[];
  mediaCount: number;
  waiting: number;
  uploadLimit: number;
  canUpload?: boolean;
  wordpressClosedNote?: boolean;
}

export interface CollectionSchema {
  name: string;
  fields: Field[];
  columns: Field[];
  filters: { id: FieldId; label: string; choices: Choice[] }[];
  hasImages: boolean;
}

export interface WaitingItem {
  kind: ItemKind;
  id: string;
  collection: string | null;
  title: string;
  state: EntryState;
  person: string;
  time: string;
  fields: Field[];
  before: Values;
  after: Values;
  references: References;
}

export interface PublishResult {
  kind: ItemKind;
  id: string;
  status: 'published' | 'sent' | 'conflict' | 'failed' | 'unchanged';
  message?: string;
}

export interface ReferenceChoice {
  id: number;
  label: string;
  hint: string;
}

