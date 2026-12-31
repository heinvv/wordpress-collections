import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { renderWithApp } from '../test/render';
import { ConfirmDialog } from './ConfirmDialog';

describe('ConfirmDialog', () => {
  it('confirms or cancels', async () => {
    const onConfirm = vi.fn();
    const onCancel = vi.fn();
    const { user } = renderWithApp(<ConfirmDialog isOpen title="Remove it?" text="It goes to the trash." confirmLabel="Remove" onConfirm={onConfirm} onCancel={onCancel} />);
    expect(screen.getByRole('dialog', { name: 'Remove it?' })).toHaveTextContent('It goes to the trash.');
    await user.click(screen.getByRole('button', { name: 'Remove' }));
    await user.click(screen.getByRole('button', { name: 'Cancel' }));
    expect(onConfirm).toHaveBeenCalledOnce();
    expect(onCancel).toHaveBeenCalledOnce();
  });

  it('can name the way back differently', () => {
    renderWithApp(<ConfirmDialog isOpen title="Leave?" text="Changes are lost." confirmLabel="Leave" cancelLabel="Stay" isRisky onConfirm={vi.fn()} onCancel={vi.fn()} />);
    expect(screen.getByRole('button', { name: 'Stay' })).toBeInTheDocument();
  });
});
