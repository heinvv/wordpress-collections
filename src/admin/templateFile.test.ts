import { describe, expect, it } from 'vitest';
import { defaultThemeSettings } from '../design/themes';
import { readTemplateFile, templateFile, templateFileName } from './templateFile';

describe('template files', () => {
  const template = { name: 'Agency blue', theme: { ...defaultThemeSettings, preset: 'ocean' as const, colors: { light: { primary: '#0055aa' }, dark: {} } }, css: ':root { --wpc-ink: #111; }' };

  it('reads back what it wrote', () => {
    expect(readTemplateFile(templateFile(template))).toEqual(template);
  });

  it('cleans what it reads, like a saved theme', () => {
    const file = JSON.stringify({ format: 'collections-dashboard-template', version: 1, name: 'x', theme: { preset: 'nope', font: 'typewriter', colors: { light: { ink: 'red', primary: '#ABCDEF' } } } });
    const read = readTemplateFile(file);
    expect(read?.theme.preset).toBe('repository');
    expect(read?.theme.font).toBe('typewriter');
    expect(read?.theme.colors.light).toEqual({ primary: '#abcdef' });
    expect(read?.css).toBe('');
  });

  it('refuses other files', () => {
    expect(readTemplateFile('not json')).toBeNull();
    expect(readTemplateFile(JSON.stringify({ theme: {} }))).toBeNull();
    expect(readTemplateFile(JSON.stringify({ format: 'collections-dashboard-template' }))).toBeNull();
  });

  it('names the file after the template', () => {
    expect(templateFileName('Agency blue!')).toBe('agency-blue.json');
    expect(templateFileName('…')).toBe('template.json');
  });
});
