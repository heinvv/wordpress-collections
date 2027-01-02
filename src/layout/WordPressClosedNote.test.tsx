import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { fakeApi } from '../test/fakeApi';
import { renderWithApp } from '../test/render';
import { WordPressClosedNote } from './WordPressClosedNote';

describe('WordPressClosedNote', () => {
  it('explains once why wp-admin is closed, and remembers it was seen', async () => {
    const api = fakeApi();
    api.answer('POST /start/wordpress-closed-note', 200, { ok: true });
    const { user } = renderWithApp(<WordPressClosedNote />);
    expect(screen.getByRole('note', { name: 'Your work is here now' })).toHaveTextContent('wp-admin is closed for your role.');

    await user.click(screen.getByRole('button', { name: 'Got it' }));

    expect(screen.queryByRole('note')).not.toBeInTheDocument();
    expect(api.routes()).toContain('POST /start/wordpress-closed-note');
  });
});
