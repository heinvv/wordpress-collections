import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { useMessages } from '../components/Messages';
import { adminConfig, adminRequest, useAdminChange, type Told } from './adminApi';
import { ResumeCard } from './SetupGuide.styles';

const STEPS_AFTER_WELCOME = 4;

export const GuideResumeCard = () => {
  const { tellProblem } = useMessages();
  const [isDismissed, setIsDismissed] = useState(false);
  const dismiss = useAdminChange(() => adminRequest<Told>('PUT', '/admin/guide', { finished: true }));
  const progress = adminConfig.guide;
  if (!progress || progress.finished || isDismissed || !adminConfig.urls?.guide) {
    return null;
  }
  const peopleStepIsConfirmed = progress.step > 1;
  return (
    <ResumeCard aria-label={__('Finish setting up', 'collections-dashboard')}>
      <div>
        <Typography variant="subtitle2" component="h2">
          {__('Finish setting up', 'collections-dashboard')}
        </Typography>
        <Typography variant="body2">
          {sprintf(/* translators: 1: the step reached, 2: number of steps */ __('You stopped at step %1$d of %2$d.', 'collections-dashboard'), Math.max(1, progress.step), STEPS_AFTER_WELCOME)}{' '}
          {!peopleStepIsConfirmed && __('Nothing changes for your users until you confirm who works in Collections.', 'collections-dashboard')}
        </Typography>
      </div>
      <span>
        <Button variant="contained" href={adminConfig.urls.guide} sx={{ mr: 1 }}>
          {__('Continue', 'collections-dashboard')}
        </Button>
        <Button color="inherit" disabled={dismiss.isPending} onClick={() => dismiss.mutate(undefined, { onSuccess: () => setIsDismissed(true), onError: tellProblem })}>
          {__('I’ll set it up myself', 'collections-dashboard')}
        </Button>
      </span>
    </ResumeCard>
  );
};
