import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderWithApp } from '../test/render';
import type { SignInPageData } from './signInConfig';
import { SignInPage } from './SignInPage';

const makePage = (overrides: Partial<SignInPageData> = {}, settings: Partial<SignInPageData['settings']> = {}): SignInPageData => ({
  action: 'https://example.test/wp-login.php',
  field: 'wpcollections_sign_in',
  redirectTo: 'https://example.test/data/',
  login: '',
  failed: false,
  lostPasswordUrl: 'https://example.test/wp-login.php?action=lostpassword',
  site: { name: 'harbour', url: 'https://example.test/', icon: null, iconDark: null },
  settings: { enabled: true, layout: 'centred', background: 'theme', backgroundColor: '', image: 0, heading: '', text: '', headingSize: 28, font: '', ...settings },
  image: null,
  preview: false,
  ...overrides,
});

const show = (page: SignInPageData) => renderWithApp(<SignInPage page={page} fontFamily="Geist" />);

const submitted = (form: HTMLFormElement) => {
  const event = new Event('submit', { bubbles: true, cancelable: true });
  fireEvent(form, event);
  return !event.defaultPrevented;
};

describe('SignInPage', () => {
  it('posts the sign-in to WordPress with where to go next', () => {
    const { container } = show(makePage());
    const form = container.querySelector('form') as HTMLFormElement;
    expect(form).toHaveAttribute('action', 'https://example.test/wp-login.php');
    expect(form).toHaveAttribute('method', 'post');
    expect(form).toHaveFormValues({ redirect_to: 'https://example.test/data/', wpcollections_sign_in: '1', log: '', pwd: '' });
    expect(screen.getByLabelText(/Email or username/)).toHaveFocus();
    expect(submitted(form)).toBe(true);
  });

  it('welcomes with its own words, or the default ones', () => {
    show(makePage());
    expect(screen.getByText('Welcome back')).toBeInTheDocument();
    expect(screen.getByText('Sign in to edit the website’s content.')).toBeInTheDocument();
    show(makePage({}, { heading: 'Hello crew', text: 'Use your festival account.' }));
    expect(screen.getByText('Hello crew')).toBeInTheDocument();
    expect(screen.getByText('Use your festival account.')).toBeInTheDocument();
  });

  it('says when the password was not right, and keeps the login', () => {
    show(makePage({ failed: true, login: 'ann' }));
    expect(screen.getByRole('alert')).toHaveTextContent('That username or password is not right.');
    expect(screen.getByLabelText(/Email or username/)).toHaveValue('ann');
    expect(screen.getByLabelText(/Password/)).toHaveFocus();
  });

  it('links to a new password and offers to stay signed in', () => {
    show(makePage());
    expect(screen.getByRole('link', { name: 'Forgot your password?' })).toHaveAttribute('href', 'https://example.test/wp-login.php?action=lostpassword');
    expect(screen.getByRole('checkbox', { name: 'Keep me signed in' })).toHaveAttribute('value', 'forever');
  });

  it('shows the site initial without an icon, and the icons for both modes with one', () => {
    const { container } = show(makePage());
    expect(screen.getByRole('link', { name: 'harbour' })).toHaveAttribute('href', 'https://example.test/');
    expect(screen.getByText('H')).toBeInTheDocument();
    const withIcon = show(makePage({ site: { name: 'Harbour', url: '/', icon: '/light.png', iconDark: null } }));
    expect(withIcon.container.querySelector('img[data-mode="dark"]')).toHaveAttribute('src', '/light.png');
    expect(container.querySelector('img')).toBeNull();
  });

  it('does not sign in from the preview on the Appearance page', () => {
    const { container } = show(makePage({ preview: true }));
    expect(screen.getByLabelText(/Email or username/)).not.toHaveFocus();
    expect(submitted(container.querySelector('form') as HTMLFormElement)).toBe(false);
  });

  it('shows the chosen picture behind a split page', () => {
    const { container } = show(makePage({ image: 'https://example.test/harbour view.jpg' }, { layout: 'split', background: 'image' }));
    const picture = container.querySelector('[aria-hidden="true"]') as HTMLElement;
    expect(getComputedStyle(picture).backgroundImage).toBe('url("https://example.test/harbour%20view.jpg")');
  });

  it('uses the chosen colour behind the form', () => {
    const { container } = show(makePage({}, { background: 'color', backgroundColor: '#123456' }));
    expect(getComputedStyle(container.firstElementChild as HTMLElement).backgroundColor).toBe('rgb(18, 52, 86)');
  });
});
