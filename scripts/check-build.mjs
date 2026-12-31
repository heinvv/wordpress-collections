import { readdirSync, readFileSync } from 'node:fs';

const builtChunksFolder = new URL('../build/chunks/', import.meta.url);
const chunksThatStartTheAppTwice = readdirSync(builtChunksFolder).filter((name) => name.endsWith('.js') && /["']\.\.\/app\.js["']/.test(readFileSync(new URL(name, builtChunksFolder), 'utf8')));
if (chunksThatStartTheAppTwice.length > 0) {
  console.error(`These chunks import app.js, which would start the app twice: ${chunksThatStartTheAppTwice.join(', ')}`);
  process.exit(1);
}
