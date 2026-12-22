import type { SearchPreviewData } from '../types';

/** Roughly where Google cuts a title and a description off, as Yoast counts it. */
export const TITLE_LENGTH = 60;
export const DESCRIPTION_LENGTH = 155;

/**
 * Fills in the words of a Yoast template, such as %%title%% and %%sep%%. Words the app does
 * not know, such as %%primary_category%%, are left out, so the preview can be a little shorter
 * than the real result.
 */
export const fillTemplate = (template: string, words: Record<string, string>): string =>
  template
    .replace(/%%(\w+)%%/g, (_match, word: string) => words[word] ?? '')
    .replace(/\s+/g, ' ')
    .trim();

export interface SearchResult {
  title: string;
  description: string;
  url: string;
}

/** What a search result shows: the field's own text, else what Yoast's template makes of the entry. */
export const searchResult = (data: SearchPreviewData, values: { title: string; description: string; entryTitle: string; excerpt: string }): SearchResult => {
  const words = { ...data.words, title: values.entryTitle, excerpt: values.excerpt };
  return {
    title: fillTemplate(values.title || data.titleTemplate, words),
    description: fillTemplate(values.description || data.descriptionTemplate, words),
    url: data.url.replace(/^https?:\/\//, '').replace(/\/$/, '').replaceAll('/', ' › '),
  };
};
