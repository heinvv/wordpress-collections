import { describe, expect, it } from 'vitest';
import { fillTemplate, searchResult } from './searchResult';

const data = {
  titleTemplate: '%%title%% %%page%% %%sep%% %%sitename%%',
  descriptionTemplate: '',
  words: { sep: '-', sitename: 'Studio', sitedesc: 'Websites' },
  url: 'https://example.com/about/team/',
};

describe('fillTemplate', () => {
  it('fills in known words and leaves out the others', () => {
    expect(fillTemplate('%%title%% %%primary_category%% %%sep%% %%sitename%%', { title: 'About', sep: '|', sitename: 'Studio' })).toBe('About | Studio');
  });
});

describe('searchResult', () => {
  it('uses the template when the SEO title is empty', () => {
    expect(searchResult(data, { title: '', description: '', entryTitle: 'About', excerpt: '' })).toEqual({ title: 'About - Studio', description: '', url: 'example.com › about › team' });
  });

  it('uses the SEO title and description when they are filled in, words included', () => {
    const result = searchResult(data, { title: 'Our team %%sep%% %%sitename%%', description: 'Who we are.', entryTitle: 'About', excerpt: '' });
    expect(result.title).toBe('Our team - Studio');
    expect(result.description).toBe('Who we are.');
  });
});
