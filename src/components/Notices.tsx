import Button from '@mui/material/Button';
import CircularProgress from '@mui/material/CircularProgress';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { Center } from './Page.styles';

export const Loading = () => (
  <Center>
    <CircularProgress size={24} aria-label={__('Loading', 'collections-dashboard')} />
  </Center>
);

export const Problem = ({ error, onRetry }: { error: Error; onRetry?: () => void }) => (
  <Center role="alert">
    <Typography variant="h2">{__('This did not load', 'collections-dashboard')}</Typography>
    <Typography color="textSecondary">{error.message}</Typography>
    {onRetry && <Button onClick={onRetry}>{__('Try again', 'collections-dashboard')}</Button>}
  </Center>
);

export const Empty = ({ title, text, action }: { title: string; text?: string; action?: ReactNode }) => (
  <Center>
    <Typography variant="h2">{title}</Typography>
    {text && <Typography color="textSecondary">{text}</Typography>}
    {action}
  </Center>
);
