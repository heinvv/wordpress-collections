import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defaultThemeSettings } from '../design/themes';
import { makeAppearance, renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import type { AppearanceState } from './adminApi';
import { AppearanceScreen } from './AppearanceScreen';
import { templateFile, templateFormat } from './templateFile';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
  window.history.replaceState(null, '', window.location.pathname);
});

const told = (message: string) => ({ message, kind: 'success' });

const open = async (state: AppearanceState = makeAppearance()) => {
  api.answer('GET /admin/appearance', 200, state);
  const rendered = renderAdmin(<AppearanceScreen />);
  await screen.findByRole('heading', { level: 1, name: 'Appearance' });
  return rendered;
};

const saveButton = () => screen.getByRole('button', { name: 'Save appearance' });
const region = (name: string) => screen.getByRole('region', { name });
const openTab = (user: { click: (element: Element) => Promise<void> }, name: string) => user.click(screen.getByRole('tab', { name }));
const savedTheme = () => (api.sent('PUT /admin/appearance')[0] as { theme: typeof defaultThemeSettings }).theme;

const catchDownloads = () => {
  const files: Blob[] = [];
  vi.stubGlobal(
    'URL',
    class extends URL {
      static createObjectURL = (blob: Blob) => (files.push(blob), 'blob:template');
      static revokeObjectURL = () => undefined;
    },
  );
  const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => undefined);
  return { files, names: () => click.mock.contexts.map((link) => (link as HTMLAnchorElement).download) };
};

describe('AppearanceScreen', () => {
  withAdminConfig('appearance');

  it('says when the appearance did not load', async () => {
    api.answer('GET /admin/appearance', 500, { code: 'error', message: 'No appearance.' });
    renderAdmin(<AppearanceScreen />);
    expect(await screen.findByText('No appearance.')).toBeInTheDocument();
  });

  it('warns when code on the site changes the theme', async () => {
    await open(makeAppearance({ changedByCode: true }));
    expect(screen.getByText(/changes the theme with the wpcollections_theme filter/)).toBeInTheDocument();
  });

  it('shows a preview, with the logo and name on a tab of their own', async () => {
    const { user } = await open();
    expect(screen.getByTitle('Preview of Collections')).toHaveAttribute('src', 'https://example.test/data/?preview=1');
    expect(screen.queryByRole('region', { name: 'Logo and name' })).toBeNull();
    await openTab(user, 'Logo and name');
    expect(region('Logo and name')).toBeInTheDocument();
    expect(window.location.hash).toBe('#brand');
  });

  it('saves a made-by card and HTML for a place in the app', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open();
    await openTab(user, 'Places in the app');
    await user.click(screen.getByRole('button', { name: 'Edit Made by card' }));
    fireEvent.change(within(region('Made by card')).getByRole('textbox', { name: 'Name' }), { target: { value: 'Studio Example' } });
    fireEvent.change(within(region('Made by card')).getByRole('textbox', { name: 'Link' }), { target: { value: 'https://studio.example' } });
    await user.click(screen.getByRole('button', { name: 'Edit Bottom of every screen' }));
    fireEvent.change(within(region('Bottom of every screen')).getByRole('textbox', { name: 'HTML' }), { target: { value: '<p>Call us</p>' } });
    expect(screen.getByRole('status')).toHaveTextContent('1 change not saved');
    await user.click(saveButton());

    expect(await screen.findByText('Appearance saved.')).toBeInTheDocument();
    expect(api.sent('PUT /admin/appearance')[0]).toMatchObject({
      slotContent: { madeBy: { name: 'Studio Example', url: 'https://studio.example', line: '', logo: 0 }, html: { footer: '<p>Call us</p>' } },
    });
  });

  it('lists every place with whether it has content, and opens one at a time', async () => {
    const { user } = await open(makeAppearance({ slotContent: { madeBy: { name: 'Studio Example', line: '', url: '', logo: 0 }, html: { header: '<p>Hello</p>' } } }));
    await openTab(user, 'Places in the app');
    const places = within(region('Places in the app')).getAllByRole('listitem');
    expect(places.map((place) => place.textContent)).toEqual([
      'Sidebar, under the site nameEmptyEdit',
      'Sidebar, at the bottomEmptyEdit',
      'Made by cardStudio ExampleEdit',
      'Top of every screenHas contentEdit',
      'Bottom of every screenEmptyEdit',
      'Above every listEmptyEdit',
      'Above every formEmptyEdit',
      'Above the Review pageEmptyEdit',
    ]);
    await user.click(screen.getByRole('button', { name: 'Edit Top of every screen' }));
    expect(within(region('Top of every screen')).getByRole('textbox', { name: 'HTML' })).toHaveValue('<p>Hello</p>');
    await user.click(screen.getByRole('button', { name: 'Edit Above every list' }));
    expect(screen.queryByRole('region', { name: 'Top of every screen' })).not.toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Close Above every list' })).toHaveAttribute('aria-expanded', 'true');
  });

  it('keeps the chosen tab in the address, and keeps changes across tabs', async () => {
    window.history.replaceState(null, '', '#places');
    const { user } = await open();
    expect(screen.getByRole('tab', { name: 'Places in the app' })).toHaveAttribute('aria-selected', 'true');
    await openTab(user, 'Custom CSS');
    expect(window.location.hash).toBe('#css');
    fireEvent.change(within(region('Custom CSS')).getByRole('textbox'), { target: { value: ':root {}' } });
    await openTab(user, 'Look');
    expect(window.location.hash).toBe('');
    await openTab(user, 'Custom CSS');
    expect(within(region('Custom CSS')).getByRole('textbox')).toHaveValue(':root {}');
  });

  it('counts the changed parts and saves the theme, brand and CSS', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open();
    expect(saveButton()).toBeDisabled();
    await user.click(screen.getByRole('button', { name: 'Round' }));
    await user.click(screen.getByRole('button', { name: 'Compact' }));
    await user.click(screen.getByRole('button', { name: 'Bold' }));
    await user.click(screen.getByRole('button', { name: 'Material, raised' }));
    await user.click(screen.getByRole('button', { name: '18 px' }));
    await user.click(screen.getByRole('button', { name: 'Serif' }));
    await openTab(user, 'Logo and name');
    await user.type(within(region('Logo and name')).getByRole('textbox', { name: 'Name' }), 'Shop');
    await openTab(user, 'Custom CSS');
    fireEvent.change(within(region('Custom CSS')).getByRole('textbox'), { target: { value: ':root {}' } });
    expect(screen.getByRole('status')).toHaveTextContent('3 changes not saved');
    await user.click(saveButton());

    expect(await screen.findByText('Appearance saved.')).toBeInTheDocument();
    expect(api.sent('PUT /admin/appearance')[0]).toMatchObject({ brand: { logo: 0, logoDark: 0, name: 'Shop' }, css: ':root {}' });
    expect(savedTheme()).toMatchObject({ corners: 'round', density: 'compact', headings: 'bold', style: 'material', textSize: 18, font: 'serif' });
  });

  it('tells what went wrong when saving fails', async () => {
    api.answer('PUT /admin/appearance', 403, { code: 'forbidden', message: 'Not allowed.' });
    const { user } = await open();
    await user.click(screen.getByRole('button', { name: 'Round' }));
    await user.click(saveButton());
    expect(await screen.findByText('Not allowed.')).toBeInTheDocument();
  });

  it('saves when the form is sent, only with changes', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open();
    const form = region('Template').closest('form') as HTMLFormElement;
    fireEvent.submit(form);
    expect(api.routes()).not.toContain('PUT /admin/appearance');
    await user.click(screen.getByRole('button', { name: 'Round' }));
    fireEvent.submit(form);
    expect(await screen.findByText('Appearance saved.')).toBeInTheDocument();
  });

  it('leaves the CSS out for someone who may not edit it', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open(makeAppearance({ canEditCss: false }));
    await user.click(screen.getByRole('button', { name: 'Round' }));
    await openTab(user, 'Custom CSS');
    expect(screen.getByText('Only people who may edit CSS on this site can change it.')).toBeInTheDocument();
    await user.click(saveButton());
    await screen.findByText('Appearance saved.');
    expect(api.sent('PUT /admin/appearance')[0]).not.toHaveProperty('css');
  });

  it('gives the sidebar its own colours', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open();
    expect(within(region('Sidebar colours')).queryByLabelText('Text in the sidebar')).toBeNull();
    await user.click(within(region('Sidebar colours')).getByRole('button', { name: 'Own colours' }));
    fireEvent.change(within(region('Sidebar colours')).getByLabelText('Text in the sidebar'), { target: { value: '#f2f3f5' } });
    await user.click(saveButton());
    await screen.findByText('Appearance saved.');
    expect(savedTheme()).toMatchObject({ sidebarColors: 'own', colors: { light: { sidebarText: '#f2f3f5' } } });
  });

  it('puts everything back on Discard', async () => {
    const { user } = await open();
    await user.click(screen.getByRole('button', { name: 'Round' }));
    await openTab(user, 'Logo and name');
    await user.type(within(region('Logo and name')).getByRole('textbox', { name: 'Name' }), 'Shop');
    await user.click(screen.getByRole('button', { name: 'Discard' }));
    expect(screen.getByRole('status')).toHaveTextContent('All changes saved');
    expect(within(region('Logo and name')).getByRole('textbox', { name: 'Name' })).toHaveValue('');
  });

  it('chooses a template, and goes back to the default look', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open();
    await user.click(within(region('Template')).getByText('Paper'));
    expect(within(region('Template')).getByRole('radio', { name: /Paper/ })).toBeChecked();
    await user.click(screen.getByRole('button', { name: 'Default look' }));
    expect(within(region('Template')).getByRole('radio', { name: /Repository/ })).toBeChecked();
    expect(saveButton()).toBeDisabled();
  });

  it('starts from the older accent setting as colours', async () => {
    api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
    const { user } = await open(makeAppearance({ theme: { ...defaultThemeSettings, accent: '#3366cc' } }));
    expect(saveButton()).toBeDisabled();
    await user.click(screen.getByRole('button', { name: 'Round' }));
    await user.click(saveButton());
    await screen.findByText('Appearance saved.');
    expect(savedTheme()).toMatchObject({ accent: '', colors: { light: { primary: '#3366cc' } } });
  });

  it('follows the colour tab in the preview', async () => {
    const { user } = await open();
    await user.click(screen.getByRole('tab', { name: 'Dark mode' }));
    expect(screen.getByRole('button', { name: 'Make dark mode from light' })).toBeInTheDocument();
  });

  describe('templates', () => {
    const saved = { id: 't1', name: 'Autumn', theme: { ...defaultThemeSettings, corners: 'square' as const }, css: 'body { color: brown; }' };

    it('saves the look as a template under a name', async () => {
      api.answer('POST /admin/appearance/templates', 200, told('Template saved.'));
      const { user } = await open();
      expect(screen.getByRole('button', { name: 'Save as template' })).toBeDisabled();
      await user.type(screen.getByRole('textbox', { name: 'Template name' }), '  Spring ');
      await user.click(screen.getByRole('button', { name: 'Save as template' }));

      expect(await screen.findByText('Template saved.')).toBeInTheDocument();
      expect(api.sent('POST /admin/appearance/templates')).toEqual([{ name: 'Spring', theme: defaultThemeSettings, css: '' }]);
    });

    it('uses a saved template, with its CSS', async () => {
      api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
      const { user } = await open(makeAppearance({ templates: [saved] }));
      await user.click(screen.getByRole('button', { name: 'Use' }));
      await openTab(user, 'Custom CSS');
      expect(within(region('Custom CSS')).getByRole('textbox')).toHaveValue('body { color: brown; }');
      await user.click(saveButton());
      await screen.findByText('Appearance saved.');
      expect(savedTheme().corners).toBe('square');
    });

    it('deletes a saved template', async () => {
      api.answer('DELETE /admin/appearance/templates/t1', 200, told('Template deleted.'));
      const { user } = await open(makeAppearance({ templates: [saved] }));
      await user.click(screen.getByRole('button', { name: 'Delete Autumn' }));
      expect(await screen.findByText('Template deleted.')).toBeInTheDocument();
    });

    it('downloads a saved template and the current look as files', async () => {
      const downloads = catchDownloads();
      const { user } = await open(makeAppearance({ templates: [saved] }));
      await user.click(screen.getByRole('button', { name: 'Download Autumn' }));
      await user.click(screen.getByRole('button', { name: 'Download this look as a file' }));

      expect(downloads.names()).toEqual(['autumn.json', 'collections-template.json']);
      expect(JSON.parse(await downloads.files[0].text())).toMatchObject({ format: templateFormat, name: 'Autumn', css: 'body { color: brown; }' });
    });

    it('loads a template file', async () => {
      api.answer('PUT /admin/appearance', 200, told('Appearance saved.'));
      const { user, container } = await open();
      const file = new File([templateFile({ name: 'Winter', theme: { ...defaultThemeSettings, density: 'compact' }, css: 'a {}' })], 'winter.json', { type: 'application/json' });
      await user.upload(container.ownerDocument.querySelector('input[type="file"]') as HTMLInputElement, file);

      expect(await screen.findByText('Template loaded. Check the preview, then save.')).toBeInTheDocument();
      expect(screen.getByRole('textbox', { name: 'Template name' })).toHaveValue('Winter');
      await openTab(user, 'Custom CSS');
      expect(within(region('Custom CSS')).getByRole('textbox')).toHaveValue('a {}');
      await user.click(saveButton());
      await waitFor(() => expect(savedTheme().density).toBe('compact'));
    });

    it('says when a file is not a template', async () => {
      const { user, container } = await open();
      await user.upload(container.ownerDocument.querySelector('input[type="file"]') as HTMLInputElement, new File(['{"hello":1}'], 'other.json', { type: 'application/json' }));
      expect(await screen.findByText('This file is not a Collections template.')).toBeInTheDocument();
    });
  });
});
