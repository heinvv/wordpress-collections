import { __, _n, sprintf } from '@wordpress/i18n';
import { registeredFieldType } from './extensions';
import type { Field, References, SubField } from './types';

export const toInputDate = (value: string, storageFormat = 'Ymd'): string =>
  storageFormat === 'Ymd' && /^\d{8}$/.test(value) ? `${value.slice(0, 4)}-${value.slice(4, 6)}-${value.slice(6)}` : value;

export const fromInputDate = (value: string, storageFormat = 'Ymd'): string | null =>
  value === '' ? null : storageFormat === 'Ymd' ? value.replaceAll('-', '') : value;

const locale = document.documentElement.lang || undefined;

export const formatDate = (value: string, storageFormat?: string): string => {
  const date = new Date(`${toInputDate(value, storageFormat)}T00:00:00`);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString(locale, { day: 'numeric', month: 'short', year: 'numeric' });
};

export const formatMoment = (value: string): string => {
  const date = new Date(value);
  const minutes = Math.round((Date.now() - date.getTime()) / 60000);
  if (minutes < 1) {
    return __('Just now', 'collections-dashboard');
  }
  if (minutes < 60) {
    return sprintf(/* translators: %d: a number of minutes */ _n('%d min ago', '%d min ago', minutes, 'collections-dashboard'), minutes);
  }
  const time = date.toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' });
  if (date.toDateString() === new Date().toDateString()) {
    return sprintf(/* translators: %s: a time of day */ __('Today, %s', 'collections-dashboard'), time);
  }
  const isThisYear = date.getFullYear() === new Date().getFullYear();
  return date.toLocaleDateString(locale, { day: 'numeric', month: 'short', ...(isThisYear ? {} : { year: 'numeric' }) });
};

const minGroupedNumber = 10000;

const formatNumber = (value: string, decimals?: number): string => {
  const amount = Number(value);
  if (Number.isNaN(amount) || (decimals === undefined && Math.abs(amount) < minGroupedNumber)) {
    return value;
  }
  const places = decimals ?? value.split('.')[1]?.length ?? 0;
  return amount.toLocaleString(locale, {
    minimumFractionDigits: places,
    maximumFractionDigits: places,
    useGrouping: Math.abs(amount) >= minGroupedNumber,
  });
};

const asList = (value: unknown): (string | number)[] => (Array.isArray(value) ? value : [value as string | number]);

export const toPlainText = (html: string): string =>
  (new DOMParser().parseFromString(html.replace(/<\/(p|div|li|h\d)>|<br\s*\/?>/gi, '$& '), 'text/html').body.textContent ?? '')
    .replace(/\s+/g, ' ')
    .trim();

export const formatDetailed = (field: Field | SubField, value: unknown, references: References): string => {
  if (!Array.isArray(value) || (field.type !== 'repeater' && field.type !== 'flexible_content')) {
    return formatValue(field, value, references);
  }
  return (value as Record<string, unknown>[])
    .map((row) => {
      const layout = field.layouts?.find((candidate) => candidate.name === row.acf_fc_layout);
      const texts = (layout?.subFields ?? field.subFields ?? [])
        .filter((subField) => subField.type !== 'true_false' || row[subField.key])
        .map((subField) => formatDetailed(subField, row[subField.key], references).replaceAll('\n', ', '))
        .filter(Boolean);
      return `${layout ? `${layout.label}: ` : ''}${texts.join(', ')}`;
    })
    .join('\n');
};

export const formatItems = (field: Field | SubField, value: unknown, references: References): string[] | null => {
  if (registeredFieldType(field.type)?.format || value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0)) {
    return null;
  }
  switch (field.type) {
    case 'select':
    case 'checkbox':
      return asList(value).map((item) => field.choices?.find((choice) => choice.value === item)?.label ?? String(item));
    case 'terms':
    case 'taxonomy':
      return asList(value).map((id) => references.terms[id] ?? `#${id}`);
    case 'user':
      return asList(value).map((id) => references.users[id] ?? `#${id}`);
    case 'post_object':
    case 'relationship':
      return asList(value).map((id) => references.posts[id] ?? String(id));
    default:
      return null;
  }
};

export const formatValue = (field: Field | SubField, value: unknown, references: References): string => {
  if (field.type === 'true_false') {
    return value ? __('Yes', 'collections-dashboard') : __('No', 'collections-dashboard');
  }
  if (value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0)) {
    return '';
  }
  const registered = registeredFieldType(field.type)?.format;
  if (registered) {
    return registered(value, field, references);
  }
  switch (field.type) {
    case 'number':
    case 'range': {
      const space = field.isAffixAttached ? '' : ' ';
      return [field.prepend && field.prepend + space, formatNumber(String(value), field.decimals), field.append && space + field.append]
        .filter(Boolean)
        .join('');
    }
    case 'select':
    case 'radio':
    case 'button_group':
    case 'checkbox':
      return asList(value)
        .map((item) => field.choices?.find((choice) => choice.value === item)?.label ?? item)
        .join(', ');
    case 'date_picker':
      return formatDate(String(value), field.storageFormat || 'Ymd');
    case 'date_time_picker':
      return `${formatDate(String(value).slice(0, 10), 'Y-m-d')}, ${String(value).slice(11, 16)}`;
    case 'time_picker':
      return String(value).slice(0, 5);
    case 'terms':
    case 'taxonomy':
      return asList(value)
        .map((id) => references.terms[id] ?? `#${id}`)
        .join(', ');
    case 'user':
      return asList(value)
        .map((id) => references.users[id] ?? `#${id}`)
        .join(', ');
    case 'post_object':
    case 'relationship':
    case 'page_link':
      return asList(value)
        .map((id) => references.posts[id] ?? id)
        .join(', ');
    case 'image':
    case 'file':
      return references.media[String(value)]?.fileName ?? `#${value}`;
    case 'gallery':
      return sprintf(/* translators: %d: a number of photos */ _n('%d photo', '%d photos', asList(value).length, 'collections-dashboard'), asList(value).length);
    case 'repeater':
    case 'flexible_content':
      return sprintf(/* translators: %d: a number of rows */ _n('%d row', '%d rows', asList(value).length, 'collections-dashboard'), asList(value).length);
    case 'link':
      return (value as { title: string; url: string }).title || (value as { url: string }).url;
    case 'group':
      return (field.subFields ?? [])
        .map((subField) => formatValue(subField, (value as Record<string, unknown>)[subField.key], references))
        .filter(Boolean)
        .join(', ');
    case 'wysiwyg':
    case 'textarea':
      return toPlainText(String(value));
    case 'text':
      return /<[a-z][^>]*>/i.test(String(value)) ? toPlainText(String(value)) : String(value);
    default:
      return String(value);
  }
};

export const formatMonth = (value: string): string => {
  const date = new Date(`${value}-01T00:00:00`);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString(locale, { month: 'long', year: 'numeric' });
};
