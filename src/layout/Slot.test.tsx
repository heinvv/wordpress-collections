import { screen } from '@testing-library/react';
import { createMemoryRouter, Outlet, RouterProvider } from 'react-router';
import { afterEach, describe, expect, it } from 'vitest';
import { config } from '../api';
import { registerSlot, type SlotProps } from '../extensions';
import { makeStart } from '../test/layoutFixtures';
import { renderWithApp } from '../test/render';
import { PageSlot, Slot } from './Slot';

const Greeting = ({ slot, siteName, person, canAdminister, collection, entry }: SlotProps) => (
  <p>
    {`Hello ${person.name} on ${siteName} in ${slot}`}
    {canAdminister ? ' as admin' : ''}
    {collection ? ` for ${collection}` : ''}
    {entry ? ` editing ${entry.title}` : ''}
  </p>
);

afterEach(() => {
  config.slots = undefined;
});

describe('Slot', () => {
  it('shows nothing when no one added anything', () => {
    const { container } = renderWithApp(<Slot name="footer" start={makeStart()} wrap={(content) => <footer>{content}</footer>} />);
    expect(container).toBeEmptyDOMElement();
  });

  it('shows the HTML added in PHP, inside its wrapper', () => {
    config.slots = { header: ['<strong>Festival week</strong>', '<em>Tickets open</em>'] };
    renderWithApp(<Slot name="header" start={makeStart()} wrap={(content) => <aside aria-label="Header">{content}</aside>} />);
    const area = screen.getByRole('complementary', { name: 'Header' });
    expect(area).toHaveTextContent('Festival weekTickets open');
    expect(area.querySelector('[data-slot="header"]')).not.toBeNull();
  });

  it('gives components from add-ons who is looking, and sorts all pieces by priority', () => {
    config.slots = { 'entry.top': ['<p>From PHP</p>'] };
    registerSlot('entry.top', Greeting, { priority: 5 });
    renderWithApp(
      <Slot
        name="entry.top"
        start={makeStart({ canAdminister: true })}
        collection="event"
        entry={{ kind: 'entry', id: '5', title: 'Concert', state: 'unchanged', values: {}, isDirty: false }}
      />,
    );
    const pieces = screen.getAllByText(/./, { selector: 'p' });
    expect(pieces.map((piece) => piece.textContent)).toEqual(['Hello Ann Editor on Harbour Festival in entry.top as admin for event editing Concert', 'From PHP']);
  });

  it('shows a slot inside a page with the start data of the shell', async () => {
    registerSlot('review.top', Greeting);
    const router = createMemoryRouter([{ element: <Outlet context={makeStart()} />, children: [{ path: '/', element: <PageSlot name="review.top" isInline /> }] }]);
    renderWithApp(<RouterProvider router={router} />);
    expect(await screen.findByText('Hello Ann Editor on Harbour Festival in review.top')).toBeInTheDocument();
  });
});
