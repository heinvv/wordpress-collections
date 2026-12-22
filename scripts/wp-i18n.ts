import type { Plugin } from 'vite';

/** The functions of @wordpress/i18n that WordPress's tools look for in the built files. */
const translators = new Set(['__', '_x', '_n', '_nx']);

const global = '__wpI18n';

interface Node {
  type: string;
  start: number;
  end: number;
  [key: string]: unknown;
}

const isNode = (value: unknown): value is Node => typeof value === 'object' && value !== null && typeof (value as Node).type === 'string';

const walk = (node: Node, visit: (node: Node, parent: Node | undefined) => void, parent?: Node) => {
  visit(node, parent);
  for (const value of Object.values(node)) {
    for (const child of Array.isArray(value) ? value : [value]) {
      if (isNode(child)) {
        walk(child, visit, node);
      }
    }
  }
};

/**
 * Lets WordPress translate the app.
 *
 * The code imports __, _x, _n and _nx from @wordpress/i18n, as WordPress plugins do. In the build each call
 * becomes `__wpI18n.__( 'Text', 'collections-dashboard' )`, where __wpI18n is WordPress's own window.wp.i18n:
 * PHP loads the translations into it (includes/Translations.php). The minifier renames plain function names,
 * but not `.__`, so WordPress.org still finds every text in the built files and makes language packs for them.
 * Other functions, such as sprintf, come from window.wp.i18n too.
 */
export const wpI18n = (): Plugin => ({
  name: 'wp-i18n',
  apply: 'build',
  transform(code, id) {
    if (id.includes('node_modules') || !code.includes('@wordpress/i18n')) {
      return undefined;
    }
    const program = this.parse(code) as unknown as Node;
    const names = new Map<string, string>();
    const edits: { start: number; end: number; text: string }[] = [];
    for (const statement of program.body as Node[]) {
      if (statement.type !== 'ImportDeclaration' || (statement.source as { value: string }).value !== '@wordpress/i18n') {
        continue;
      }
      for (const specifier of statement.specifiers as Node[]) {
        if (specifier.type !== 'ImportSpecifier') {
          this.error(`${id}: import the functions of @wordpress/i18n by name, such as { __ }.`);
        }
        names.set((specifier.local as { name: string }).name, (specifier.imported as { name: string }).name);
      }
      edits.push({ start: statement.start, end: statement.end, text: `const ${global} = window.wp.i18n;` });
    }
    if (names.size === 0) {
      return undefined;
    }
    walk(program, (node, parent) => {
      if (node.type !== 'Identifier' || !names.has(node.name as string) || parent?.type === 'ImportSpecifier') {
        return;
      }
      const isCallee = parent?.type === 'CallExpression' && parent.callee === node;
      const isProperty = (parent?.type === 'MemberExpression' && parent.property === node && !parent.computed) || (parent?.type === 'Property' && parent.key === node && !parent.shorthand);
      if (isProperty) {
        return;
      }
      if (!isCallee && translators.has(names.get(node.name as string)!)) {
        this.error(`${id}: call ${node.name as string}() directly, so WordPress can find the text it translates.`);
      }
      edits.push({ start: node.start, end: node.end, text: `${global}.${names.get(node.name as string)!}` });
    });
    let result = code;
    for (const edit of edits.sort((a, b) => b.start - a.start)) {
      result = result.slice(0, edit.start) + edit.text + result.slice(edit.end);
    }
    return { code: result, map: null };
  },
});
