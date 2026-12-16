import Button from '@mui/material/Button';
import CircularProgress from '@mui/material/CircularProgress';
import Typography from '@mui/material/Typography';
import type { ReactNode } from 'react';
import { Center } from './Page.styles';

export const Loading = () => (
  <Center>
    <CircularProgress size={24} aria-label="Loading" />
  </Center>
);

export const Problem = ({ error, onRetry }: { error: Error; onRetry?: () => void }) => (
  <Center role="alert">
    <Typography variant="h2">This did not load</Typography>
    <Typography color="textSecondary">{error.message}</Typography>
    {onRetry && <Button onClick={onRetry}>Try again</Button>}
  </Center>
);

export const Empty = ({ title, text, action }: { title: string; text?: string; action?: ReactNode }) => (
  <Center>
    <Typography variant="h2">{title}</Typography>
    {text && <Typography color="textSecondary">{text}</Typography>}
    {action}
  </Center>
);
