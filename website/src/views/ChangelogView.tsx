import { pages } from '../site';
import ArticleView from './ArticleView';

export default function ChangelogView( { releases }: { releases: Array<{ version: string; changes: string[] }> } ) {
	return (
		<ArticleView { ...pages.changelog }>
			{ releases.map( ( { version, changes } ) => [
				<h2 id={ version } key={ version }>{ version }</h2>,
				<ul key={ `${ version } changes` }>{ changes.map( ( change ) => <li key={ change }>{ change }</li> ) }</ul>,
			] ) }
		</ArticleView>
	);
}
