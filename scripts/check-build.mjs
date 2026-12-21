// A chunk that imports app.js runs the whole app a second time: templates/app.php loads it as
// app.js?ver=…, which the browser treats as another module. That mounts a second React root on
// the same element. Vite does this when a page shares a module with app.js and nothing else,
// so fail the build and keep such code in a module the pages import, or use a hook instead.
import { readdirSync, readFileSync } from 'node:fs';

const dir = new URL('../build/chunks/', import.meta.url);
const wrong = readdirSync(dir).filter((name) => name.endsWith('.js') && /["']\.\.\/app\.js["']/.test(readFileSync(new URL(name, dir), 'utf8')));
if (wrong.length > 0) {
  console.error(`These chunks import app.js, which would start the app twice: ${wrong.join(', ')}`);
  process.exit(1);
}
