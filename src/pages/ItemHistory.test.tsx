import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderWithApp } from '../test/render';
import type { HistoryLine } from '../types';
import { ItemHistory } from './ItemHistory';

const justNow = new Date().toISOString();
const line = (action: HistoryLine['action'], labels: string[] = []): HistoryLine => ({ time: justNow, person: 'Nora', action, labels });
const lines = () => screen.getAllByRole('listitem').map((item) => item.querySelector('p')?.textContent);

describe('ItemHistory', () => {
  it('says changes will show up when there are none yet', () => {
    renderWithApp(<ItemHistory history={[]} />);
    expect(screen.getByText('Changes made here will show up in this list.')).toBeInTheDocument();
    expect(screen.queryByRole('list')).not.toBeInTheDocument();
  });

  it('describes each step with who did it and when', () => {
    renderWithApp(
      <ItemHistory
        history={[line('saved', ['Venue']), line('saved'), line('published', ['Venue', 'Room']), line('published'), line('sent'), line('discarded'), line('created')]}
      />,
    );
    expect(lines()).toEqual([
      'Changed: Venue',
      'Saved',
      'Published: Venue, Room',
      'Published',
      'Sent for review',
      'Unpublished changes discarded',
      'Entry created',
    ]);
    expect(screen.getAllByText('Nora, Just now')).toHaveLength(7);
  });

  it('names three fields and counts the rest', () => {
    renderWithApp(<ItemHistory history={[line('saved', ['Title', 'Venue', 'Room', 'Date', 'Price'])]} />);
    expect(lines()).toEqual(['Changed: Title, Venue, Room and 2 more']);
  });

  it('shows the latest eight steps only', () => {
    renderWithApp(<ItemHistory history={Array.from({ length: 10 }, () => line('saved'))} />);
    expect(screen.getAllByRole('listitem')).toHaveLength(8);
  });
});
