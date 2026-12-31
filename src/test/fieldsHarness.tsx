import { useState } from 'react';
import { createMemoryRouter, Outlet, RouterProvider } from 'react-router';
import { vi } from 'vitest';
import { FieldContext } from '../fields/FieldContext';
import { FieldFrame } from '../fields/FieldFrame';
import type { Field, References, StartData, SubField } from '../types';
import { renderWithApp } from './render';

export const noReferences = (): References => ({ media: {}, posts: {}, terms: {}, users: {} });

interface HarnessOptions {
  references?: Partial<References>;
  showsKeys?: boolean;
  isReadOnly?: boolean;
  problem?: string;
  website?: { value: unknown; onUse?: () => void };
}

const Harness = ({ field, initial, onChange, options }: { field: Field | SubField; initial: unknown; onChange: (value: unknown) => void; options: HarnessOptions }) => {
  const [value, setValue] = useState(initial);
  const [references, setReferences] = useState<References>({ ...noReferences(), ...options.references });
  const addReference = <Kind extends keyof References>(kind: Kind, id: number, item: References[Kind][string]) =>
    setReferences((current) => ({ ...current, [kind]: { ...current[kind], [id]: item } }));
  return (
    <FieldContext.Provider value={{ references, addReference, showsKeys: options.showsKeys ?? false, conditionValues: {}, isReadOnly: options.isReadOnly }}>
      <FieldFrame
        field={field}
        value={value}
        problem={options.problem}
        website={options.website}
        onChange={(next) => {
          setValue(next);
          onChange(next);
        }}
      />
    </FieldContext.Provider>
  );
};

export const fieldsStart = { siteName: 'Example', canUpload: true, uploadLimit: 8_000_000, collections: [], singles: [] } as unknown as StartData;

export const renderField = (field: Field | SubField, initial: unknown, options: HarnessOptions = {}) => {
  const onChange = vi.fn();
  const router = createMemoryRouter([
    { element: <Outlet context={fieldsStart} />, children: [{ path: '/', element: <Harness field={field} initial={initial} onChange={onChange} options={options} /> }] },
  ]);
  const view = renderWithApp(<RouterProvider router={router} />);
  return { onChange, lastValue: () => onChange.mock.lastCall?.[0], ...view };
};
