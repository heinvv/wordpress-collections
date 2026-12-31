import { describe, expect, it } from 'vitest';

type ImportBetweenFolders = { from: string; to: string; importingFile: string; importedModule: string };

const sourceTextByFile = import.meta.glob<string>(['./**/*.{ts,tsx}', '!./**/*.d.ts'], { query: '?raw', import: 'default', eager: true });

const isTestOrStory = (file: string) => /\.(test|stories)\.tsx?$/.test(file) || file.startsWith('./test/');

const folderOf = (file: string) => {
  const pathInsideTheApp = file.replace(/^\.\//, '').split('/');
  return pathInsideTheApp.length > 1 ? pathInsideTheApp[0] : 'top level';
};

const resolveRelative = (importingFile: string, importedModule: string) => {
  const resolvedParts = importingFile.split('/').slice(0, -1);
  for (const part of importedModule.split('/')) {
    if (part === '..') resolvedParts.pop();
    else if (part !== '.') resolvedParts.push(part);
  }
  return resolvedParts.join('/');
};

const relativeImportsIn = (sourceText: string) =>
  [...sourceText.matchAll(/(?:import|export)\s[^;]*?from\s+['"](\.{1,2}\/[^'"]+)['"]|import\(\s*['"](\.{1,2}\/[^'"]+)['"]\s*\)|^import\s+['"](\.{1,2}\/[^'"]+)['"]/gm)].map(
    (match) => match[1] ?? match[2] ?? match[3],
  );

const importsBetweenFolders = (): ImportBetweenFolders[] =>
  Object.entries(sourceTextByFile)
    .filter(([file]) => !isTestOrStory(file))
    .flatMap(([importingFile, sourceText]) =>
      relativeImportsIn(sourceText).map((importedModule) => ({
        from: folderOf(importingFile),
        to: folderOf(resolveRelative(importingFile, importedModule) + '.ts'),
        importingFile: importingFile.replace(/^\.\//, ''),
        importedModule,
      })),
    )
    .filter(({ from, to }) => from !== to);

const describeImport = ({ importingFile, importedModule }: ImportBetweenFolders) => `${importingFile} imports ${importedModule}`;

const importsFrom = (folder: string, forbiddenFolders: string[]) =>
  importsBetweenFolders()
    .filter(({ from, to }) => from === folder && forbiddenFolders.includes(to))
    .map(describeImport);

describe('the folders of the app depend on each other in one direction', () => {
  it('reads the imports between folders', () => {
    expect(importsBetweenFolders().some(({ from, to }) => from === 'pages' && to === 'components')).toBe(true);
  });

  it('opens pages only from the router at the top level', () => {
    const importsOfPages = importsBetweenFolders().filter(({ to }) => to === 'pages');
    expect(importsOfPages.filter(({ from }) => from !== 'top level').map(describeImport)).toEqual([]);
  });

  it('keeps the wp-admin screens apart from the pages, layout and fields of the app', () => {
    expect(importsFrom('admin', ['pages', 'layout', 'fields'])).toEqual([]);
  });

  it('builds the sign-in page from the design system only', () => {
    expect(importsFrom('sign-in', ['pages', 'layout', 'fields', 'components', 'admin'])).toEqual([]);
  });

  it('lets nothing but the wp-admin screens use the sign-in page', () => {
    const importsOfSignIn = importsBetweenFolders().filter(({ to }) => to === 'sign-in');
    expect(importsOfSignIn.filter(({ from }) => from !== 'admin').map(describeImport)).toEqual([]);
  });

  it('lets nothing use the wp-admin screens', () => {
    expect(importsBetweenFolders().filter(({ to }) => to === 'admin').map(describeImport)).toEqual([]);
  });

  it('keeps the design system free of the app', () => {
    expect(importsFrom('design', ['pages', 'layout', 'fields', 'components', 'admin', 'sign-in'])).toEqual([]);
  });

  it('keeps field controls free of pages, layout and the wp-admin screens', () => {
    expect(importsFrom('fields', ['pages', 'layout', 'admin', 'sign-in'])).toEqual([]);
  });

  it('keeps shared components free of pages and the wp-admin screens', () => {
    expect(importsFrom('components', ['pages', 'admin', 'sign-in'])).toEqual([]);
  });

  it('keeps the layout free of pages, fields and the wp-admin screens', () => {
    expect(importsFrom('layout', ['pages', 'fields', 'admin', 'sign-in'])).toEqual([]);
  });

  it('uses the test helpers only in tests and stories', () => {
    expect(importsBetweenFolders().filter(({ to }) => to === 'test').map(describeImport)).toEqual([]);
  });
});
