import type { ComponentPropsWithoutRef } from 'react';
import './Button.css';

interface Props extends ComponentPropsWithoutRef<'a'> {
	href: string;
	quiet?: boolean;
	small?: boolean;
}

export default function Button( { quiet, small, className, ...link }: Props ) {
	return <a { ...link } className={ [ 'button', quiet && 'button--quiet', small && 'button--small', className ].filter( Boolean ).join( ' ' ) } />;
}
