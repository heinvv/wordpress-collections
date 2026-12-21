import type { Meta, StoryObj } from '@storybook/react-vite';
import { colours } from '../brand';
import Swatches from './Swatches';

const meta = {
	title: 'Brand/Swatches',
	component: Swatches,
	args: { colours },
} satisfies Meta<typeof Swatches>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
