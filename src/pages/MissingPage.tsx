import Button from '@mui/material/Button';
import { __ } from '@wordpress/i18n';
import { Link } from 'react-router';
import { Empty } from '../components/Notices';

export const MissingPage = () => (
  <Empty
    title={__('Nothing here', 'collections-dashboard')}
    text={__('This page does not exist, or something went wrong while opening it.', 'collections-dashboard')}
    action={
      <Button component={Link} to="/">
        {__('Go to your content', 'collections-dashboard')}
      </Button>
    }
  />
);
