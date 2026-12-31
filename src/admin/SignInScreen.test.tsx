import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { defaultThemeSettings } from '../design/themes';
import { adminUrls, makeAppearance, makeSignIn, renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import type { AppearanceState } from './adminApi';
import { SignInScreen } from './SignInScreen';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const theme = { ...defaultThemeSettings, corners: 'round' as const };

const open = async (state: AppearanceState = makeAppearance({ theme, login: makeSignIn({ css: 'main {}' }) })) => {
  api.answer('GET /admin/appearance', 200, state);
  const rendered = renderAdmin(<SignInScreen />);
  await screen.findByRole('heading', { level: 1, name: 'Sign-in page' });
  return rendered;
};
const saveButton = () => screen.getByRole('button', { name: 'Save sign-in page' });

describe('SignInScreen', () => {
  withAdminConfig('sign-in');

  it('says when it did not load', async () => {
    api.answer('GET /admin/appearance', 500, { code: 'error', message: 'No sign-in page.' });
    renderAdmin(<SignInScreen />);
    expect(await screen.findByText('No sign-in page.')).toBeInTheDocument();
  });

  it('shows a preview and links to Appearance', async () => {
    await open();
    expect(screen.getByTitle('Preview of the sign-in page')).toHaveAttribute('src', 'https://example.test/data/sign-in?preview=1');
    expect(screen.getByRole('link', { name: 'Appearance' })).toHaveAttribute('href', adminUrls.appearance);
  });

  it('warns when code on the site changes the theme', async () => {
    await open(makeAppearance({ changedByCode: true }));
    expect(screen.getByText(/changes the theme with the wpcollections_theme filter/)).toBeInTheDocument();
  });

  it('saves the sign-in page with the theme as it is saved', async () => {
    api.answer('PUT /admin/appearance', 200, { message: 'Sign-in page saved.', kind: 'success' });
    const { user } = await open();
    expect(saveButton()).toBeDisabled();
    await user.type(screen.getByRole('textbox', { name: 'Heading' }), 'Welcome');
    expect(screen.getByRole('status')).toHaveTextContent('1 change not saved');
    await user.click(saveButton());

    expect(await screen.findByText('Sign-in page saved.')).toBeInTheDocument();
    expect(api.sent('PUT /admin/appearance')).toEqual([{ theme, login: makeSignIn({ heading: 'Welcome', css: 'main {}' }) }]);
  });

  it('keeps the saved CSS for someone who may not edit it', async () => {
    api.answer('PUT /admin/appearance', 200, { message: 'Sign-in page saved.', kind: 'success' });
    const { user } = await open(makeAppearance({ canEditCss: false, login: makeSignIn({ css: 'main {}' }) }));
    expect(screen.queryByRole('textbox', { name: 'CSS for the sign-in page' })).not.toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Split, with a picture' }));
    await user.click(saveButton());
    await screen.findByText('Sign-in page saved.');
    expect(api.sent('PUT /admin/appearance')[0]).toMatchObject({ login: { layout: 'split', css: 'main {}' } });
  });

  it('tells what went wrong when saving fails', async () => {
    api.answer('PUT /admin/appearance', 400, { code: 'invalid', message: 'Bad heading.' });
    const { user } = await open();
    await user.type(screen.getByRole('textbox', { name: 'Heading' }), 'x');
    await user.click(saveButton());
    expect(await screen.findByText('Bad heading.')).toBeInTheDocument();
  });

  it('saves when the form is sent, only with changes', async () => {
    api.answer('PUT /admin/appearance', 200, { message: 'Sign-in page saved.', kind: 'success' });
    const { user } = await open();
    const form = screen.getByRole('region', { name: 'Sign-in page' }).closest('form') as HTMLFormElement;
    fireEvent.submit(form);
    expect(api.routes()).not.toContain('PUT /admin/appearance');
    await user.type(screen.getByRole('textbox', { name: 'Heading' }), 'x');
    fireEvent.submit(form);
    expect(await screen.findByText('Sign-in page saved.')).toBeInTheDocument();
  });

  it('puts the saved settings back on Discard', async () => {
    const { user } = await open();
    await user.type(screen.getByRole('textbox', { name: 'Heading' }), 'Welcome');
    await user.click(screen.getByRole('button', { name: 'Discard' }));
    expect(screen.getByRole('textbox', { name: 'Heading' })).toHaveValue('');
    expect(screen.getByRole('status')).toHaveTextContent('All changes saved');
  });
});
