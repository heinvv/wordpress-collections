import { pages, site } from '../site';
import ArticleView from './ArticleView';

export default function PrivacyView() {
	return (
		<ArticleView { ...pages.privacy }>
			<h2>This website</h2>
			<p>This website sets no cookies, has no analytics and no advertising. The fonts and images come from the website itself, so your browser contacts no other company to show a page.</p>
			<p>Like every web server, the server that hosts this website sees your IP address when it sends you a page, and may keep it in a log for a while for security.</p>
			<p>Some links go to other websites, such as GitHub, for the download and the source code. Their own privacy rules apply there.</p>

			<h2>The plugin</h2>
			<p>Collections Dashboard runs on your own WordPress website. It has no tracking, and it doesn’t send your content, your users or your settings to us. Everything stays in your own WordPress database.</p>

			<h2>Questions</h2>
			<p>Ask them on <a href={ site.issues }>GitHub</a>. That page is public, so don’t put personal details in your question.</p>
		</ArticleView>
	);
}
