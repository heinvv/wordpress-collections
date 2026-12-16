import Button from '@mui/material/Button';
import { Link } from 'react-router';
import { Empty } from '../components/Notices';

export const MissingPage = () => (
  <Empty
    title="Nothing here"
    text="This page does not exist, or something went wrong while opening it."
    action={
      <Button component={Link} to="/">
        Go to your content
      </Button>
    }
  />
);
