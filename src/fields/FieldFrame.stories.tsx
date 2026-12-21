import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { expect, fn, screen, userEvent } from 'storybook/test';
import type { Field } from '../types';
import { FieldFrame } from './FieldFrame';
import { makeField, makeSubField } from './fixtures';

/** Keeps the value in state, as the entry form does, and reports each change to the Actions panel. */
const Stateful = ({ field, value: initial, problem, website, isCurrentChange, onChange }: { field: Field; value: unknown; problem?: string; website?: { value: unknown; onUse?: () => void }; isCurrentChange?: boolean; onChange: (value: unknown) => void }) => {
  const [value, setValue] = useState(initial);
  return (
    <FieldFrame
      field={field}
      value={value}
      problem={problem}
      website={website}
      isCurrentChange={isCurrentChange}
      onChange={(next) => {
        setValue(next);
        onChange(next);
      }}
    />
  );
};

const choices = [
  { value: 'red', label: 'Red' },
  { value: 'green', label: 'Green' },
  { value: 'blue', label: 'Blue' },
];

const meta = {
  title: 'Fields/Field',
  component: Stateful,
  parameters: {
    docs: {
      description: {
        component:
          'One field of the entry form: its label, instructions, the control for its type and a problem message. The control comes from `FieldControl`, chosen by the ACF field type.',
      },
    },
  },
  args: { onChange: fn(), value: null },
  argTypes: { field: { control: 'object' } },
  decorators: [(Story) => <div style={{ maxWidth: 720 }}>{Story()}</div>],
} satisfies Meta<typeof Stateful>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Text: Story = {
  args: { field: makeField({ type: 'text', name: 'title', label: 'Boat name', instructions: 'As it is painted on the hull.' }) },
  play: async ({ args, canvas }) => {
    await userEvent.type(canvas.getByLabelText('Boat name'), 'Nora');
    await expect(canvas.getByLabelText('Boat name')).toHaveValue('Nora');
    await expect(args.onChange).toHaveBeenLastCalledWith('Nora');
  },
};

export const Required: Story = {
  args: { field: makeField({ type: 'text', label: 'Boat name', required: true }) },
  play: async ({ canvas }) => {
    await expect(canvas.getByText('Boat name *')).toBeInTheDocument();
  },
};

export const WithProblem: Story = {
  args: { field: makeField({ type: 'email', label: 'Email' }), value: 'not an address', problem: 'Enter an email address, such as name@example.com.' },
  play: async ({ canvas }) => {
    await expect(canvas.getByRole('alert')).toHaveTextContent('Enter an email address');
    await expect(canvas.getByLabelText('Email')).toHaveAttribute('aria-invalid', 'true');
  },
};

const goBack = fn();

/** A saved change that is not published yet: the field shows what the website has, and can go back to it. */
export const Changed: Story = {
  args: {
    field: makeField({ type: 'textarea', label: 'Short description' }),
    value: 'Hand-thrown stoneware with a deep blue glaze, 350 ml.',
    website: { value: 'Hand-thrown stoneware, 300 ml.', onUse: goBack },
  },
  play: async ({ canvas }) => {
    await expect(canvas.getByRole('note')).toHaveTextContent('On the website: Hand-thrown stoneware, 300 ml.');
    await userEvent.click(canvas.getByRole('button', { name: 'Use this for Short description' }));
    await expect(goBack).toHaveBeenCalled();
  },
};

/** The change that the stepper at the top of the form points at. */
export const CurrentChange: Story = {
  args: { field: makeField({ type: 'number', label: 'Regular price', prepend: '$' }), value: 24, website: { value: 22, onUse: goBack }, isCurrentChange: true },
  decorators: [(Story) => <div style={{ padding: 16 }}>{Story()}</div>],
};

export const Textarea: Story = {
  args: { field: makeField({ type: 'textarea', label: 'Description' }), value: 'Two lines\nof text' },
};

export const NumberWithUnit: Story = {
  args: { field: makeField({ type: 'number', label: 'Length', append: 'm', min: 0, max: 40, step: 0.1 }), value: 6.4 },
};

export const Switch: Story = {
  args: { field: makeField({ type: 'true_false', label: 'For sale' }), value: false },
  play: async ({ args, canvas }) => {
    await userEvent.click(canvas.getByRole('switch'));
    await expect(args.onChange).toHaveBeenLastCalledWith(true);
  },
};

export const DatePicker: Story = {
  args: { field: makeField({ type: 'date_picker', label: 'Available from', storageFormat: 'Ymd' }), value: '20270401' },
};

export const ColorPicker: Story = {
  args: { field: makeField({ type: 'color_picker', label: 'Hull colour' }), value: '#2f5fa8' },
};

export const Select: Story = {
  args: { field: makeField({ type: 'select', label: 'Colour', choices }), value: 'green' },
};

export const Radio: Story = {
  args: { field: makeField({ type: 'radio', label: 'Colour', choices }), value: 'blue' },
  play: async ({ args, canvas }) => {
    await userEvent.click(canvas.getByLabelText('Red'));
    await expect(args.onChange).toHaveBeenLastCalledWith('red');
  },
};

export const ButtonGroup: Story = {
  args: { field: makeField({ type: 'button_group', label: 'Colour', choices }), value: 'green' },
};

export const CheckboxWithOther: Story = {
  args: { field: makeField({ type: 'checkbox', label: 'Colours', choices, multiple: true, allowCustom: true }), value: ['red'] },
  play: async ({ args, canvas }) => {
    await userEvent.click(canvas.getByLabelText('Blue'));
    await expect(args.onChange).toHaveBeenLastCalledWith(['red', 'blue']);
  },
};

export const Link: Story = {
  args: { field: makeField({ type: 'link', label: 'Brochure link' }), value: { title: 'Download', url: 'https://example.com', target: '' } },
};

export const Group: Story = {
  args: {
    field: makeField({
      type: 'group',
      label: 'Engine',
      subFields: [makeSubField({ type: 'text', name: 'make', label: 'Make' }), makeSubField({ type: 'number', name: 'power', label: 'Power', append: 'hp' })],
    }),
    value: { field_make: 'Volvo Penta', field_power: 150 },
  },
};

export const Repeater: Story = {
  args: {
    field: makeField({
      type: 'repeater',
      label: 'Crew',
      buttonLabel: 'Add crew member',
      subFields: [makeSubField({ type: 'text', name: 'name', label: 'Name' }), makeSubField({ type: 'text', name: 'role', label: 'Role' })],
    }),
    value: [{ field_name: 'Ada', field_role: 'Skipper' }],
  },
  play: async ({ args, canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Add crew member' }));
    await expect(args.onChange).toHaveBeenLastCalledWith([
      { field_name: 'Ada', field_role: 'Skipper' },
      { field_name: null, field_role: null },
    ]);
  },
};

export const FlexibleContent: Story = {
  args: {
    field: makeField({
      type: 'flexible_content',
      label: 'Page sections',
      layouts: [
        { name: 'text', label: 'Text', subFields: [makeSubField({ type: 'textarea', name: 'body', label: 'Body' })] },
        { name: 'quote', label: 'Quote', subFields: [makeSubField({ type: 'text', name: 'quote', label: 'Quote' })] },
      ],
    }),
    value: [{ acf_fc_layout: 'text', field_body: 'Welcome aboard.' }],
  },
  play: async ({ args, canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Add section' }));
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Quote' }));
    await expect(args.onChange).toHaveBeenLastCalledWith([
      { acf_fc_layout: 'text', field_body: 'Welcome aboard.' },
      { acf_fc_layout: 'quote', field_quote: null },
    ]);
  },
};

export const ReadOnly: Story = {
  args: { field: makeField({ type: 'google_map', label: 'Location', supported: false }), value: { lat: 52.1, lng: 4.3 } },
  parameters: { docs: { description: { story: 'A type the app cannot edit safely is shown read-only and kept exactly as it is.' } } },
  play: async ({ canvas }) => {
    await expect(canvas.getByText('This field can only be changed in WordPress.')).toBeInTheDocument();
  },
};
