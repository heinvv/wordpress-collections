import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import ts from 'typescript';

const repositoryRoot = path.dirname(path.dirname(fileURLToPath(import.meta.url)));

const foldersToScan = ['src', 'scripts', '.storybook', 'examples', 'public', 'website/src', 'website/scripts', 'website/.storybook'];
const filesToScan = ['vite.config.ts', 'vite.analyze.config.ts', 'vitest.config.ts', 'website/astro.config.mjs', 'website/vitest.config.ts'];
const skippedFolders = new Set(['node_modules', 'build', 'dist', 'storybook-static', '.astro']);
const scannedExtensions = /\.(ts|tsx|js|jsx|mjs|cjs|mts|css|astro)$/;

const commentsAToolNeeds = [
  /^\/\*\s*translators:/i,
  /^\/\/\/\s*<reference /,
  /^\/\/\s*@ts-expect-error/,
  /^\/[/*]\s*eslint-(disable|enable)/,
  /^\/[/*]\s*prettier-ignore/,
  /^\/\*\s*@vite-ignore\s*\*\/$/,
  /^\/\*\s*[#@]__PURE__\s*\*\/$/,
];

const filesIn = (folder) => {
  if (!fs.existsSync(folder)) return [];
  return fs.readdirSync(folder, { withFileTypes: true }).flatMap((entry) => {
    const entryPath = path.join(folder, entry.name);
    if (entry.isDirectory()) return skippedFolders.has(entry.name) ? [] : filesIn(entryPath);
    return scannedExtensions.test(entry.name) ? [entryPath] : [];
  });
};

const lineOf = (text, offset) => text.slice(0, offset).split('\n').length;

const scriptKindOf = (file) => {
  if (/\.tsx$/.test(file)) return ts.ScriptKind.TSX;
  if (/\.jsx$/.test(file)) return ts.ScriptKind.JSX;
  if (/\.(js|mjs|cjs)$/.test(file)) return ts.ScriptKind.JS;
  return ts.ScriptKind.TS;
};

const scriptCommentsIn = (sourceText, file, lineOffset = 0) => {
  const sourceFile = ts.createSourceFile(file, sourceText, ts.ScriptTarget.Latest, true, scriptKindOf(file));
  const jsxTextRanges = [];
  const commentRangesByStart = new Map();
  const collectCommentRanges = (commentRanges) => commentRanges?.forEach((commentRange) => commentRangesByStart.set(commentRange.pos, commentRange));
  const visit = (node) => {
    if (node.kind === ts.SyntaxKind.JsxText) jsxTextRanges.push([node.pos, node.end]);
    collectCommentRanges(ts.getLeadingCommentRanges(sourceText, node.pos));
    collectCommentRanges(ts.getTrailingCommentRanges(sourceText, node.end));
    node.getChildren(sourceFile).forEach(visit);
  };
  visit(sourceFile);
  const isInsideJsxText = (position) => jsxTextRanges.some(([start, end]) => position >= start && position < end);
  return [...commentRangesByStart.values()]
    .filter((commentRange) => !isInsideJsxText(commentRange.pos))
    .sort((one, other) => one.pos - other.pos)
    .map((commentRange) => ({ text: sourceText.slice(commentRange.pos, commentRange.end), line: lineOffset + lineOf(sourceText, commentRange.pos) }));
};

const cssCommentsIn = (sourceText) =>
  [...sourceText.matchAll(/\/\*[\s\S]*?\*\//g)].map((match) => ({ text: match[0], line: lineOf(sourceText, match.index) }));

const astroCommentsIn = (sourceText) => {
  const frontmatter = sourceText.match(/^---\n([\s\S]*?)\n---/);
  const frontmatterComments = frontmatter ? scriptCommentsIn(frontmatter[1], 'frontmatter.ts', 1) : [];
  const templateStart = frontmatter ? frontmatter[0].length : 0;
  const templateComments = [...sourceText.slice(templateStart).matchAll(/<!--[\s\S]*?-->|\{\s*\/\*[\s\S]*?\*\/\s*\}/g)].map((match) => ({
    text: match[0].replace(/^\{\s*/, ''),
    line: lineOf(sourceText, templateStart + match.index),
  }));
  return [...frontmatterComments, ...templateComments];
};

const commentsIn = (file) => {
  const sourceText = fs.readFileSync(file, 'utf8');
  if (file.endsWith('.css')) return cssCommentsIn(sourceText);
  if (file.endsWith('.astro')) return astroCommentsIn(sourceText);
  return scriptCommentsIn(sourceText, file);
};

const filesGivenOnTheCommandLine = process.argv.slice(2);
const filesToCheck = filesGivenOnTheCommandLine.length
  ? filesGivenOnTheCommandLine.filter((file) => scannedExtensions.test(file) && fs.existsSync(file) && !file.split(path.sep).some((part) => skippedFolders.has(part)))
  : [
      ...filesToScan.map((file) => path.join(repositoryRoot, file)).filter((file) => fs.existsSync(file)),
      ...foldersToScan.flatMap((folder) => filesIn(path.join(repositoryRoot, folder))),
    ];

const commentsFound = filesToCheck.flatMap((file) =>
  commentsIn(file)
    .filter((comment) => !commentsAToolNeeds.some((allowedComment) => allowedComment.test(comment.text.trim())))
    .map((comment) => `${path.relative(repositoryRoot, file)}:${comment.line}  ${comment.text.split('\n')[0].slice(0, 100)}`),
);

if (commentsFound.length) {
  console.error(`${commentsFound.join('\n')}\n\n${commentsFound.length} comments found. Say it in the code instead: a longer name for the variable, function or component. See CLAUDE.md.`);
  process.exit(1);
}
console.log(`No comments in ${filesToCheck.length} files.`);
