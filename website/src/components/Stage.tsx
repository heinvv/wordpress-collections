import type { ReactNode } from 'react';
import './Stage.css';

export type Backdrop = 'grey' | 'dark' | 'vermilion' | 'navy';

/** The background that shows a logo. */
export default function Stage( { on = 'grey', children }: { on?: Backdrop; children: ReactNode } ) {
	return <div className={ `stage stage--${ on }` }>{ children }</div>;
}
