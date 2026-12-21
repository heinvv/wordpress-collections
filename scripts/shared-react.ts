import { build, type Plugin } from 'vite';

/** Where each package is on the page. Add-ons map the same names: see docs/FIELD-UI.md. */
const places: Record<string, string> = {
  react: 'window.wpCollections.React',
  'react/jsx-runtime': 'window.wpCollections.ReactJSXRuntime',
  'react-dom': 'window.wpCollections.ReactDOM',
};

const prefix = '\0shared-react:';

const buildReact = async (): Promise<string> => {
  const result = await build({
    configFile: false,
    logLevel: 'warn',
    publicDir: false,
    define: { 'process.env.NODE_ENV': JSON.stringify('production') },
    build: { write: false, lib: { entry: 'src/react.ts', formats: ['iife'], name: 'collectionsDashboardReact' } },
  });
  const [{ output }] = [result].flat() as { output: { type: string; code?: string }[] }[];
  return output.find((file) => file.type === 'chunk')?.code ?? '';
};

/**
 * Keeps React out of the app's own files. It goes in react.js, which puts it on
 * window.wpCollections, and every import of React in the app reads it from there.
 */
export const sharedReact = (): Plugin => ({
  name: 'shared-react',
  apply: 'build',
  enforce: 'pre',
  resolveId: (id) => (id in places ? prefix + id : undefined),
  async load(id) {
    if (!id.startsWith(prefix)) {
      return undefined;
    }
    const name = id.slice(prefix.length);
    const names = Object.keys(((await import(name)) as { default: object }).default);
    return [`const shared = ${places[name]};`, 'export default shared;', `export const { ${names.join(', ')} } = shared;`].join('\n');
  },
  async generateBundle() {
    this.emitFile({ type: 'asset', fileName: 'react.js', source: await buildReact() });
  },
});
