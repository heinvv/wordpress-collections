import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import Header from './Header';

const meta = {
	title: 'Components/Header',
	component: Header,
	parameters: { layout: 'fullscreen', docs: { description: { component: 'On top of every page. The menu marks the part of the website you are in.' } } },
} satisfies Meta<typeof Header>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Homepage: Story = {
	args: { path: '/' },
	play: async ( { canvas } ) => {
		for ( const link of canvas.getAllByRole( 'link' ) ) await expect( link ).not.toHaveAttribute( 'aria-current' );
	},
};

export const Documentation: Story = {
	args: { path: '/docs/guide/' },
	play: async ( { canvas } ) => expect( canvas.getByRole( 'link', { name: 'Documentation' } ) ).toHaveAttribute( 'aria-current', 'page' ),
};
