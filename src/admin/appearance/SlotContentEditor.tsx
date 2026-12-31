import MenuItem from '@mui/material/MenuItem';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import type { SlotContent, SlotToFillWithoutCode } from '../adminApi';
import { Row } from '../AdminLayout.styles';
import { Choices } from '../AppearanceScreen.styles';
import { LogoChoice, chooseImage } from './BrandPicker';

export const slotPlaces: Record<SlotToFillWithoutCode, string> = {
  'sidebar.top': __('Sidebar, under the site name', 'collections-dashboard'),
  'sidebar.bottom': __('Sidebar, at the bottom', 'collections-dashboard'),
  header: __('Top of every screen', 'collections-dashboard'),
  footer: __('Bottom of every screen', 'collections-dashboard'),
  'collection.top': __('Above every list', 'collections-dashboard'),
  'entry.top': __('Above every form', 'collections-dashboard'),
  'review.top': __('Above the Review page', 'collections-dashboard'),
};

const slotsToFill = Object.keys(slotPlaces) as SlotToFillWithoutCode[];

export const MadeByEditor = ({ content, logo, onChange }: { content: SlotContent; logo: string | null; onChange: (content: SlotContent, logo: string | null) => void }) => {
  const madeBy = content.madeBy;
  const change = (next: Partial<SlotContent['madeBy']>, nextLogo = logo) => onChange({ ...content, madeBy: { ...madeBy, ...next } }, nextLogo);
  return (
    <Choices>
      <TextField label={__('Name', 'collections-dashboard')} value={madeBy.name} onChange={(event) => change({ name: event.target.value })} placeholder="Studio Example" helperText={__('Empty: no card.', 'collections-dashboard')} fullWidth />
      <TextField label={__('Line under the name', 'collections-dashboard')} value={madeBy.line} onChange={(event) => change({ line: event.target.value })} placeholder={__('Website by our team', 'collections-dashboard')} fullWidth />
      <TextField label={__('Link', 'collections-dashboard')} value={madeBy.url} onChange={(event) => change({ url: event.target.value })} placeholder="https://studio.example" helperText={__('A web address, or mailto: with an email address.', 'collections-dashboard')} fullWidth />
      <Row>
        <LogoChoice
          label={__('Logo', 'collections-dashboard')}
          image={logo}
          fallback={null}
          onChoose={() => chooseImage(__('Logo', 'collections-dashboard'), (id, url) => change({ logo: id }, url))}
          onRemove={() => change({ logo: 0 }, null)}
        />
      </Row>
    </Choices>
  );
};

export const SlotHtmlEditor = ({ content, onChange }: { content: SlotContent; onChange: (content: SlotContent) => void }) => {
  const [slot, setSlot] = useState<SlotToFillWithoutCode>('footer');
  const filled = slotsToFill.filter((name) => (content.html[name] ?? '').trim() !== '');
  const change = (html: string) => onChange({ ...content, html: { ...content.html, [slot]: html } });
  return (
    <Choices>
      <TextField select label={__('Place', 'collections-dashboard')} value={slot} onChange={(event) => setSlot(event.target.value as SlotToFillWithoutCode)} fullWidth>
        {slotsToFill.map((name) => (
          <MenuItem key={name} value={name}>
            {filled.includes(name) ? sprintf(/* translators: %s: a place in the app */ __('%s · has content', 'collections-dashboard'), slotPlaces[name]) : slotPlaces[name]}
          </MenuItem>
        ))}
      </TextField>
      <TextField
        multiline
        minRows={5}
        label={__('HTML', 'collections-dashboard')}
        value={content.html[slot] ?? ''}
        onChange={(event) => change(event.target.value)}
        placeholder={'<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>'}
        slotProps={{ htmlInput: { spellCheck: false } }}
        fullWidth
      />
      <Typography variant="body2" color="textSecondary">
        {__('Cleaned like the content of a post, so scripts and forms are left out. The classes wpc-card, wpc-title and wpc-mark make a card that follows light and dark mode. The preview shows it once you save.', 'collections-dashboard')}
      </Typography>
    </Choices>
  );
};
