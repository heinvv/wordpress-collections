import { fireEvent, screen } from '@testing-library/react';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { stubMediaLibrary } from '../../test/adminMedia';
import { renderWithApp } from '../../test/render';
import type { Brand } from '../adminApi';
import { BrandPicker, chooseImage } from './BrandPicker';

type Images = { logo: string | null; logoDark: string | null };

const noBrand: Brand = { logo: 0, logoDark: 0, name: '' };
const noImages: Images = { logo: null, logoDark: null };
const site = { name: 'Example site', icon: '/icon.png' };

const Picker = ({ onChange = () => undefined, start = noBrand, startImages = noImages }: { onChange?: (brand: Brand, images: Images) => void; start?: Brand; startImages?: Images }) => {
  const [brand, setBrand] = useState(start);
  const [images, setImages] = useState(startImages);
  return <BrandPicker brand={brand} images={images} site={site} onChange={(next, nextImages) => (setBrand(next), setImages(nextImages), onChange(next, nextImages))} />;
};

afterEach(() => {
  delete window.wp;
});

describe('chooseImage', () => {
  it('gives the id and the address of the size asked for', () => {
    const library = stubMediaLibrary({ id: 4, url: '/full.jpg', sizes: { large: { url: '/large.jpg' } } });
    const onChoose = vi.fn();
    chooseImage('Background', onChoose, 'large');
    expect(library.opened).toEqual([expect.objectContaining({ title: 'Background', multiple: false, library: { type: 'image' } })]);
    expect(onChoose).toHaveBeenCalledWith(4, '/large.jpg');
  });

  it('falls back to the full image without that size', () => {
    stubMediaLibrary({ id: 4, url: '/full.jpg' });
    const onChoose = vi.fn();
    chooseImage('Logo', onChoose);
    expect(onChoose).toHaveBeenCalledWith(4, '/full.jpg');
  });

  it('does nothing without the media library', () => {
    const onChoose = vi.fn();
    chooseImage('Logo', onChoose);
    expect(onChoose).not.toHaveBeenCalled();
  });
});

describe('BrandPicker', () => {
  it('shows the site’s name and icon without a brand, and cannot choose without the media library', () => {
    renderWithApp(<Picker />);
    expect(screen.getByRole('textbox', { name: 'Name' })).toHaveAttribute('placeholder', 'Example site');
    expect(document.querySelectorAll('img[src="/icon.png"]')).toHaveLength(2);
    expect(screen.getAllByRole('button', { name: 'Choose an image' })[0]).toBeDisabled();
  });

  it('changes the name', () => {
    const onChange = vi.fn();
    renderWithApp(<Picker onChange={onChange} />);
    fireEvent.change(screen.getByRole('textbox', { name: 'Name' }), { target: { value: 'Shop' } });
    expect(onChange).toHaveBeenLastCalledWith({ ...noBrand, name: 'Shop' }, noImages);
  });

  it('chooses a logo, which dark mode also shows, and removes it', async () => {
    stubMediaLibrary({ id: 12, url: '/logo.png', sizes: { thumbnail: { url: '/logo-150.png' } } });
    const onChange = vi.fn();
    const { user } = renderWithApp(<Picker onChange={onChange} />);
    const [chooseLogo] = screen.getAllByRole('button', { name: 'Choose an image' });
    await user.click(chooseLogo);

    expect(onChange).toHaveBeenLastCalledWith({ ...noBrand, logo: 12 }, { logo: '/logo-150.png', logoDark: null });
    expect(document.querySelectorAll('img[src="/logo-150.png"]')).toHaveLength(2);

    await user.click(screen.getByRole('button', { name: 'Remove' }));
    expect(onChange).toHaveBeenLastCalledWith(noBrand, noImages);
  });

  it('chooses a logo for dark mode', async () => {
    stubMediaLibrary({ id: 13, url: '/dark.png' });
    const onChange = vi.fn();
    const { user } = renderWithApp(<Picker onChange={onChange} start={{ ...noBrand, logo: 12 }} startImages={{ logo: '/logo.png', logoDark: null }} />);
    await user.click(screen.getByRole('button', { name: 'Choose an image' }));
    expect(onChange).toHaveBeenLastCalledWith({ ...noBrand, logo: 12, logoDark: 13 }, { logo: '/logo.png', logoDark: '/dark.png' });
    expect(screen.getAllByRole('button', { name: 'Change' })).toHaveLength(2);
  });
});
