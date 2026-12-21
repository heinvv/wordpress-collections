import type { Preview } from '@storybook/react-vite';
import '../src/styles/index.css';

const preview: Preview = {
	parameters: {
		layout: 'padded',
		options: { storySort: { order: [ 'Views', 'Components', 'Brand' ] } },
		// Accessibility problems fail the story tests, so they are fixed rather than ignored.
		a11y: { test: 'error' },
	},
	tags: [ 'autodocs' ],
};

export default preview;
