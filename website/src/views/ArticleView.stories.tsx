import type { Meta, StoryObj } from '@storybook/react-vite';
import { appPictures, docsGroups } from '../stories/examples';
import ArticleView from './ArticleView';

const meta = {
	title: 'Views/Article',
	component: ArticleView,
	parameters: { layout: 'fullscreen', docs: { description: { component: 'A page of text. This one has everything that Markdown can make.' } } },
	args: {
		title: 'A tour of the app',
		description: 'What Collections Dashboard does, one screen at a time.',
		children: (
			<>
				<p>A paragraph with a <a href="#">link</a> and some <code>code</code>.</p>
				<h2>A part</h2>
				<ul><li>One</li><li>Two</li></ul>
				<h3>A smaller part</h3>
				<pre tabIndex={ 0 }><code>npm run website</code></pre>
				<table><thead><tr><th>Setting</th><th>What it does</th></tr></thead><tbody><tr><td><code>slot</code></td><td>Where your content goes.</td></tr></tbody></table>
				<p><img src={ appPictures.wide.src } alt="The Products collection" /></p>
				<p><em>A caption: a line in italics below a picture.</em></p>
			</>
		),
	},
} satisfies Meta<typeof ArticleView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Documentation: Story = { args: { menu: docsGroups, source: '#' } };
/** The changelog and the privacy page have no menu. */
export const WithoutMenu: Story = {};
