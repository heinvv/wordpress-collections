import { build, type Plugin } from 'vite';

const windowPathOfEachSharedPackage: Record<string, string> = {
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

export const sharedReact = (): Plugin => ({
  name: 'shared-react',
  apply: 'build',
  enforce: 'pre',
  resolveId: (id) => (id in windowPathOfEachSharedPackage ? prefix + id : undefined),
  async load(id) {
    if (!id.startsWith(prefix)) {
      return undefined;
    }
    const name = id.slice(prefix.length);
    const names = Object.keys(((await import(name)) as { default: object }).default);
    return [`const shared = ${windowPathOfEachSharedPackage[name]};`, 'export default shared;', `export const { ${names.join(', ')} } = shared;`].join('\n');
  },
  async generateBundle() {
    this.emitFile({ type: 'asset', fileName: 'react.js', source: await buildReact() });
  },
});
