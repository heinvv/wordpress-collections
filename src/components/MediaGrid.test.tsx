import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { makeMediaFile } from '../test/componentsHarness';
import { renderWithApp } from '../test/render';
import { MediaGrid } from './MediaGrid';

describe('MediaGrid', () => {
  const sunset = makeMediaFile();
  const video = makeMediaFile({ id: 2, fileName: 'talk.mp4', isImage: false, mime: 'video/mp4', thumbnail: null });
  const pdf = makeMediaFile({ id: 3, fileName: 'menu.pdf', isImage: false, mime: 'application/pdf', thumbnail: null });

  it('shows each file and tells which one is chosen', async () => {
    const onChoose = vi.fn();
    const { user } = renderWithApp(<MediaGrid files={[sunset, video, pdf]} onChoose={onChoose} />);
    expect(screen.getByRole('img', { name: 'A sunset' })).toHaveAttribute('src', sunset.thumbnail);
    expect(screen.getByText('talk.mp4')).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: /menu\.pdf/ }));
    expect(onChoose).toHaveBeenCalledWith(pdf);
    expect(screen.getByRole('button', { name: /menu\.pdf/ })).not.toHaveAttribute('aria-pressed');
  });

  it('numbers the picked files in the order they were picked', () => {
    renderWithApp(<MediaGrid files={[sunset, video, pdf]} pickedIds={[3, 1]} onChoose={vi.fn()} />);
    expect(screen.getByRole('button', { name: /menu\.pdf/ })).toHaveAttribute('aria-pressed', 'true');
    expect(screen.getByRole('button', { name: /menu\.pdf/ })).toHaveTextContent('1');
    expect(screen.getByRole('button', { name: /sunset/ })).toHaveTextContent('2');
    expect(screen.getByRole('button', { name: /talk/ })).toHaveAttribute('aria-pressed', 'false');
  });

  it('marks picked files without a number when their order does not matter', () => {
    renderWithApp(<MediaGrid files={[sunset]} pickedIds={[1]} isUnordered onChoose={vi.fn()} />);
    expect(screen.getByRole('button', { name: /sunset/ })).not.toHaveTextContent('1');
  });

  it('shows why a file cannot be chosen, and does not let it be', () => {
    renderWithApp(<MediaGrid files={[sunset, pdf]} onChoose={vi.fn()} reasonNotToChoose={(file) => (file.id === 3 ? 'Only jpg' : null)} />);
    expect(screen.getByRole('button', { name: /menu\.pdf/ })).toBeDisabled();
    expect(screen.getByRole('button', { name: /menu\.pdf/ })).toHaveTextContent('Only jpg');
    expect(screen.getByRole('button', { name: /sunset/ })).toBeEnabled();
  });
});
