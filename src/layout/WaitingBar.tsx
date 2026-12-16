import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { Link } from 'react-router';
import { WaitingRow, WaitingText } from './Shell.styles';

export const WaitingBar = ({ count }: { count: number }) => (
  <WaitingRow>
    <WaitingText>
      <Typography>
        <strong>{count === 1 ? '1 change' : `${count} changes`}</strong> not on the website yet
      </Typography>
    </WaitingText>
    <Button variant="contained" component={Link} to="/changes">
      Review and publish
    </Button>
  </WaitingRow>
);
