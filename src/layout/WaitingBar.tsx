import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Link } from 'react-router';
import { WaitingRow, WaitingText } from './Shell.styles';

export const WaitingBar = ({ count }: { count: number }) => (
  <WaitingRow>
    <WaitingText>
      <Typography>
        <strong>{sprintf(/* translators: %d: the number of changes */ _n('%d change', '%d changes', count, 'collections-dashboard'), count)}</strong>{' '}
        {/* translators: follows the number of changes, such as "3 changes" */ __('not on the website yet', 'collections-dashboard')}
      </Typography>
    </WaitingText>
    <Button variant="contained" component={Link} to="/changes">
      {__('Review and publish', 'collections-dashboard')}
    </Button>
  </WaitingRow>
);
