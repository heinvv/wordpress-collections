import type { ReactNode } from 'react';
import DocsMenu, { type DocsGroup } from '../components/DocsMenu';
import './ArticleView.css';

interface Props {
	title: string;
	description: string;
	/** The documentation menu, for a page of the documentation. */
	menu?: DocsGroup[];
	/** The file on GitHub that this page is made from. */
	source?: string;
	children?: ReactNode;
}

/** A page of text. */
export default function ArticleView( { title, description, menu, source, children }: Props ) {
	return (
		<div className="wrap article-page">
			{ menu && <DocsMenu groups={ menu } /> }
			<article className="article">
				<h1>{ title }</h1>
				<p className="article__intro">{ description }</p>
				{ children }
				{ source && <p className="article__source"><a href={ source }>Improve this page on GitHub</a></p> }
			</article>
		</div>
	);
}
