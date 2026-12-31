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
  /** Set with wpcollections_customize_field(): how wide the field is in the form. */
  width?: 'auto' | 'full' | 'half' | 'third';
  /** Set with wpcollections_customize_field(): a built-in type to show it as, or a registered control. */
  control?: string;
  choices?: Choice[];
  allowCustom?: boolean;
  allowNothing?: boolean;
  min?: number | string;
  max?: number | string;
  step?: number | string;
  prepend?: string;
  append?: string;
  /** Numbers: no space between the number and prepend or append, as in "$9.95". */
  isAffixAttached?: boolean;
  /** Numbers: always show this many decimals, as a shop does with its prices. */
  decimals?: number;
  placeholder?: string;
  default_value?: unknown;
  storageFormat?: string;
  mimeTypes?: string;
  /** Image and file fields: what a file must be, as set in ACF. */
  limits?: MediaLimits;
  subFields?: SubField[];
  layouts?: Layout[];
  buttonLabel?: string;
  /** Repeaters: false when the order of the rows is not kept, so rows cannot be moved. */
  isOrdered?: boolean;
  /** Entry fields: entries that cannot be chosen, such as the entry itself as its own parent. */
  excluded?: number[];
}

/** How an SEO plugin writes the words of its templates: Yoast %%title%%, Rank Math %title%, AIOSEO #post_title. */
export type WordFormat = '%%word%%' | '%word%' | '#word';

export interface SearchPreviewData {
  /** The field with the meta description; the preview is on the field with the SEO title. */
  descriptionField: string;
  wordFormat?: WordFormat;
  /** The SEO plugin's templates for the collection, with words such as %%title%% and %%sep%%. */
  titleTemplate: string;
  descriptionTemplate: string;
  /** What the words of a template stand for, apart from those of the entry itself. */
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
  /** Set with wpcollections_customize_field(): the form itself, or the column beside it. */
  placement?: 'main' | 'aside';
  /** A tab of the form of its own, such as seo. Fields without one are on the first tab. */
  tab?: string;
  /** The SEO title: what a search result is made of when fields are empty. */
  preview?: SearchPreviewData;
  listable: boolean;
  sortable: boolean;
  notice?: string;
}

export type Values = Record<string, unknown>;

/** Widths and heights in pixels, sizes in bytes. Limits that are not set are left out. */
export interface MediaLimits {
  minWidth?: number;
  minHeight?: number;
  maxWidth?: number;
  maxHeight?: number;
  minSize?: number;
  maxSize?: number;
}

/** A folder of a media folder plugin, such as FileBird. */
export interface MediaFolder {
  id: number;
  name: string;
  parent: number;
  /** How deep inside other folders it is: 0 at the top. */
  depth: number;
}

export interface MediaFile {
  id: number;
  title: string;
  caption?: string;
  description?: string;
  /** When it was uploaded, ISO 8601. */
  date?: string | null;
  bytes?: number;
  /** The entry it was uploaded from, as WordPress shows "Uploaded to". */
  uploadedTo?: { id: number; title: string; collection: string } | null;
  /** Who uploaded it. */
  uploadedBy?: string | null;
  /** Such as image/jpeg or application/pdf. */
  mime?: string;
  fileName: string;
  alt: string;
  isImage: boolean;
  /** An edited image keeps its original, which can be brought back. */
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
  /** The WordPress status, such as publish, future or private. */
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
  /** In a change that is saved but not yet published. */
  waiting?: boolean;
}

export interface ItemDetail {
  kind: ItemKind;
  id: number | string;
  collection: string | null;
  title: string;
  slug: string;
  visible: boolean;
  /** The WordPress status, such as publish, future or private. */
  status?: string;
  state: EntryState;
  modified: string | null;
  link: string | null;
  fields: Field[];
  values: Values;
  /** The value on the website of each field with a waiting change. */
  website?: Values;
  changed: FieldId[];
  references: References;
  history: HistoryLine[];
  /** What this person may do here, following their WordPress role. A new entry leaves it out. */
  can?: ItemPermissions;
  /** Why this person can only look at the entry, or null when they may change it. */
  readOnly?: string | null;
}

export interface ItemPermissions {
  read: boolean;
  edit: boolean;
  /** Without it, publishing sends a new entry for review, as in WordPress. */
  publish: boolean;
  remove: boolean;
}

export interface CollectionSummary {
  name: string;
  label: string;
  singular: string;
  enabled: boolean;
  count: number;
  canCreate?: boolean;
  /** False when this person's new entries wait for review. */
  canPublish?: boolean;
}

export interface SingleSummary {
  name: string;
  label: string;
  enabled: boolean;
}

export interface StartData {
  siteName: string;
  siteUrl: string;
  icon: string | null;
  /** The logo for dark mode; the same as icon when there is no other. */
  iconDark?: string | null;
  address: string;
  /** role: the name of the person's WordPress role, such as Editor. */
  person: { name: string; email: string; role?: string };
  canAdminister: boolean;
  permissionsUrl: string;
  setupUrl: string;
  appearanceUrl: string;
  hasAcf: boolean;
  collections: CollectionSummary[];
  singles: SingleSummary[];
  mediaCount: number;
  waiting: number;
  uploadLimit: number;
  canUpload?: boolean;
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
  /** sent: the person may not publish, so a new entry now waits for review. */
  status: 'published' | 'sent' | 'conflict' | 'failed' | 'unchanged';
  message?: string;
}

export interface ReferenceChoice {
  id: number;
  label: string;
  hint: string;
}

