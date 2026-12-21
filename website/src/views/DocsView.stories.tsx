import type { Meta, StoryObj } from '@storybook/react-vite';
import { docsGroups } from '../stories/examples';
import DocsView from './DocsView';

const meta = {
	title: 'Views/Documentation',
	component: DocsView,
	parameters: { layout: 'fullscreen' },
	args: { title: 'Documentation', description: 'Install Collections Dashboard, set it up and make it your own.', groups: docsGroups },
} satisfies Meta<typeof DocsView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
