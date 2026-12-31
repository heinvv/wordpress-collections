import type { CSSProperties } from 'react';

export function variables( values: Record<string, string | number> ): CSSProperties {
	return Object.fromEntries( Object.entries( values ).map( ( [ name, value ] ) => [ `--${ name }`, value ] ) );
}
