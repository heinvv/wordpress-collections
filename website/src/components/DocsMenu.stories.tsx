import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import { docsGroups } from '../stories/examples';
import DocsMenu from './DocsMenu';

const meta = {
	title: 'Components/Documentation menu',
	component: DocsMenu,
	parameters: { docs: { description: { component: 'Next to a page of the documentation. On a small screen it comes after the text.' } } },
	args: { groups: docsGroups },
} satisfies Meta<typeof DocsMenu>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {
	play: async ( { canvas } ) => expect( canvas.getByRole( 'link', { current: 'page' } ) ).toHaveTextContent( 'A tour of the app' ),
};
