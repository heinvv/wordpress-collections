import type { Meta, StoryObj } from '@storybook/react-vite';
import Closing from './Closing';

const meta = {
	title: 'Components/Closing',
	component: Closing,
	parameters: { layout: 'fullscreen', docs: { description: { component: 'The last section of the homepage.' } } },
} satisfies Meta<typeof Closing>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
