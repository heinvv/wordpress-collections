import type { SearchPreviewData, WordFormat } from '../types';

export const TITLE_LENGTH = 60;
export const DESCRIPTION_LENGTH = 155;

const WORD_PATTERN_BY_FORMAT: Record<WordFormat, RegExp> = {
  '%%word%%': /%%(\w+)%%/g,
  '%word%': /%(\w+)(?:\([^)%]*\))?%/g,
  '#word': /#(\w+)/g,
};

export const fillTemplate = (template: string, words: Record<string, string>, format: WordFormat = '%%word%%'): string =>
  template
    .replace(WORD_PATTERN_BY_FORMAT[format], (match, word: string) => words[word] ?? (format === '#word' ? match : ''))
    .replace(/\s+/g, ' ')
    .trim();

export interface SearchResult {
  title: string;
  description: string;
  url: string;
}

export const searchResult = (data: SearchPreviewData, values: { title: string; description: string; entryTitle: string; excerpt: string }): SearchResult => {
  const aioseoEntryWords = { post_title: values.entryTitle, post_excerpt: values.excerpt };
  const words = { ...data.words, title: values.entryTitle, excerpt: values.excerpt, ...aioseoEntryWords };
  return {
    title: fillTemplate(values.title || data.titleTemplate, words, data.wordFormat),
    description: fillTemplate(values.description || data.descriptionTemplate, words, data.wordFormat),
    url: data.url.replace(/^https?:\/{2}/, '').replace(/\/$/, '').replaceAll('/', ' › '),
  };
};
