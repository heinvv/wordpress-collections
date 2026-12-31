import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const repositoryRoot = path.dirname(path.dirname(fileURLToPath(import.meta.url)));

let hookInputText = '';
for await (const chunk of process.stdin) hookInputText += chunk;

const editedFile = JSON.parse(hookInputText || '{}').tool_input?.file_path ?? '';
const checkerForTheFile = editedFile.endsWith('.php')
  ? ['php', [path.join(repositoryRoot, 'bin/check-comments.php'), editedFile]]
  : /\.(ts|tsx|js|jsx|mjs|cjs|mts|css|astro)$/.test(editedFile)
    ? ['node', [path.join(repositoryRoot, 'scripts/check-comments.mjs'), editedFile]]
    : null;

if (checkerForTheFile) {
  const check = spawnSync(checkerForTheFile[0], checkerForTheFile[1], { encoding: 'utf8' });
  if (check.status !== 0) {
    process.stderr.write(check.stderr || check.stdout);
    process.exit(2);
  }
}
