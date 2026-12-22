import type { SearchPreviewData, WordFormat } from '../types';

/** Roughly where Google cuts a title and a description off, as Yoast counts it. */
export const TITLE_LENGTH = 60;
export const DESCRIPTION_LENGTH = 155;

/** The words of a template, by the way the SEO plugin writes them. Rank Math's can take arguments: %customfield(name)%. */
const WORDS: Record<WordFormat, RegExp> = {
  '%%word%%': /%%(\w+)%%/g,
  '%word%': /%(\w+)(?:\([^)%]*\))?%/g,
  '#word': /#(\w+)/g,
};

/**
 * Fills in the words of an SEO plugin's template, such as %%title%% and %%sep%% for Yoast.
 * Words the app does not know, such as %%primary_category%%, are left out, so the preview can be
 * a little shorter than the real result. AIOSEO's #words stay when unknown: a title can say "#1".
 */
export const fillTemplate = (template: string, words: Record<string, string>, format: WordFormat = '%%word%%'): string =>
  template
    .replace(WORDS[format], (match, word: string) => words[word] ?? (format === '#word' ? match : ''))
    .replace(/\s+/g, ' ')
    .trim();

export interface SearchResult {
  title: string;
  description: string;
  url: string;
}

/** What a search result shows: the field's own text, else what the SEO plugin's template makes of the entry. */
export const searchResult = (data: SearchPreviewData, values: { title: string; description: string; entryTitle: string; excerpt: string }): SearchResult => {
  // AIOSEO calls them #post_title and #post_excerpt.
  const words = { ...data.words, title: values.entryTitle, excerpt: values.excerpt, post_title: values.entryTitle, post_excerpt: values.excerpt };
  return {
    title: fillTemplate(values.title || data.titleTemplate, words, data.wordFormat),
    description: fillTemplate(values.description || data.descriptionTemplate, words, data.wordFormat),
    url: data.url.replace(/^https?:\/\//, '').replace(/\/$/, '').replaceAll('/', ' › '),
  };
};
