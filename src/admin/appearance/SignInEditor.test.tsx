import { fireEvent, screen } from '@testing-library/react';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { SignInSettings } from '../../sign-in/signInConfig';
import { makeSignIn } from '../../test/adminFixtures';
import { stubMediaLibrary } from '../../test/adminMedia';
import { renderWithApp } from '../../test/render';
import { fontNames } from './fontNames';
import { SignInEditor } from './SignInEditor';

const Editor = ({ start = makeSignIn(), startImage = null, canEditCss = true, onChange = () => undefined }: { start?: SignInSettings; startImage?: string | null; canEditCss?: boolean; onChange?: (login: SignInSettings, image: string | null) => void }) => {
  const [login, setLogin] = useState(start);
  const [image, setImage] = useState(startImage);
  return <SignInEditor login={login} image={image} fontNames={fontNames} canEditCss={canEditCss} onChange={(next, nextImage) => (setLogin(next), setImage(nextImage), onChange(next, nextImage))} />;
};

const lastLogin = (onChange: ReturnType<typeof vi.fn>) => onChange.mock.lastCall?.[0] as SignInSettings;

afterEach(() => {
  delete window.wp;
});

describe('SignInEditor', () => {
  it('only offers to switch it on while it is off', async () => {
    const onChange = vi.fn();
    const { user } = renderWithApp(<Editor start={makeSignIn({ enabled: false })} onChange={onChange} />);
    expect(screen.getByText(/Off: people sign in on the WordPress login screen/)).toBeInTheDocument();
    expect(screen.queryByRole('textbox', { name: 'Heading' })).not.toBeInTheDocument();

    await user.click(screen.getByRole('switch', { name: 'Use the sign-in page of Collections' }));
    expect(lastLogin(onChange).enabled).toBe(true);
    expect(screen.getByRole('textbox', { name: 'Heading' })).toBeInTheDocument();
  });

  it('changes the layout, heading, line, heading size and font', async () => {
    const onChange = vi.fn();
    const { user } = renderWithApp(<Editor onChange={onChange} />);
    await user.click(screen.getByRole('button', { name: 'Split, with a picture' }));
    await user.type(screen.getByRole('textbox', { name: 'Heading' }), 'Hi');
    await user.type(screen.getByRole('textbox', { name: 'Line under it' }), 'Go');
    await user.click(screen.getByRole('button', { name: '44 px' }));
    await user.click(screen.getByRole('button', { name: 'Serif' }));
    expect(lastLogin(onChange)).toMatchObject({ layout: 'split', heading: 'Hi', text: 'Go', headingSize: 44, font: 'serif' });

    await user.click(screen.getByRole('button', { name: 'Template’s' }));
    expect(lastLogin(onChange).font).toBe('');
  });

  it('picks another background colour, starting from a light grey', async () => {
    const onChange = vi.fn();
    const { user } = renderWithApp(<Editor onChange={onChange} />);
    await user.click(screen.getByRole('button', { name: 'Another colour' }));
    expect(lastLogin(onChange)).toMatchObject({ background: 'color', backgroundColor: '#e4e4e7' });

    fireEvent.change(screen.getByLabelText('Background colour'), { target: { value: '#123456' } });
    expect(lastLogin(onChange).backgroundColor).toBe('#123456');
    expect(screen.getByText('#123456')).toBeInTheDocument();
  });

  it('keeps a background colour chosen before', async () => {
    const onChange = vi.fn();
    const { user } = renderWithApp(<Editor start={makeSignIn({ backgroundColor: '#abcdef' })} onChange={onChange} />);
    await user.click(screen.getByRole('button', { name: 'Another colour' }));
    expect(lastLogin(onChange).backgroundColor).toBe('#abcdef');
  });

  it('chooses a background picture in a large size', async () => {
    stubMediaLibrary({ id: 30, url: '/full.jpg', sizes: { large: { url: '/large.jpg' } } });
    const onChange = vi.fn();
    const { user } = renderWithApp(<Editor start={makeSignIn({ background: 'image' })} onChange={onChange} />);
    await user.click(screen.getByRole('button', { name: 'Choose a picture' }));
    expect(onChange).toHaveBeenLastCalledWith(expect.objectContaining({ image: 30 }), '/large.jpg');
    expect(screen.getByRole('button', { name: 'Change' })).toBeInTheDocument();
  });

  it('cannot choose a picture without the media library', () => {
    renderWithApp(<Editor start={makeSignIn({ background: 'image' })} />);
    expect(screen.getByRole('button', { name: 'Choose a picture' })).toBeDisabled();
  });

  it('edits its CSS only for someone who may edit CSS', async () => {
    const onChange = vi.fn();
    const { user, unmount } = renderWithApp(<Editor onChange={onChange} />);
    await user.type(screen.getByRole('textbox', { name: 'CSS for the sign-in page' }), 'h1');
    expect(lastLogin(onChange).css).toBe('h1');
    unmount();

    renderWithApp(<Editor canEditCss={false} />);
    expect(screen.queryByRole('textbox', { name: 'CSS for the sign-in page' })).not.toBeInTheDocument();
  });
});
