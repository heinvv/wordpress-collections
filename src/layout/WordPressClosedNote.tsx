import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { request } from '../api';
import { NoteText, WaitingRow } from './Shell.styles';

export const WordPressClosedNote = () => {
  const [isSeen, setIsSeen] = useState(false);
  if (isSeen) {
    return null;
  }
  const markAsSeen = () => {
    setIsSeen(true);
    void request('POST', '/start/wordpress-closed-note').catch(() => undefined);
  };
  return (
    <WaitingRow role="note" aria-label={__('Your work is here now', 'collections-dashboard')}>
      <NoteText>
        <Typography variant="subtitle2" component="h2">
          {__('Your work is here now', 'collections-dashboard')}
        </Typography>
        <Typography variant="body2" color="textSecondary">
          {__('Your website’s content is managed in Collections, so wp-admin is closed for your role. What you may do stays the same. Ask an administrator if you need wp-admin back.', 'collections-dashboard')}
        </Typography>
      </NoteText>
      <Button variant="outlined" onClick={markAsSeen}>
        {__('Got it', 'collections-dashboard')}
      </Button>
    </WaitingRow>
  );
};
