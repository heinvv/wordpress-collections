import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import SectionTitle from './SectionTitle';

const meta = {
	title: 'Components/Section title',
	component: SectionTitle,
	parameters: { docs: { description: { component: 'The § is part of the brand. Screen readers skip it.' } } },
	args: { children: 'Everything you need.' },
} satisfies Meta<typeof SectionTitle>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {
	play: async ( { canvas } ) => expect( canvas.getByRole( 'heading', { name: 'Everything you need.' } ) ).toBeVisible(),
};
