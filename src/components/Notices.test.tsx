import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { renderWithApp } from '../test/render';
import { Empty, Loading, Problem } from './Notices';

describe('Notices', () => {
  it('says something is loading', () => {
    renderWithApp(<Loading />);
    expect(screen.getByRole('progressbar', { name: 'Loading' })).toBeInTheDocument();
  });

  it('shows the problem and offers to try again', async () => {
    const onRetry = vi.fn();
    const { user } = renderWithApp(<Problem error={new Error('The website is down.')} onRetry={onRetry} />);
    expect(screen.getByRole('alert')).toHaveTextContent('This did not loadThe website is down.');
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(onRetry).toHaveBeenCalledOnce();
  });

  it('offers no retry without a way to retry', () => {
    renderWithApp(<Problem error={new Error('Gone.')} />);
    expect(screen.queryByRole('button')).not.toBeInTheDocument();
  });

  it('shows an empty state with its text and action', () => {
    renderWithApp(<Empty title="No entries yet" text="Add the first one." action={<button type="button">Add entry</button>} />);
    expect(screen.getByRole('heading', { name: 'No entries yet' })).toBeInTheDocument();
    expect(screen.getByText('Add the first one.')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Add entry' })).toBeInTheDocument();
  });
});
