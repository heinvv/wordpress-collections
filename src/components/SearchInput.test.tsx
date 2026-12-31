import { act, fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { renderWithApp } from '../test/render';
import { SearchInput } from './SearchInput';

describe('SearchInput', () => {
  it('searches once the person stops typing', () => {
    vi.useFakeTimers();
    const onSearch = vi.fn();
    renderWithApp(<SearchInput label="Search files" value="" onSearch={onSearch} />);
    fireEvent.change(screen.getByLabelText('Search files'), { target: { value: 'su' } });
    act(() => vi.advanceTimersByTime(200));
    fireEvent.change(screen.getByLabelText('Search files'), { target: { value: 'sun' } });
    act(() => vi.advanceTimersByTime(299));
    expect(onSearch).not.toHaveBeenCalled();
    act(() => vi.advanceTimersByTime(1));
    expect(onSearch).toHaveBeenCalledExactlyOnceWith('sun');
    vi.useRealTimers();
  });

  it('shows a new value from outside without searching again', () => {
    vi.useFakeTimers();
    const onSearch = vi.fn();
    const { rerender } = renderWithApp(<SearchInput label="Search" value="old" onSearch={onSearch} />);
    rerender(<SearchInput label="Search" value="new" onSearch={onSearch} />);
    act(() => vi.advanceTimersByTime(500));
    expect(screen.getByLabelText('Search')).toHaveValue('new');
    expect(onSearch).not.toHaveBeenCalled();
    vi.useRealTimers();
  });
});
