import type { CSSProperties } from 'react';

/** Passes values to a stylesheet as CSS variables. The only use of `style` in this website. */
export function variables( values: Record<string, string | number> ): CSSProperties {
	return Object.fromEntries( Object.entries( values ).map( ( [ name, value ] ) => [ `--${ name }`, value ] ) );
}
