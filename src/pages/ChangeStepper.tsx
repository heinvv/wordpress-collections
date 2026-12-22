import NextIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import PreviousIcon from '@mui/icons-material/KeyboardArrowLeftOutlined';
import IconButton from '@mui/material/IconButton';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ChangedMark } from '../fields/fields.styles';
import { HiddenText, Stepper } from './ChangeStepper.styles';

interface ChangeStepperProps {
  count: number;
  /** 1 for the first change, 0 when none is chosen yet. */
  position: number;
  /** The label of the field with the chosen change. */
  label?: string;
  onStep: (direction: 1 | -1) => void;
}

/** Jumps between the fields that differ from the website. */
export const ChangeStepper = ({ count, position, label, onStep }: ChangeStepperProps) => (
  <Stepper role="group" aria-label={__('Changes on this entry', 'collections-dashboard')}>
    <ChangedMark aria-hidden />
    <span aria-live="polite">
      {position > 0
        ? sprintf(/* translators: 1: number of the chosen change, 2: number of changes */ __('Change %1$d of %2$d', 'collections-dashboard'), position, count)
        : sprintf(/* translators: %d: number of changes */ _n('%d change', '%d changes', count, 'collections-dashboard'), count)}
      {label && <HiddenText>: {label}</HiddenText>}
    </span>
    <IconButton size="small" aria-label={__('Previous change', 'collections-dashboard')} onClick={() => onStep(-1)}>
      <PreviousIcon fontSize="small" />
    </IconButton>
    <IconButton size="small" aria-label={__('Next change', 'collections-dashboard')} onClick={() => onStep(1)}>
      <NextIcon fontSize="small" />
    </IconButton>
  </Stepper>
);
