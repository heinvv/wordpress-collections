import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import SkipLink from './SkipLink';

const meta = {
	title: 'Components/Skip link',
	component: SkipLink,
	render: () => <><SkipLink /><main id="main">The content of the page.</main></>,
	parameters: { layout: 'fullscreen', docs: { description: { component: 'The first link of every page. It only shows when someone reaches it with the keyboard: click in the preview and press Tab.' } } },
} satisfies Meta<typeof SkipLink>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {
	play: async ( { canvas, userEvent } ) => {
		const link = canvas.getByRole( 'link', { name: 'Skip to the content' } );
		await expect( link.getBoundingClientRect().bottom ).toBeLessThanOrEqual( 0 );
		await userEvent.tab();
		await expect( link ).toHaveFocus();
		await expect( link.getBoundingClientRect().top ).toBeGreaterThan( 0 );
	},
};
