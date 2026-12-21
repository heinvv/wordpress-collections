import './DocsMenu.css';

export interface DocsLink { href: string; title: string; description: string; current?: boolean }
export interface DocsGroup { name: string; links: DocsLink[] }

export default function DocsMenu( { groups }: { groups: DocsGroup[] } ) {
	return (
		<nav className="docs-menu" aria-label="Documentation">
			{ groups.map( ( { name, links } ) => (
				<div key={ name }>
					<p className="docs-menu__group muted">{ name }</p>
					<ul className="plain-list">
						{ links.map( ( { href, title, current } ) => (
							<li key={ href }><a className="docs-menu__link" href={ href } aria-current={ current ? 'page' : undefined }>{ title }</a></li>
						) ) }
					</ul>
				</div>
			) ) }
		</nav>
	);
}
