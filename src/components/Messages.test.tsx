import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { renderWithApp } from '../test/render';
import { MessageProvider, useMessages } from './Messages';

const Teller = ({ problem }: { problem: unknown }) => {
  const { tell, tellProblem } = useMessages();
  return (
    <>
      <button type="button" onClick={() => tell('Saved.')}>
        Tell
      </button>
      <button type="button" onClick={() => tellProblem(problem)}>
        Tell problem
      </button>
    </>
  );
};

describe('MessageProvider', () => {
  it('tells good news', async () => {
    const { user } = renderWithApp(
      <MessageProvider>
        <Teller problem="" />
      </MessageProvider>,
    );
    await user.click(screen.getByRole('button', { name: 'Tell' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('Saved.');
  });

  it('tells the message of an error, or the problem itself, and can be closed', async () => {
    const { user, rerender } = renderWithApp(
      <MessageProvider>
        <Teller problem={new Error('Not saved.')} />
      </MessageProvider>,
    );
    await user.click(screen.getByRole('button', { name: 'Tell problem' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('Not saved.');

    rerender(
      <MessageProvider>
        <Teller problem="Something odd" />
      </MessageProvider>,
    );
    await user.click(screen.getByRole('button', { name: 'Tell problem' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('Something odd');
    await user.click(screen.getByRole('button', { name: 'Close' }));
    await vi.waitFor(() => expect(screen.queryByRole('alert')).not.toBeInTheDocument());
  });

  it('does nothing without a provider', async () => {
    const { user } = renderWithApp(<Teller problem="x" />);
    await user.click(screen.getByRole('button', { name: 'Tell' }));
    expect(screen.queryByRole('alert')).not.toBeInTheDocument();
  });
});
