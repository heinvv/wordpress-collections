import { createEvent, fireEvent, screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { makeSetupField } from '../test/adminFixtures';
import { renderWithApp } from '../test/render';
import type { SetupField } from './adminApi';
import { FormEditor } from './FormEditor';

const fields = [
  makeSetupField('core:post_title', 'Title', { fixed: true, listable: false, source: 'WordPress' }),
  makeSetupField('acf:price', 'Price', { type: 'number', inList: true, group: 'Product details' }),
  makeSetupField('acf:origin', 'Origin', { custom: 'Country of origin', group: 'Product details' }),
  makeSetupField('acf:care', 'Care', { type: 'textarea', inForm: false, group: 'Home page', where: 'Page is Home' }),
  makeSetupField('acf:story', 'Story', { type: 'wysiwyg', group: 'Home page', where: 'Page is Home', readOnly: true }),
  makeSetupField('core:featured_image', 'Featured image', { type: 'image', place: 'aside', listable: false }),
  makeSetupField('acf:sale', 'On sale', { type: 'true false', place: 'aside' }),
];

const seoFields = [makeSetupField('yoast:title', 'SEO title', { place: 'seo', source: 'Yoast SEO' }), makeSetupField('yoast:metadesc', 'Meta description', { place: 'seo', type: 'textarea' })];

const entries = [
  { id: 1, title: 'Home' },
  { id: 2, title: 'About us' },
];

const sample = [
  { id: 1, title: 'Home', edited: '2 days ago', values: { 'acf:price': '12', 'acf:origin': 'Kenya' } },
  { id: 2, title: 'About us', edited: '1 hour ago', values: { 'acf:price': '', 'acf:origin': '' } },
];

const Editor = ({
  start = fields,
  hasAside = true,
  showsTabs,
  onFields = () => undefined,
  withEntries = false,
  only,
}: {
  start?: SetupField[];
  hasAside?: boolean;
  showsTabs?: boolean;
  onFields?: (fields: SetupField[]) => void;
  withEntries?: boolean;
  only?: string[] | null;
}) => {
  const [shown, setShown] = useState(start);
  const [entry, setEntry] = useState<{ id: number; title: string } | null>(null);
  const change = (next: SetupField[]) => (setShown(next), onFields(next));
  return withEntries ? (
    <FormEditor fields={shown} hasAside={hasAside} showsTabs={showsTabs} onChange={change} entries={entries} entry={entry} onEntry={setEntry} only={entry ? (only ?? null) : null} collectionLabel="Pages" sample={sample} />
  ) : (
    <FormEditor fields={shown} hasAside={hasAside} showsTabs={showsTabs} onChange={change} collectionLabel="Pages" sample={sample} />
  );
};

const column = (name: string) => within(screen.queryByRole('group', { name }) ?? screen.getByRole('list', { name }));
const namesIn = (name: string) => column(name).queryAllByRole('listitem').map((item) => within(item).getAllByRole('button')[0].textContent);
const button = (name: string) => screen.getByRole('button', { name });

describe('FormEditor', () => {
  it('shows the form and the side column, with the hidden fields apart', () => {
    renderWithApp(<Editor />);
    expect(namesIn('Form')).toEqual(['Title', 'Price', 'Country of origin', 'Story']);
    expect(namesIn('Side column')).toEqual(['Featured image', 'On sale']);
    expect(button('Show Care in the form')).toBeInTheDocument();
  });

  it('keeps everything in one column without a side column', () => {
    renderWithApp(<Editor start={fields.map((field) => ({ ...field, place: 'main' }))} hasAside={false} />);
    expect(screen.queryByRole('list', { name: 'Side column' })).not.toBeInTheDocument();
    expect(screen.queryByText('The list of Pages')).not.toBeInTheDocument();
    expect(screen.queryByRole('button', { name: /^In list/ })).not.toBeInTheDocument();
    expect(button('Show Care in the form')).toBeInTheDocument();
  });

  it('says a field is renamed, and is read-only', () => {
    renderWithApp(<Editor />);
    expect(screen.getByText('was Origin')).toBeInTheDocument();
    const story = column('Form').getAllByRole('listitem')[3];
    expect(story).toHaveTextContent('Read-only here');
  });

  it('says which field group a field comes from when there are several', () => {
    renderWithApp(<Editor />);
    const [, price, , story] = column('Form').getAllByRole('listitem');
    expect(price).toHaveTextContent('Product details');
    expect(story).toHaveTextContent('Home page, only where Page is Home');
  });

  it('leaves out the field group when there is only one', () => {
    renderWithApp(<Editor start={[makeSetupField('acf:price', 'Price', { group: 'Product details' })]} />);
    expect(screen.queryByText('Product details')).not.toBeInTheDocument();
  });

  describe('moving', () => {
    it('moves a field down and up, and says where it is', async () => {
      const { user } = renderWithApp(<Editor />);
      await user.click(button('Move Price down'));
      expect(namesIn('Form')).toEqual(['Title', 'Country of origin', 'Price', 'Story']);
      expect(screen.getByText('Price: Form, 3 of 5')).toBeInTheDocument();
      await user.click(button('Move Price up'));
      expect(namesIn('Form')).toEqual(['Title', 'Price', 'Country of origin', 'Story']);
    });

    it('moves the last field of the form into the side column, and back', async () => {
      const { user } = renderWithApp(<Editor />);
      await user.click(button('Move Story down'));
      expect(namesIn('Side column')).toEqual(['Story', 'Featured image', 'On sale']);
      expect(screen.getByText('Story: Side column, 1 of 3')).toBeInTheDocument();
      await user.click(button('Move Story up'));
      expect(namesIn('Form')).toContain('Story');
    });

    it('steps past a hidden field', async () => {
      const { user } = renderWithApp(<Editor start={fields.map((field) => ({ ...field, group: '' }))} />);
      await user.click(button('Move Story up'));
      expect(namesIn('Form')).toEqual(['Title', 'Price', 'Story', 'Country of origin']);
    });

    it('keeps tab fields on their tab', async () => {
      const { user } = renderWithApp(<Editor start={[...fields, ...seoFields]} />);
      await user.click(button('Move SEO title up'));
      expect(namesIn('SEO tab')).toEqual(['SEO title', 'Meta description']);
      await user.click(button('Move SEO title down'));
      expect(namesIn('SEO tab')).toEqual(['Meta description', 'SEO title']);
    });

    it('leaves out tab fields when tabs are not shown', () => {
      renderWithApp(<Editor start={[...fields, ...seoFields]} showsTabs={false} />);
      expect(screen.queryByRole('list', { name: 'SEO tab' })).not.toBeInTheDocument();
    });

    it('drags a field by its handle onto another one', () => {
      const onFields = vi.fn();
      renderWithApp(<Editor onFields={onFields} />);
      const [, price, , story] = column('Form').getAllByRole('listitem');
      const handle = price.querySelector('[aria-hidden]') as HTMLElement;
      fireEvent.pointerDown(handle);
      expect(price).toHaveAttribute('draggable', 'true');
      fireEvent.dragStart(price, { dataTransfer: { setData: vi.fn(), effectAllowed: '' } });
      vi.spyOn(story, 'getBoundingClientRect').mockReturnValue({ top: 0, height: 100 } as DOMRect);
      fireEvent(story, Object.assign(createEvent.dragOver(story), { clientY: 80 }));
      fireEvent.drop(screen.getByRole('list', { name: 'Form' }));

      expect(namesIn('Form')).toEqual(['Title', 'Country of origin', 'Story', 'Price']);
      expect(screen.getByText('Price: Form, 5 of 5')).toBeInTheDocument();
    });

    it('drags a field onto an empty column', () => {
      renderWithApp(<Editor start={fields.filter((field) => field.place === 'main')} />);
      const price = column('Form').getAllByRole('listitem')[1];
      fireEvent.pointerDown(price.querySelector('[aria-hidden]') as HTMLElement);
      fireEvent.dragStart(price, { dataTransfer: { setData: vi.fn(), effectAllowed: '' } });
      fireEvent.dragOver(screen.getByText('Drag a field here'));
      fireEvent.dragEnd(column('Side column').getByRole('listitem'));

      expect(namesIn('Side column')).toEqual(['Price']);
      expect(screen.getByText('Price: Side column, 1 of 1')).toBeInTheDocument();
    });

    it('ignores dragging over a field when nothing is dragged', () => {
      const onFields = vi.fn();
      renderWithApp(<Editor onFields={onFields} />);
      fireEvent.dragOver(column('Form').getAllByRole('listitem')[1]);
      fireEvent.dragOver(screen.getByText('Side column'));
      expect(onFields).not.toHaveBeenCalled();
    });
  });

  describe('rows', () => {
    const rowFields = [
      makeSetupField('core:post_title', 'Title', { fixed: true, listable: false }),
      makeSetupField('acf:city', 'City', { width: 'half' }),
      makeSetupField('acf:country', 'Country', { width: 'half' }),
      makeSetupField('acf:notes', 'Notes', { type: 'textarea' }),
      makeSetupField('acf:story', 'Story', { type: 'wysiwyg' }),
    ];

    it('shows fields of half a row next to each other in a row of two columns', () => {
      renderWithApp(<Editor start={rowFields} />);
      expect(screen.getAllByText('Row of 2 columns')).toHaveLength(1);
      expect(screen.queryByText('Drop a field')).not.toBeInTheDocument();
    });

    it('changes a width from the keyboard and says it', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={rowFields} onFields={onFields} />);
      await user.click(button('Width and heading of Notes'));
      await user.click(screen.getByRole('menuitem', { name: 'Half a row' }));
      expect(onFields.mock.lastCall?.[0].find((field: SetupField) => field.id === 'acf:notes').width).toBe('half');
      expect(screen.getByText('Notes: Half a row')).toBeInTheDocument();
      expect(screen.getByText('Drop a field')).toBeInTheDocument();
    });

    it('offers no width for the title and a wysiwyg, which take a whole row', async () => {
      const { user } = renderWithApp(<Editor start={rowFields} />);
      await user.click(button('Width and heading of Story'));
      expect(screen.queryByRole('menuitem', { name: 'Half a row' })).not.toBeInTheDocument();
      expect(screen.getByRole('menuitem', { name: 'New heading' })).toBeInTheDocument();
    });

    it('adds an empty row and drops a field into it', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={rowFields} onFields={onFields} />);
      await user.click(button('Add row'));
      await user.click(screen.getByRole('menuitem', { name: 'Row of 3 columns' }));
      expect(screen.getAllByText('Drop a field')).toHaveLength(3);
      const notes = column('Form').getAllByRole('listitem')[3];
      fireEvent.pointerDown(notes.querySelector('[aria-hidden]') as HTMLElement);
      fireEvent.dragStart(notes, { dataTransfer: { setData: vi.fn(), effectAllowed: '' } });
      fireEvent.dragOver(screen.getAllByText('Drop a field')[0]);
      fireEvent.dragEnd(notes);
      const sent = onFields.mock.lastCall?.[0] as SetupField[];
      expect(sent.map((field) => field.id)).toEqual(['core:post_title', 'acf:city', 'acf:country', 'acf:story', 'acf:notes']);
      expect(sent.find((field) => field.id === 'acf:notes')?.width).toBe('third');
    });

    it('gives a field dropped next to another the width of that one', () => {
      const onFields = vi.fn();
      renderWithApp(<Editor start={rowFields} onFields={onFields} />);
      const [, city, , notes] = column('Form').getAllByRole('listitem');
      fireEvent.pointerDown(notes.querySelector('[aria-hidden]') as HTMLElement);
      fireEvent.dragStart(notes, { dataTransfer: { setData: vi.fn(), effectAllowed: '' } });
      vi.spyOn(city, 'getBoundingClientRect').mockReturnValue({ left: 0, width: 100 } as DOMRect);
      fireEvent(city, Object.assign(createEvent.dragOver(city), { clientX: 80 }));
      const sent = onFields.mock.lastCall?.[0] as SetupField[];
      expect(sent.map((field) => field.id)).toEqual(['core:post_title', 'acf:city', 'acf:notes', 'acf:country', 'acf:story']);
      expect(sent.find((field) => field.id === 'acf:notes')?.width).toBe('half');
    });
  });

  describe('headings', () => {
    const sectionFields = [
      makeSetupField('core:post_title', 'Title', { fixed: true, listable: false }),
      makeSetupField('acf:size', 'Size', { type: 'textarea', section: 'Details' }),
      makeSetupField('acf:colour', 'Colour', { type: 'textarea', section: 'Details' }),
      makeSetupField('acf:stock', 'Stock', { type: 'textarea', section: 'Shop' }),
    ];
    const headings = () => screen.queryAllByRole('button', { name: /^Rename the heading/ }).map((heading) => heading.textContent);

    it('shows the headings from ACF above their fields', () => {
      renderWithApp(<Editor start={sectionFields} />);
      expect(headings()).toEqual(['Details', 'Shop']);
    });

    it('moves a field under the next heading with its arrow, and says it', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      await user.click(button('Move Colour down'));
      expect(onFields.mock.lastCall?.[0].find((field: SetupField) => field.id === 'acf:colour').section).toBe('Shop');
      expect(screen.getByText('Colour is under the heading Shop')).toBeInTheDocument();
    });

    it('renames a heading for all its fields', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      await user.click(button('Rename the heading Details'));
      const input = screen.getByRole('textbox', { name: 'Heading Details' });
      await user.clear(input);
      await user.type(input, 'Sizes{Enter}');
      const sent = onFields.mock.lastCall?.[0] as SetupField[];
      expect(sent.filter((field) => field.section === 'Sizes').map((field) => field.id)).toEqual(['acf:size', 'acf:colour']);
      expect(headings()).toEqual(['Sizes', 'Shop']);
    });

    it('puts a field under another heading, or a new one, from its menu', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      await user.click(button('Width and heading of Stock'));
      await user.click(screen.getByRole('menuitem', { name: 'Details' }));
      expect(headings()).toEqual(['Details']);
      await user.click(button('Width and heading of Size'));
      await user.click(screen.getByRole('menuitem', { name: 'New heading' }));
      expect(screen.getByRole('textbox', { name: 'Heading New heading' })).toHaveFocus();
      expect(onFields.mock.lastCall?.[0].find((field: SetupField) => field.id === 'acf:size').section).toBe('New heading');
    });

    it('puts a field at the end of the heading it goes under', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      await user.click(button('Width and heading of Size'));
      await user.click(screen.getByRole('menuitem', { name: 'Shop' }));
      expect((onFields.mock.lastCall?.[0] as SetupField[]).map((field) => field.id)).toEqual(['core:post_title', 'acf:colour', 'acf:stock', 'acf:size']);
    });

    it('keeps the heading when renaming is cancelled with Escape', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      await user.click(button('Rename the heading Details'));
      await user.type(screen.getByRole('textbox', { name: 'Heading Details' }), ' and more{Escape}');
      expect(headings()).toEqual(['Details', 'Shop']);
      expect(onFields).not.toHaveBeenCalled();
    });

    it('takes a field from under its heading with No heading in its menu', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      await user.click(button('Width and heading of Stock'));
      await user.click(screen.getByRole('menuitem', { name: 'No heading' }));
      expect(onFields.mock.lastCall?.[0].find((field: SetupField) => field.id === 'acf:stock').section).toBe('');
      expect(headings()).toEqual(['Details']);
    });

    it('closes the menu of a field with Escape', async () => {
      const { user } = renderWithApp(<Editor start={sectionFields} />);
      await user.click(button('Width and heading of Stock'));
      await user.keyboard('{Escape}');
      expect(screen.queryByRole('menu')).not.toBeInTheDocument();
    });

    it('drags a field onto a heading, to go under it', () => {
      const onFields = vi.fn();
      renderWithApp(<Editor start={sectionFields} onFields={onFields} />);
      const stock = screen.getAllByRole('listitem').find((item) => item.textContent?.includes('Stock')) as HTMLElement;
      const handle = stock.querySelector('[aria-hidden]') as HTMLElement;
      fireEvent.pointerDown(handle);
      fireEvent.dragStart(stock, { dataTransfer: { setData: vi.fn(), effectAllowed: '' } });
      fireEvent.dragOver(button('Rename the heading Details'));
      fireEvent.dragEnd(stock);
      fireEvent.pointerUp(handle);

      const sent = onFields.mock.lastCall?.[0] as SetupField[];
      expect(sent.find((field) => field.id === 'acf:stock')?.section).toBe('Details');
      expect(sent.map((field) => field.id)).toEqual(['core:post_title', 'acf:stock', 'acf:size', 'acf:colour']);
    });

    it('uses the field groups as headings when there are several, as the form does', () => {
      renderWithApp(<Editor />);
      expect(headings()).toEqual(['Product details', 'Home page']);
    });
  });

  describe('showing and naming', () => {
    it('hides a field and shows it again, but never the title', async () => {
      const { user } = renderWithApp(<Editor />);
      await user.click(button('Hide Price from the form'));
      expect(namesIn('Form')).not.toContain('Price');
      expect(screen.getByText('Price is hidden from the form')).toBeInTheDocument();
      await user.click(button('Show Price in the form'));
      expect(namesIn('Form')).toContain('Price');
      expect(screen.queryByRole('button', { name: 'Hide Title from the form' })).not.toBeInTheDocument();
    });

    it('renames a field in Collections', async () => {
      const onFields = vi.fn();
      const { user } = renderWithApp(<Editor onFields={onFields} />);
      await user.click(button('Rename Price'));
      await user.type(screen.getByRole('textbox', { name: 'Label of Price in Collections' }), 'Price in euros{Enter}');
      expect(button('Rename Price in euros')).toBeInTheDocument();
      expect(screen.getByText('was Price')).toBeInTheDocument();
      expect(onFields.mock.lastCall?.[0].find((field: SetupField) => field.id === 'acf:price').custom).toBe('Price in euros');
    });

    it('stops renaming on Escape or when leaving the field', async () => {
      const { user } = renderWithApp(<Editor />);
      await user.click(button('Rename Price'));
      await user.keyboard('{Escape}');
      expect(screen.queryByRole('textbox')).not.toBeInTheDocument();
      await user.click(button('Rename Price'));
      await user.tab();
      expect(screen.queryByRole('textbox')).not.toBeInTheDocument();
    });

    it('shows where a field comes from', async () => {
      const { user } = renderWithApp(<Editor />);
      await user.click(button('Details of Story'));
      const details = screen.getByRole('presentation');
      expect(details).toHaveTextContent('Story');
      expect(details).toHaveTextContent('story');
      expect(details).toHaveTextContent('wysiwyg');
      expect(details).toHaveTextContent('Home page, only where Page is Home');
    });

    it('closes the details and the Add row menu with Escape', async () => {
      const { user } = renderWithApp(<Editor />);
      await user.click(button('Details of Story'));
      await user.keyboard('{Escape}');
      expect(screen.queryByRole('presentation')).not.toBeInTheDocument();
      await user.click(button('Add row'));
      await user.keyboard('{Escape}');
      expect(screen.queryByRole('menu')).not.toBeInTheDocument();
    });
  });

  describe('the list', () => {
    const openList = async (user: { click: (element: Element) => Promise<void> }) => user.click(screen.getByRole('tab', { name: 'List' }));
    const chip = (name: string) => within(screen.getByRole('group', { name: 'Columns' })).getByRole('button', { name });

    it('puts the form and the list on two tabs', async () => {
      const { user } = renderWithApp(<Editor />);
      expect(screen.getByRole('tab', { name: 'Form' })).toHaveAttribute('aria-selected', 'true');
      expect(screen.queryByRole('table')).not.toBeInTheDocument();
      await openList(user);
      expect(screen.getByRole('tabpanel')).toContainElement(screen.getByRole('table', { name: 'The list of Pages' }));
      expect(screen.queryByRole('list', { name: 'Form' })).not.toBeInTheDocument();
    });

    it('turns a column on and off with its chip, and takes it out from its header', async () => {
      const { user } = renderWithApp(<Editor />);
      await openList(user);
      await user.click(chip('Story'));
      expect(chip('Story')).toHaveAttribute('aria-pressed', 'true');
      await user.click(screen.getByRole('button', { name: 'Take Price out of the list' }));
      expect(chip('Price')).toHaveAttribute('aria-pressed', 'false');
    });

    it('offers a chip only for fields that can be a column', async () => {
      const { user } = renderWithApp(<Editor />);
      await openList(user);
      const chips = within(screen.getByRole('group', { name: 'Columns' })).getAllByRole('button').map((button) => button.textContent);
      expect(chips).not.toContain('Title');
      expect(chips).not.toContain('Featured image');
    });

    it('shows the list as it shows in Collections, with sample rows', async () => {
      const { user } = renderWithApp(<Editor />);
      await openList(user);
      const list = within(screen.getByRole('table', { name: 'The list of Pages' }));
      expect(list.getAllByRole('columnheader').map((header) => header.textContent)).toEqual(['Name', 'Price', 'Last edited']);
      expect(list.getByRole('rowheader', { name: 'Home' }).closest('tr')).toHaveTextContent('Home122 days ago');
      expect(list.getByRole('rowheader', { name: 'About us' }).closest('tr')).toHaveTextContent('About us—1 hour ago');

      await user.click(chip('Country of origin'));

      expect(list.getAllByRole('columnheader').map((header) => header.textContent)).toEqual(['Name', 'Price', 'Country of origin', 'Last edited']);
      expect(list.getByRole('rowheader', { name: 'Home' }).closest('tr')).toHaveTextContent('Kenya');
    });

    it('has no list tab for a collection without a list', () => {
      renderWithApp(<Editor hasAside={false} />);
      expect(screen.queryByRole('tab')).not.toBeInTheDocument();
      expect(screen.getByRole('list', { name: 'Form' })).toBeInTheDocument();
    });
  });

  describe('the form of one entry', () => {
    it('shows every field until one entry is found and chosen', async () => {
      const { user } = renderWithApp(<Editor withEntries only={fields.map((field) => field.id).filter((id) => id !== 'acf:story' && id !== 'acf:care')} />);
      expect(screen.getByRole('button', { name: 'Every field' })).toHaveAttribute('aria-pressed', 'true');
      expect(screen.queryByRole('combobox')).not.toBeInTheDocument();

      await user.click(screen.getByRole('button', { name: 'One entry' }));
      const search = screen.getByRole('combobox', { name: 'Entry to see the form of' });
      expect(search).toHaveFocus();
      await user.type(search, 'abo');
      await user.click(screen.getByRole('option', { name: 'About us' }));

      expect(namesIn('Form')).toEqual(['Title', 'Price', 'Country of origin']);
      expect(screen.queryByRole('button', { name: 'Show Care in the form' })).not.toBeInTheDocument();
      const frame = screen.getByRole('region', { name: 'The form of About us' });
      expect(frame).toHaveTextContent('Pages›About usAs it shows in Collections when editing About us');
      expect(screen.getByText('Not on About us: Story. Choose Every field to arrange the fields of all pages. The order and labels are the same for all.')).toBeInTheDocument();

      await user.click(screen.getByRole('button', { name: 'Every field' }));
      expect(screen.queryByRole('region', { name: 'The form of About us' })).not.toBeInTheDocument();
      expect(screen.queryByRole('combobox')).not.toBeInTheDocument();
    });

    it('asks for entries as people type when the server searches', async () => {
      const onSearchEntries = vi.fn();
      const { user } = renderWithApp(<FormEditor fields={fields} hasAside onChange={() => undefined} entries={[{ id: 1, title: 'Home' }]} onEntry={() => undefined} onSearchEntries={onSearchEntries} />);
      await user.click(screen.getByRole('button', { name: 'One entry' }));
      await user.type(screen.getByRole('combobox', { name: 'Entry to see the form of' }), 'sp');
      expect(onSearchEntries).toHaveBeenLastCalledWith('sp');
      expect(screen.getByRole('option', { name: 'Home' })).toBeInTheDocument();
    });
  });

  describe('fields with fields inside', () => {
    it('draws a group, a repeater and flexible content as the form does', () => {
      renderWithApp(
        <Editor
          start={[
            makeSetupField('acf:address', 'Address', {
              type: 'group',
              subFields: [
                { label: 'Street', type: 'text' },
                { label: 'Location', type: 'group', subFields: [{ label: 'Lat', type: 'number' }] },
              ],
            }),
            makeSetupField('acf:openings', 'Opening hours', { type: 'repeater', subFields: [{ label: 'Day', type: 'select' }] }),
            makeSetupField('acf:sections', 'Sections', {
              type: 'flexible content',
              layouts: [{ label: 'Photo', subFields: [{ label: 'Image', type: 'image' }] }],
            }),
          ]}
        />,
      );
      expect(screen.getByRole('group', { name: 'Fields inside Address' })).toHaveTextContent('Street');
      expect(screen.getByRole('group', { name: 'Fields inside Address' })).not.toHaveTextContent('Add row');
      expect(screen.getByRole('group', { name: 'Fields inside Location' })).toHaveTextContent('Lat');
      expect(screen.getByRole('group', { name: 'Fields inside Opening hours' })).toHaveTextContent('Add row');
      expect(screen.getByRole('group', { name: 'Fields inside Sections' })).toHaveTextContent('Photo');
      expect(screen.getByRole('group', { name: 'Fields inside Sections' })).toHaveTextContent('Add row');
    });
  });
});
