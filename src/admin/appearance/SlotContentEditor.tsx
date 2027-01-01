import Button from '@mui/material/Button';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import type { SlotContent, SlotToFillWithoutCode } from '../adminApi';
import { Row } from '../AdminLayout.styles';
import { Choices, PlaceItem, PlaceList, PlaceState, PlaceTop } from '../AppearanceScreen.styles';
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

const MadeByEditor = ({ content, logo, onChange }: { content: SlotContent; logo: string | null; onChange: (content: SlotContent, logo: string | null) => void }) => {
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

type Place = SlotToFillWithoutCode | 'madeBy';

const placeOrder: Place[] = ['sidebar.top', 'sidebar.bottom', 'madeBy', 'header', 'footer', 'collection.top', 'entry.top', 'review.top'];

const placeName = (place: Place) => (place === 'madeBy' ? __('Made by card', 'collections-dashboard') : slotPlaces[place]);

const placeState = (place: Place, content: SlotContent) => {
  if (place === 'madeBy') {
    return content.madeBy.name.trim();
  }
  return (content.html[place] ?? '').trim() !== '' ? __('Has content', 'collections-dashboard') : '';
};

const SlotHtmlField = ({ place, content, onChange }: { place: SlotToFillWithoutCode; content: SlotContent; onChange: (content: SlotContent) => void }) => (
  <Choices>
    <TextField
      multiline
      minRows={5}
      label={__('HTML', 'collections-dashboard')}
      value={content.html[place] ?? ''}
      onChange={(event) => onChange({ ...content, html: { ...content.html, [place]: event.target.value } })}
      placeholder={'<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>'}
      slotProps={{ htmlInput: { spellCheck: false } }}
      fullWidth
    />
    <Typography variant="body2" color="textSecondary">
      {__('Cleaned like the content of a post, so scripts and forms are left out. The classes wpc-card, wpc-title and wpc-mark make a card that follows light and dark mode.', 'collections-dashboard')}
    </Typography>
  </Choices>
);

export const PlacesEditor = ({ content, logo, onChange }: { content: SlotContent; logo: string | null; onChange: (content: SlotContent, logo: string | null) => void }) => {
  const [opened, setOpened] = useState<Place | null>(null);
  return (
    <PlaceList>
      {placeOrder.map((place) => {
        const state = placeState(place, content);
        const isOpen = opened === place;
        const panelId = `wpc-place-${place.replace('.', '-')}`;
        return (
          <PlaceItem key={place} isOpen={isOpen}>
            <PlaceTop>
              <Typography variant="body1" component="span" id={`${panelId}-name`}>
                {placeName(place)}
              </Typography>
              <PlaceState hasContent={state !== ''}>{state || __('Empty', 'collections-dashboard')}</PlaceState>
              <Button
                size="small"
                variant="text"
                aria-expanded={isOpen}
                aria-controls={panelId}
                aria-label={isOpen ? sprintf(/* translators: %s: a place in the app */ __('Close %s', 'collections-dashboard'), placeName(place)) : sprintf(/* translators: %s: a place in the app */ __('Edit %s', 'collections-dashboard'), placeName(place))}
                onClick={() => setOpened(isOpen ? null : place)}
              >
                {isOpen ? __('Close', 'collections-dashboard') : __('Edit', 'collections-dashboard')}
              </Button>
            </PlaceTop>
            {isOpen && (
              <div id={panelId} role="region" aria-labelledby={`${panelId}-name`}>
                {place === 'madeBy' ? <MadeByEditor content={content} logo={logo} onChange={onChange} /> : <SlotHtmlField place={place} content={content} onChange={(next) => onChange(next, logo)} />}
              </div>
            )}
          </PlaceItem>
        );
      })}
    </PlaceList>
  );
};
