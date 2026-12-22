import { describe, expect, it } from 'vitest';
import { fillTemplate, searchResult } from './searchResult';

const data = {
  descriptionField: 'yoast:metadesc',
  titleTemplate: '%%title%% %%page%% %%sep%% %%sitename%%',
  descriptionTemplate: '',
  words: { sep: '-', sitename: 'Studio', sitedesc: 'Websites' },
  url: 'https://example.com/about/team/',
};

describe('fillTemplate', () => {
  it('fills in known words and leaves out the others', () => {
    expect(fillTemplate('%%title%% %%primary_category%% %%sep%% %%sitename%%', { title: 'About', sep: '|', sitename: 'Studio' })).toBe('About | Studio');
  });

  it('fills in Rank Math’s words, with one % on each side', () => {
    expect(fillTemplate('%title% %page% %sep% %sitename% %customfield(subtitle)%', { title: 'About', sep: '|', sitename: 'Studio' }, '%word%')).toBe('About | Studio');
  });

  it('leaves a percentage alone in Rank Math’s format', () => {
    expect(fillTemplate('50% off %sep% %sitename%', { sep: '-', sitename: 'Shop' }, '%word%')).toBe('50% off - Shop');
  });

  it('fills in AIOSEO’s #words and keeps the unknown ones, which can be plain text', () => {
    expect(fillTemplate('#post_title is #1 #separator_sa #site_title', { post_title: 'About', separator_sa: '-', site_title: 'Studio' }, '#word')).toBe('About is #1 - Studio');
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

  it('fills in the entry for AIOSEO’s templates', () => {
    const aioseo = { ...data, wordFormat: '#word' as const, titleTemplate: '#post_title #separator_sa #site_title', descriptionTemplate: '#post_excerpt', words: { separator_sa: '»', site_title: 'Studio' } };
    expect(searchResult(aioseo, { title: '', description: '', entryTitle: 'About', excerpt: 'Who we are.' })).toMatchObject({ title: 'About » Studio', description: 'Who we are.' });
  });
});
