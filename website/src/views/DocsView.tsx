import type { DocsGroup } from '../components/DocsMenu';
import SectionTitle from '../components/SectionTitle';
import './DocsView.css';

interface Props { title: string; description: string; groups: DocsGroup[] }

/** The first page of the documentation. */
export default function DocsView( { title, description, groups }: Props ) {
	return (
		<div className="wrap docs">
			<header className="docs__intro">
				<h1 className="docs__title">{ title }</h1>
				<p className="docs__lead muted">{ description }</p>
			</header>
			{ groups.map( ( { name, links } ) => (
				<section className="docs__group" key={ name }>
					<SectionTitle>{ name }</SectionTitle>
					<ul className="plain-list docs__list">
						{ links.map( ( link ) => (
							<li key={ link.href }><a className="docs__link" href={ link.href }><h3>{ link.title }</h3><p className="muted">{ link.description }</p></a></li>
						) ) }
					</ul>
				</section>
			) ) }
		</div>
	);
}
