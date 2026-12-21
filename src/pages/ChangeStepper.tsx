import NextIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import PreviousIcon from '@mui/icons-material/KeyboardArrowLeftOutlined';
import IconButton from '@mui/material/IconButton';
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
  <Stepper role="group" aria-label="Changes on this entry">
    <ChangedMark aria-hidden />
    <span aria-live="polite">
      {position > 0 ? `Change ${position} of ${count}` : `${count} ${count === 1 ? 'change' : 'changes'}`}
      {label && <HiddenText>: {label}</HiddenText>}
    </span>
    <IconButton size="small" aria-label="Previous change" onClick={() => onStep(-1)}>
      <PreviousIcon fontSize="small" />
    </IconButton>
    <IconButton size="small" aria-label="Next change" onClick={() => onStep(1)}>
      <NextIcon fontSize="small" />
    </IconButton>
  </Stepper>
);
