import logo from '../../brand-source/collections-logo-dark-lettering.svg?url';
import { site } from '../site';
import Button from './Button';
import './Header.css';

const links = [
	{ label: 'Product', href: '/#product' },
	{ label: 'Documentation', href: '/docs/' },
	{ label: 'Changelog', href: '/changelog/' },
	{ label: 'Brand', href: '/brand/' },
];

/** `path` is the address of the page, to mark its place in the menu. */
export default function Header( { path }: { path: string } ) {
	return (
		<header className="site-header">
			<div className="wrap site-header__bar">
				<a href="/" aria-label="Collections Dashboard, home"><img src={ logo } alt="" width="232" height="28" /></a>
				<nav className="site-header__menu" aria-label="Main">
					{ links.map( ( { label, href } ) => <a key={ href } href={ href } aria-current={ path.startsWith( href ) ? 'page' : undefined }>{ label }</a> ) }
				</nav>
				<span className="site-header__beta">Beta</span>
				<Button className="site-header__download" href={ site.download } small>Download</Button>
			</div>
		</header>
	);
}
