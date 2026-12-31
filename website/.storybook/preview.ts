import type { Preview } from '@storybook/react-vite';
import '../src/styles/index.css';

const preview: Preview = {
	parameters: {
		layout: 'padded',
		options: { storySort: { order: [ 'Views', 'Components', 'Brand' ] } },
		a11y: { test: 'error' },
	},
	tags: [ 'autodocs' ],
};

export default preview;
