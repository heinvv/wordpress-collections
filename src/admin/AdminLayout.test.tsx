import { screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { adminConfig } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { useHeaderSave, type HeaderSave } from './headerSave';
import { renderWithApp } from '../test/render';
import { withAdminConfig } from '../test/adminFixtures';

const ScreenThatSaves = ({ start, onSave = () => undefined, label, canDiscard = true }: { start: HeaderSave['changes']; onSave?: () => void; label?: string; canDiscard?: boolean }) => {
  const [changes, setChanges] = useState(start);
  useHeaderSave({ changes, isSaving: false, save: onSave, discard: canDiscard ? () => setChanges(0) : undefined, label });
  return <button onClick={() => setChanges(typeof changes === 'number' ? changes + 1 : true)}>Change something</button>;
};

const bar = () => screen.getByRole('status');

describe('AdminScreen', () => {
  withAdminConfig('appearance');

  it('shows its title, intro and what comes before them', () => {
    renderWithApp(
      <AdminScreen title="Appearance" intro="How it looks." before={<a href="/back">Back</a>}>
        <p>Content</p>
      </AdminScreen>,
    );
    expect(screen.getByRole('heading', { level: 1, name: 'Appearance' })).toBeInTheDocument();
    expect(screen.getByText('How it looks.')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Back' })).toBeInTheDocument();
    expect(screen.getByText('Content')).toBeInTheDocument();
  });

  it('names the wp-admin page in the bar', () => {
    renderWithApp(<AdminScreen title="Anything">{null}</AdminScreen>);
    expect(screen.getAllByText('Appearance')[0]).toBeInTheDocument();
  });

  it('names Setup when no page is given', () => {
    delete adminConfig.screen;
    renderWithApp(<AdminScreen title="Anything">{null}</AdminScreen>);
    expect(screen.getByText('Setup')).toBeInTheDocument();
  });

  it('has no save controls for a screen that does not save', () => {
    renderWithApp(<AdminScreen title="Permissions">{null}</AdminScreen>);
    expect(screen.queryByRole('status')).not.toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'Save changes' })).not.toBeInTheDocument();
  });

  it('says everything is saved until something changes, then counts the changes', async () => {
    const { user } = renderWithApp(
      <AdminScreen title="Setup">
        <ScreenThatSaves start={0} />
      </AdminScreen>,
    );
    expect(bar()).toHaveTextContent('All changes saved');
    expect(screen.getByRole('button', { name: 'Save changes' })).toBeDisabled();

    await user.click(screen.getByRole('button', { name: 'Change something' }));
    expect(bar()).toHaveTextContent('1 change not saved');
    await user.click(screen.getByRole('button', { name: 'Change something' }));
    expect(bar()).toHaveTextContent('2 changes not saved');
    expect(screen.getByRole('button', { name: 'Save changes' })).toBeEnabled();
  });

  it('says changes are not saved without counting them', () => {
    renderWithApp(
      <AdminScreen title="Setup">
        <ScreenThatSaves start />
      </AdminScreen>,
    );
    expect(bar()).toHaveTextContent('Changes not saved');
  });

  it('saves with its own label and discards', async () => {
    const save = vi.fn();
    const { user } = renderWithApp(
      <AdminScreen title="Setup">
        <ScreenThatSaves start={2} onSave={save} label="Save setup" />
      </AdminScreen>,
    );
    await user.click(screen.getByRole('button', { name: 'Save setup' }));
    expect(save).toHaveBeenCalledTimes(1);

    await user.click(screen.getByRole('button', { name: 'Discard' }));
    expect(bar()).toHaveTextContent('All changes saved');
    expect(screen.queryByRole('button', { name: 'Discard' })).not.toBeInTheDocument();
  });

  it('offers no Discard when the screen cannot discard', () => {
    renderWithApp(
      <AdminScreen title="Setup">
        <ScreenThatSaves start={1} canDiscard={false} />
      </AdminScreen>,
    );
    expect(screen.queryByRole('button', { name: 'Discard' })).not.toBeInTheDocument();
  });

  it('asks the browser to warn before leaving with unsaved changes', async () => {
    const { user } = renderWithApp(
      <AdminScreen title="Setup">
        <ScreenThatSaves start={0} />
      </AdminScreen>,
    );
    const leave = () => {
      const event = new Event('beforeunload', { cancelable: true });
      window.dispatchEvent(event);
      return event.defaultPrevented;
    };
    expect(leave()).toBe(false);
    await user.click(screen.getByRole('button', { name: 'Change something' }));
    expect(leave()).toBe(true);
    await user.click(screen.getByRole('button', { name: 'Discard' }));
    expect(leave()).toBe(false);
  });

  it('takes the save controls away when the screen that saves goes', async () => {
    const Toggle = () => {
      const [isShown, setIsShown] = useState(true);
      return (
        <>
          <button onClick={() => setIsShown(false)}>Close part</button>
          {isShown && <ScreenThatSaves start={1} />}
        </>
      );
    };
    const { user } = renderWithApp(
      <AdminScreen title="Setup">
        <Toggle />
      </AdminScreen>,
    );
    expect(bar()).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Close part' }));
    expect(screen.queryByRole('status')).not.toBeInTheDocument();
  });
});

describe('AdminSection', () => {
  it('is a region named by its heading, with its text, aside and content', () => {
    renderWithApp(
      <AdminSection title="Roles" labelId="roles" text="Who may do what." aside={<button>Help</button>}>
        <p>Table</p>
      </AdminSection>,
    );
    const section = screen.getByRole('region', { name: 'Roles' });
    expect(within(section).getByText('Who may do what.')).toBeInTheDocument();
    expect(within(section).getByRole('button', { name: 'Help' })).toBeInTheDocument();
    expect(within(section).getByText('Table')).toBeInTheDocument();
  });
});
