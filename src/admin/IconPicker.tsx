import Button from '@mui/material/Button';
import IconButton from '@mui/material/IconButton';
import Popover from '@mui/material/Popover';
import Tooltip from '@mui/material/Tooltip';
import { __ } from '@wordpress/i18n';
import { useId, useState } from 'react';
import { CollectionIcon } from '../components/CollectionIcon';
import { FromWordPress, IconGrid, PickerButtonIcon } from './IconPicker.styles';

const nameOfIcon = (icon: string) => icon.replace(/^dashicons-/, '').replace(/-/g, ' ');

interface IconPickerProps {
  icon: string;
  wordpressIcon: string;
  choices: string[];
  onChange: (icon: string) => void;
}

export const IconPicker = ({ icon, wordpressIcon, choices, onChange }: IconPickerProps) => {
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);
  const popoverId = useId();
  const choose = (next: string) => {
    onChange(next);
    setAnchor(null);
  };

  return (
    <>
      <Button
        variant="text"
        aria-haspopup="dialog"
        aria-controls={anchor ? popoverId : undefined}
        startIcon={
          <PickerButtonIcon>
            <CollectionIcon icon={icon || wordpressIcon} />
          </PickerButtonIcon>
        }
        onClick={(event) => setAnchor(event.currentTarget)}
      >
        {__('Icon in the menu', 'collections-dashboard')}
      </Button>
      <Popover
        id={popoverId}
        open={Boolean(anchor)}
        anchorEl={anchor}
        onClose={() => setAnchor(null)}
        anchorOrigin={{ vertical: 'bottom', horizontal: 'left' }}
        slotProps={{ paper: { role: 'dialog', 'aria-label': __('Icon in the menu', 'collections-dashboard') } as object }}
      >
        <FromWordPress>
          <Button variant="text" aria-pressed={icon === ''} startIcon={<CollectionIcon icon={wordpressIcon} />} onClick={() => choose('')}>
            {__('As in WordPress', 'collections-dashboard')}
          </Button>
        </FromWordPress>
        <IconGrid>
          {choices.map((choice) => (
            <Tooltip key={choice} title={nameOfIcon(choice)}>
              <IconButton aria-label={nameOfIcon(choice)} aria-pressed={icon === choice} onClick={() => choose(choice)}>
                <CollectionIcon icon={choice} />
              </IconButton>
            </Tooltip>
          ))}
        </IconGrid>
      </Popover>
    </>
  );
};
