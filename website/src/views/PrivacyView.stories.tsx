import type { Meta, StoryObj } from '@storybook/react-vite';
import PrivacyView from './PrivacyView';

const meta = {
	title: 'Views/Privacy',
	component: PrivacyView,
	parameters: { layout: 'fullscreen' },
} satisfies Meta<typeof PrivacyView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
