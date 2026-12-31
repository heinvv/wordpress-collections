import { fireEvent, screen } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { darkFromLight, defaultThemeSettings, resolveTheme, type Mode, type ThemeSettings } from '../../design/themes';
import { renderWithApp } from '../../test/render';
import { ColorEditor } from './ColorEditor';

const Editor = ({ start = defaultThemeSettings, startMode = 'light', onColors = () => undefined }: { start?: ThemeSettings; startMode?: Mode; onColors?: (colors: ThemeSettings['colors']) => void }) => {
  const [theme, setTheme] = useState(start);
  const [mode, setMode] = useState<Mode>(startMode);
  return <ColorEditor theme={theme} mode={mode} onMode={setMode} onChange={(colors) => (setTheme({ ...theme, colors }), onColors(colors))} />;
};

const colour = (name: string) => screen.getByLabelText(name) as HTMLInputElement;
const pick = (name: string, value: string) => fireEvent.change(colour(name), { target: { value } });

describe('ColorEditor', () => {
  it('shows the six key colours of the template', () => {
    renderWithApp(<Editor />);
    expect(colour('Background')).toHaveValue('#ffffff');
    expect(colour('Text')).toHaveValue('#18181b');
    expect(colour('Lines')).toHaveValue('#e6e6e6');
    expect(screen.queryByLabelText('Problems')).not.toBeInTheDocument();
  });

  it('shows all 21 colours on request', async () => {
    const { user } = renderWithApp(<Editor />);
    await user.click(screen.getByRole('switch', { name: 'All 21 colours' }));
    expect(screen.getAllByLabelText(/./, { selector: 'input[type="color"]' })).toHaveLength(21);
    expect(colour('Problems')).toBeInTheDocument();
  });

  it('sets a colour for the mode shown, and goes back to the template’s', async () => {
    const onColors = vi.fn();
    const { user } = renderWithApp(<Editor onColors={onColors} />);
    pick('Sidebar', '#ffeedd');
    expect(onColors).toHaveBeenLastCalledWith({ light: { sidebar: '#ffeedd' }, dark: {} });
    expect(colour('Sidebar')).toHaveValue('#ffeedd');

    await user.click(screen.getByRole('button', { name: 'Template’s' }));
    expect(onColors).toHaveBeenLastCalledWith({ light: {}, dark: {} });
    expect(colour('Sidebar')).toHaveValue('#f6f6f7');
  });

  it('puts all colours of a mode back to the template’s', async () => {
    const onColors = vi.fn();
    const { user } = renderWithApp(<Editor start={{ ...defaultThemeSettings, colors: { light: { ink: '#222222', sidebar: '#eeeeee' }, dark: { ink: '#dddddd' } } }} onColors={onColors} />);
    await user.click(screen.getByRole('button', { name: 'Template’s light colours' }));
    expect(onColors).toHaveBeenLastCalledWith({ light: {}, dark: { ink: '#dddddd' } });
    expect(screen.queryByRole('button', { name: 'Template’s light colours' })).not.toBeInTheDocument();
  });

  it('warns when text is hard to read', () => {
    renderWithApp(<Editor />);
    pick('Text', '#eeeeee');
    expect(screen.getAllByTitle('Text may be hard to read: 4.5:1 is the least for text.').length).toBeGreaterThan(0);
  });

  it('shows the contrast of readable text', () => {
    renderWithApp(<Editor />);
    expect(screen.getAllByTitle('Contrast of the text with this colour.')[0]).toHaveTextContent(/^\d+\.\d:1$/);
  });

  it('switches to dark mode and makes it from the light colours', async () => {
    const onColors = vi.fn();
    const { user } = renderWithApp(<Editor onColors={onColors} />);
    expect(screen.queryByRole('button', { name: 'Make dark mode from light' })).not.toBeInTheDocument();
    await user.click(screen.getByRole('tab', { name: 'Dark mode' }));
    expect(colour('Background')).toHaveValue('#111113');

    await user.click(screen.getByRole('button', { name: 'Make dark mode from light' }));
    expect(onColors).toHaveBeenLastCalledWith({ light: {}, dark: darkFromLight(resolveTheme(defaultThemeSettings).light) });
    expect(screen.getByRole('button', { name: 'Template’s dark colours' })).toBeInTheDocument();
  });
});
