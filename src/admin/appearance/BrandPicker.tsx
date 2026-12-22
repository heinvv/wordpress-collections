import Button from '@mui/material/Button';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import type { Brand } from '../adminApi';
import { Row } from '../AdminLayout.styles';
import { Choice, Logo } from '../AppearanceScreen.styles';

interface MediaFrame {
  on: (event: 'select', callback: () => void) => void;
  open: () => void;
  state: () => { get: (name: 'selection') => { first: () => { toJSON: () => { id: number; url: string; sizes?: Partial<Record<'thumbnail' | 'large', { url: string }>> } } } };
}

declare global {
  interface Window {
    /** The media library of wp-admin, loaded on the Appearance page (AppearanceAdmin::enqueue). */
    wp?: { media?: (options: { title: string; button: { text: string }; library: { type: string }; multiple: boolean }) => MediaFrame };
  }
}

/** Opens the media library to pick an image, and gives its id and the address of a version in this size. */
export const chooseImage = (title: string, onChoose: (id: number, url: string) => void, size: 'thumbnail' | 'large' = 'thumbnail') => {
  const frame = window.wp?.media?.({ title, button: { text: __('Use this image', 'collections-dashboard') }, library: { type: 'image' }, multiple: false });
  if (!frame) {
    return;
  }
  frame.on('select', () => {
    const image = frame.state().get('selection').first().toJSON();
    onChoose(image.id, image.sizes?.[size]?.url ?? image.url);
  });
  frame.open();
};

type Images = { logo: string | null; logoDark: string | null };

const LogoChoice = ({ label, isDark, image, fallback, onChoose, onRemove }: { label: string; isDark?: boolean; image: string | null; fallback: string | null; onChoose: () => void; onRemove: () => void }) => (
  <Choice>
    <Typography variant="h3" component="span">
      {label}
    </Typography>
    <Row>
      <Logo isDark={isDark}>{image ?? fallback ? <img src={(image ?? fallback) as string} alt="" /> : '–'}</Logo>
      <Button size="small" onClick={onChoose} disabled={!window.wp?.media}>
        {image ? __('Change', 'collections-dashboard') : __('Choose an image', 'collections-dashboard')}
      </Button>
      {image && (
        <Button size="small" variant="text" onClick={onRemove}>
          {__('Remove', 'collections-dashboard')}
        </Button>
      )}
    </Row>
  </Choice>
);

/** The name and logos at the top of the app's sidebar; without them it shows the site's title and icon. */
export const BrandPicker = ({ brand, images, site, onChange }: { brand: Brand; images: Images; site: { name: string; icon: string | null }; onChange: (brand: Brand, images: Images) => void }) => {
  const choose = (key: 'logo' | 'logoDark', title: string) => chooseImage(title, (id, url) => onChange({ ...brand, [key]: id }, { ...images, [key]: url }));
  const remove = (key: 'logo' | 'logoDark') => onChange({ ...brand, [key]: 0 }, { ...images, [key]: null });
  return (
    <>
      <TextField
        label={__('Name', 'collections-dashboard')}
        value={brand.name}
        placeholder={site.name}
        onChange={(event) => onChange({ ...brand, name: event.target.value }, images)}
        helperText={__('Empty: the site title.', 'collections-dashboard')}
        fullWidth
      />
      <Row>
        <LogoChoice label={__('Logo', 'collections-dashboard')} image={images.logo} fallback={site.icon} onChoose={() => choose('logo', __('Logo', 'collections-dashboard'))} onRemove={() => remove('logo')} />
        <LogoChoice
          label={__('Logo in dark mode', 'collections-dashboard')}
          isDark
          image={images.logoDark}
          fallback={images.logo ?? site.icon}
          onChoose={() => choose('logoDark', __('Logo in dark mode', 'collections-dashboard'))}
          onRemove={() => remove('logoDark')}
        />
      </Row>
      <Typography variant="body2" color="textSecondary">
        {__('A square image works best; it is shown at 30 pixels. Without a logo the sidebar shows the site icon. The preview shows the name and logo once you save.', 'collections-dashboard')}
      </Typography>
    </>
  );
};
