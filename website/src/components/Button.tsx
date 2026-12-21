import type { ComponentPropsWithoutRef } from 'react';
import './Button.css';

interface Props extends ComponentPropsWithoutRef<'a'> {
	href: string;
	/** An outline instead of a colour, for the second choice on navy. */
	quiet?: boolean;
	small?: boolean;
}

/** A link that looks like a button. */
export default function Button( { quiet, small, className, ...link }: Props ) {
	return <a { ...link } className={ [ 'button', quiet && 'button--quiet', small && 'button--small', className ].filter( Boolean ).join( ' ' ) } />;
}
