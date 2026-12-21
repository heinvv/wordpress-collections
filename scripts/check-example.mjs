// Builds examples/react-addon and checks what its page promises: the file is small, reads React
// from the app and holds no React of its own.
import { build } from 'vite';

const root = new URL('../examples/react-addon/', import.meta.url).pathname;
const result = await build({ root, configFile: `${root}vite.config.js`, logLevel: 'warn', build: { write: false } });
const { code } = [result].flat()[0].output[0];

const problems = [
  !code.includes('wpCollections.React') && 'it does not read React from the app',
  !code.includes('wpCollections.ReactJSXRuntime') && 'it does not read the JSX runtime from the app',
  /react\.(transitional\.)?element/.test(code) && 'it holds a copy of React',
  code.length > 3000 && `it is ${code.length} characters long`,
].filter(Boolean);
if (problems.length > 0) {
  console.error(`The example add-on is wrong: ${problems.join(', ')}.`);
  process.exit(1);
}
console.log(`The example add-on is right: ${code.length} characters, with the React of the app.`);
