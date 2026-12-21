import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { expect, userEvent } from 'storybook/test';
import { ChangeStepper } from './ChangeStepper';

const Stateful = ({ labels }: { labels: string[] }) => {
  const [position, setPosition] = useState(0);
  return (
    <div style={{ display: 'flex' }}>
      <ChangeStepper
        count={labels.length}
        position={position}
        label={labels[position - 1]}
        onStep={(direction) => setPosition((current) => ((Math.max(current - 1, direction === 1 && current === 0 ? -1 : 0) + direction + labels.length) % labels.length) + 1)}
      />
    </div>
  );
};

const meta = {
  title: 'Pages/Change stepper',
  component: Stateful,
  parameters: { docs: { description: { component: 'In the header of an entry with saved changes: how many fields differ from the website, and buttons to jump between them.' } } },
} satisfies Meta<typeof Stateful>;

export default meta;
type Story = StoryObj<typeof meta>;

export const SeveralChanges: Story = {
  args: { labels: ['Short description', 'Regular price', 'Product image'] },
  play: async ({ canvas }) => {
    await expect(canvas.getByRole('group')).toHaveTextContent('3 changes');
    await userEvent.click(canvas.getByRole('button', { name: 'Next change' }));
    await expect(canvas.getByRole('group')).toHaveTextContent('Change 1 of 3: Short description');
  },
};

export const OneChange: Story = { args: { labels: ['Regular price'] } };
