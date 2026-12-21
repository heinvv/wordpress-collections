import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { isBeta, Version } from './Version';

describe('Version', () => {
  it('is beta before 1.0 only', () => {
    expect(isBeta('0.1.0')).toBe(true);
    expect(isBeta('1.0.0')).toBe(false);
    expect(isBeta('10.2.0')).toBe(false);
  });

  it('shows the version with a Beta tag before 1.0', () => {
    render(<Version version="0.1.0" />);
    expect(screen.getByText(/Version 0\.1\.0/)).toBeInTheDocument();
    expect(screen.getByText('Beta')).toBeInTheDocument();
  });

  it('shows no tag from 1.0', () => {
    render(<Version version="1.0.0" />);
    expect(screen.queryByText('Beta')).not.toBeInTheDocument();
  });
});
